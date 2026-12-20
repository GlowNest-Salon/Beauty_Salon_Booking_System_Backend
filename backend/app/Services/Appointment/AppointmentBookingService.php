<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BranchPackage;
use App\Models\BranchService;
use App\Models\SalonPackage;
use App\Models\StaffBranch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class AppointmentBookingService
{
    public function __construct(
        private AppointmentPricingService $pricingService,
        private AppointmentServiceOrderValidator $orderValidator,
        private AppointmentAvailabilityService $availabilityService,
        private StylistAssignmentService $stylistAssignmentService
    ) {}

    /**
     * Create an appointment with assigned services.
     */
    public function book(
        array $data,
        int $customerId,
        array $stylistAssignments
    ): Appointment {

        return DB::transaction(function () use (
            $data,
            $customerId,
            $stylistAssignments
        ) {
            $branchId = (int) $data['branch_id'];

            // Validate branch and package.
            $this->resolveBookingBranch($branchId);

            $package = $this->resolveBookingPackage(
                (int) $data['salon_package_id'],
                $customerId
            );

            // Validate service order and stylist preferences.
            $packageServices = $this->orderValidator->validate($package);

            $this->orderValidator->validateStylistAssignments($packageServices, $stylistAssignments);

            // Retrieve branch package and available services.
            $branchPackage = $this->resolveBranchPackage($package, $branchId);

            $branchServices = $this->resolveBranchServices($package, $branchId);

            // Calculate appointment pricing.
            $pricing = $this->pricingService->calculate($package, $branchPackage, $branchServices);

            // Prepare appointment schedule.
            $appointmentStart = Carbon::createFromFormat(
                '!Y-m-d H:i',
                $data['appointment_date'] . ' ' . $data['start_time']
            );

            // Validate the allowed advance booking period.
            $today = now()->startOfDay();
            $latestBookingDate = $today->copy()->addDays(
                AppointmentAvailabilityService::MAX_ADVANCE_BOOKING_DAYS
            );
            $bookingDate = $appointmentStart->copy()->startOfDay();
            if (
                $bookingDate->lt($today) ||
                $bookingDate->gt($latestBookingDate)
            ) {
                throw ValidationException::withMessages([
                    'appointment_date' => ['The appointment date is outside the allowed booking period.',],
                ]);
            }

            // Calculate the total appointment duration.
            $totalDuration = $this->availabilityService->calculateDuration(
                $branchServices
            );

            $serviceWindows = $this->availabilityService->buildServiceWindows(
                $packageServices,
                $branchServices,
                $appointmentStart
            );

            $appointmentEnd = $appointmentStart->copy()->addMinutes($totalDuration);

            // Load and lock scheduling data.
            $schedule = $this->availabilityService->loadSchedule(
                $branchId,
                array_column($serviceWindows, 'service_id'),
                $appointmentStart->copy()->startOfDay(),
                lock: true
            );

            // Assign qualified and available stylists.
            $assignedServices = $this->stylistAssignmentService->assign(
                $serviceWindows,
                $stylistAssignments,
                $schedule
            );

            if ($assignedServices === null) {
                throw ValidationException::withMessages([
                    'start_time' => [
                        'The selected appointment schedule is unavailable.',
                    ],
                ]);
            }

            // Prepare the payment reservation.
            $expiresAt = now()->addMinutes(
                AppointmentAvailabilityService::HOLD_MINUTES
            );

            if ($appointmentStart->lte($expiresAt)) {
                throw ValidationException::withMessages([
                    'start_time' => [
                        'The appointment starts too soon.',
                    ],
                ]);
            }

            // Create appointment.
            $appointment = Appointment::create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'salon_package_id' => $package->id,
                'package_name' => $package->name,
                'appointment_date' => $appointmentStart->toDateString(),
                'start_time' => $appointmentStart->format('H:i:s'),
                'end_time' => $appointmentEnd->format('H:i:s'),
                'subtotal' => $pricing['subtotal'],
                'discount_amount' => $pricing['discount_amount'],
                'total_amount' => $pricing['total_amount'],
                'deposit_amount' => $pricing['deposit_amount'],
                'status' => 'pending_payment',
                'expires_at' => $expiresAt,
                'notes' => $data['notes'] ?? null,
            ]);

            // Store assigned appointment services.
            $this->createAppointmentServices(
                $appointment,
                $assignedServices,
                $branchServices
            );

            // Record initial appointment status.
            $appointment->statusHistories()->create([
                'changed_by' => $customerId,
                'old_status' => null,
                'new_status' => 'pending_payment',
                'reason' => 'Appointment created by customer.',
            ]);

            return $appointment;
        }, 3);
    }

    /**
     * Update an existing appointment schedule and stylist assignments.
     */
    public function update(int $appointmentId, array $data, array $stylistAssignments, User $actor): Appointment
    {
        // Authorize the appointment update.
        abort_unless($actor->hasPermission('update-appointment'), 403,
            'You do not have permission to update appointments.'
        );

        return DB::transaction(function () use (
            $appointmentId,
            $data,
            $stylistAssignments,
            $actor
        ) {
            // Restrict access to assigned branches.
            $query = Appointment::query()
                ->whereIn(
                    'branch_id',
                    StaffBranch::query()
                        ->where('user_id', $actor->id)
                        ->select('branch_id')
                );

            // Retrieve the original branch.
            $existingAppointment = (clone $query)
                ->findOrFail($appointmentId);

            $branchId = (int) $existingAppointment->branch_id;

            // Validate and lock the branch.
            $this->resolveBookingBranch($branchId);

            // Lock the appointment before updating.
            $appointment = $query
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->findOrFail($appointmentId);

            // Ensure the appointment can be updated.
            if (!in_array(
                $appointment->status,
                ['pending', 'confirmed'],
                true
            )) {
                abort(409, 'This appointment cannot be updated.');
            }

            // Preserve the original appointment date.
            $appointmentDate = $appointment->appointment_date
                ->format('Y-m-d');

            // Retrieve the original appointment start time.
            $originalStart = Carbon::parse(
                $appointmentDate . ' ' . $appointment->start_time
            );

            // Prevent updates after the appointment has started.
            if ($originalStart->lte(now())) {
                abort(409, 'The appointment has already started.');
            }

            // Prepare allowed appointment updates.
            $updates = [];

            if (array_key_exists('notes', $data)) {
                $updates['notes'] = $data['notes'];
            }

            // Handle notes-only updates without rescheduling.
            if (
                !array_key_exists('start_time', $data) &&
                empty($stylistAssignments)
            ) {
                $appointment->update($updates);

                return $appointment;
            }

            // Prepare the new appointment start time.
            $appointmentStart = isset($data['start_time'])
                ? Carbon::createFromFormat(
                    '!Y-m-d H:i',
                    $appointmentDate . ' ' . $data['start_time']
                )
                : $originalStart->copy();

            // Retrieve and lock the stored appointment services.
            $appointmentServices = $appointment->appointmentServices()
                ->lockForUpdate()
                ->get();

            // Validate stylist preferences against stored services.
            $this->orderValidator->validateStylistAssignments(
                $appointmentServices,
                $stylistAssignments
            );

            // Rebuild windows using original service durations.
            $serviceWindows = $this->buildStoredServiceWindows(
                $appointmentServices,
                $appointmentStart
            );

            // Calculate the new appointment end time.
            $appointmentEnd = $serviceWindows[array_key_last($serviceWindows)]['end_time'];

            // Index explicitly requested stylist changes.
            $requestedAssignments = array_column(
                $stylistAssignments,
                null,
                'service_id'
            );

            // Preserve original stylists unless explicitly replaced.
            $preferences = [];

            foreach ($appointmentServices as $service) {

                $serviceId = (int) $service->service_id;

                $preferences[] = [
                    'service_id' => $serviceId,

                    'stylist_id' => array_key_exists(
                        $serviceId,
                        $requestedAssignments
                    )
                        ? $requestedAssignments[$serviceId]['stylist_id']
                        : (int) $service->stylist_id,
                ];
            }

            // Load availability and exclude the current appointment.
            $schedule = $this->availabilityService->loadSchedule(
                $branchId,
                array_column($serviceWindows, 'service_id'),
                $appointmentStart->copy()->startOfDay(),
                lock: true,
                excludeAppointmentId: $appointment->id
            );

            // Validate and assign available stylists.
            $assignedServices = $this->stylistAssignmentService->assign(
                $serviceWindows,
                $preferences,
                $schedule
            );

            if ($assignedServices === null) {
                throw ValidationException::withMessages([
                    'start_time' => [
                        'The selected schedule or stylist is unavailable.',
                    ],
                ]);
            }

            // Recheck time after acquiring scheduling locks.
            $referenceTime = now();

            if (
                $originalStart->lte($referenceTime) ||
                $appointmentStart->lte(
                    $referenceTime->copy()->addMinutes(
                        AppointmentAvailabilityService::HOLD_MINUTES
                    )
                )
            ) {
                throw ValidationException::withMessages([
                    'start_time' => [
                        'The appointment starts too soon or has already started.',
                    ],
                ]);
            }

            // Index stored appointment services.
            $serviceMap = $appointmentServices->keyBy('service_id');

            // Update explicitly selected stylist assignments.
            foreach ($assignedServices as $assigned) {

                $serviceId = (int) $assigned['service_id'];

                if (!array_key_exists(
                    $serviceId,
                    $requestedAssignments
                )) {
                    continue;
                }

                $serviceMap->get($serviceId)->update([
                    'stylist_id' => $assigned['stylist_id'],
                    'assignment_type' => $assigned['assignment_type'],
                ]);
            }

            // Update appointment time while preserving historical data.
            $updates['start_time'] = $appointmentStart->format('H:i:s');
            $updates['end_time'] = $appointmentEnd->format('H:i:s');

            $appointment->update($updates);

            return $appointment->load('appointmentServices');
        }, 3);
    }

    /**
     * Validate and lock the selected active branch.
     */
    private function resolveBookingBranch(int $branchId): void
    {
        Branch::query()
            ->where('status', 'active')
            ->lockForUpdate()
            ->findOrFail($branchId);
    }
    /**
     * Retrieve the active package and validate customer ownership.
     */
    private function resolveBookingPackage(
        int $packageId,
        int $customerId
    ): SalonPackage {

        $package = SalonPackage::query()
            ->where('is_active', true)
            ->lockForUpdate()
            ->findOrFail($packageId);

        // Protect customer-owned custom packages.
        if (
            $package->package_type === 'custom_package' &&
            (int) $package->created_by !== $customerId
        ) {
            abort(403, 'You cannot book this custom package.');
        }

        return $package->load('packageServices.service');
    }

    /**
     * Validate package availability at the selected branch.
     */
    private function resolveBranchPackage(
        SalonPackage $package,
        int $branchId
    ): ?BranchPackage {

        if ($package->package_type === 'custom_package') {
            return null;
        }

        $branchPackage = BranchPackage::query()
            ->where('branch_id', $branchId)
            ->where('salon_package_id', $package->id)
            ->where('is_available', true)
            ->lockForUpdate()
            ->first();

        if (!$branchPackage) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'The selected salon package is unavailable at this branch.',
                ],
            ]);
        }

        return $branchPackage;
    }

    /**
     * Retrieve available branch services.
     */
    private function resolveBranchServices(
        SalonPackage $package,
        int $branchId
    ): Collection {

        $serviceIds = $package->packageServices->pluck('service_id');

        $branchServices = BranchService::query()
            ->with('service')
            ->where('branch_id', $branchId)
            ->whereIn('service_id', $serviceIds)
            ->where('is_available', true)
            ->whereHas('service', function ($query) {
                $query->where('status', 'active');
            })
            ->orderBy('service_id')
            ->lockForUpdate()
            ->get();

        if ($serviceIds->diff(
            $branchServices->pluck('service_id')
        )->isNotEmpty()) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'Some package services are unavailable at the selected branch.',
                ],
            ]);
        }

        return $branchServices;
    }

    /**
     * Store assigned services and historical service information.
     */
    private function createAppointmentServices(
        Appointment $appointment,
        array $assignedServices,
        Collection $branchServices
    ): void {

        $branchServiceMap = $branchServices->keyBy('service_id');

        $services = [];

        foreach ($assignedServices as $assigned) {
            $branchService = $branchServiceMap->get(
                $assigned['service_id']
            );

            if (!$branchService || !$branchService->service) {
                throw ValidationException::withMessages([
                    'salon_package_id' => [
                        'Appointment service information is unavailable.',
                    ],
                ]);
            }

            $services[] = [
                'service_id' => $assigned['service_id'],
                'stylist_id' => $assigned['stylist_id'],
                'assignment_type' => $assigned['assignment_type'],
                'service_name' => $branchService->service->name,
                'price' => $branchService->price,
                'duration' => $assigned['duration'],
                'sequence_order' => $assigned['sequence_order'],
            ];
        }

        $appointment->appointmentServices()->createMany($services);
    }
    /**
     * Rebuild service windows using stored appointment information.
     */
    private function buildStoredServiceWindows(
        Collection $appointmentServices,
        Carbon $appointmentStart
    ): array {

        if ($appointmentServices->isEmpty()) {
            throw new LogicException(
                'The appointment does not contain services.'
            );
        }

        // Preserve the original service sequence.
        $appointmentServices = $appointmentServices
            ->sortBy('sequence_order')
            ->values();

        $serviceWindows = [];
        $cursor = $appointmentStart->copy();

        foreach ($appointmentServices as $index => $service) {

            $serviceId = (int) $service->service_id;
            $duration = (int) $service->duration;
            $sequenceOrder = (int) $service->sequence_order;

            // Validate stored service information.
            if (
                $serviceId <= 0 ||
                $duration <= 0 ||
                $duration >= 1440 ||
                $sequenceOrder !== $index + 1
            ) {
                throw new LogicException(
                    'Invalid stored appointment service information.'
                );
            }

            // Calculate the new service time window.
            $start = $cursor->copy();
            $end = $start->copy()->addMinutes($duration);

            // Prevent overnight appointments.
            if (!$appointmentStart->isSameDay($end)) {
                throw ValidationException::withMessages([
                    'start_time' => [
                        'The appointment cannot extend to the next day.',
                    ],
                ]);
            }

            $serviceWindows[] = [
                'service_id' => $serviceId,
                'duration' => $duration,
                'sequence_order' => $sequenceOrder,
                'start_time' => $start,
                'end_time' => $end,
            ];

            $cursor = $end->copy();
        }

        return $serviceWindows;
    }

    /**
     * Update notes for a customer-owned appointment.
     */
    public function updateCustomerNotes(
        int $appointmentId,
        int $customerId,
        ?string $notes
    ): Appointment {

        return DB::transaction(function () use (
            $appointmentId,
            $customerId,
            $notes
        ) {

            // Retrieve and lock the customer's appointment.
            $appointment = Appointment::query()
                ->where('customer_id', $customerId)
                ->lockForUpdate()
                ->findOrFail($appointmentId);

            // Validate the appointment status.
            if (!in_array($appointment->status, [
                'pending',
                'pending_payment',
                'confirmed',
            ], true)) {
                abort(409, 'Appointment notes cannot be updated.');
            }

            // Prevent updates to expired payment reservations.
            if (
                $appointment->status === 'pending_payment' &&
                (
                    !$appointment->expires_at ||
                    $appointment->expires_at->lte(now())
                )
            ) {
                abort(409, 'The appointment reservation has expired.');
            }

            // Retrieve the appointment start time.
            $appointmentStart = Carbon::parse(
                $appointment->appointment_date->format('Y-m-d')
                    . ' ' .
                    $appointment->start_time
            );

            // Prevent updates after the appointment has started.
            if ($appointmentStart->lte(now())) {
                abort(409, 'The appointment has already started.');
            }

            // Update only the appointment notes.
            $appointment->update([
                'notes' => $notes,
            ]);

            return $appointment;
        }, 3);
    }
}
