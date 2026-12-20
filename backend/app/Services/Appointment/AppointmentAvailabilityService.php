<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use LogicException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentAvailabilityService
{
    // Appointment start time interval in minutes.
    public const SLOT_INTERVAL = 30;
    // Payment reservation duration in minutes.
    public const HOLD_MINUTES = 3;
    // Maximum number of days allowed for advance booking
    public const MAX_ADVANCE_BOOKING_DAYS = 7;

    /**
     * Calculate the total duration of all package services.
     */
    public function calculateDuration(Collection $branchServices): int
    {
        $duration = 0;
        foreach ($branchServices as $branchService) {
            // Ensure the relationship was loaded in advance.
            if (!$branchService->relationLoaded('service') || !$branchService->service) {
                throw ValidationException::withMessages([
                    'salon_package_id' => ['Package service information is unavailable.',],
                ]);
            }

            // Get the duration of the individual service.
            $serviceDuration = (int) $branchService->service->duration;

            // Ensure the service duration is valid.
            if ($serviceDuration <= 0) {
                throw ValidationException::withMessages([
                    'salon_package_id' => ['The selected package contains an invalid service duration.',],
                ]);
            }
            $duration += $serviceDuration;
        }

        // Prevent empty or overnight appointments.
        if ($duration <= 0 || $duration >= 1440) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'Invalid total appointment duration.',
                ],
            ]);
        }

        return $duration;
    }

    /**
     *  Batch-load scheduling data upfront; lock only inside the booking transaction.
     */
    public function loadSchedule(
        int $branchId,
        array $serviceIds,
        Carbon $date,
        bool $lock = false,
        ?int $excludeAppointmentId = null
    ): array {

        // Normalize the service IDs.
        $serviceIds = array_values(
            array_unique(array_map('intval', $serviceIds))
        );

        // Ensure the package contains services.
        if (
            empty($serviceIds) ||
            min($serviceIds) <= 0
        ) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['The selected package contains invalid or missing services.',],
            ]);
        }

        // Locking must be performed inside the caller's transaction.
        if ($lock && DB::transactionLevel() === 0) {
            throw new LogicException('Schedule locking requires a transaction.');
        }

        // Get the selected day and date.
        // Sunday = 0, Saturday = 6.
        $dayOfWeek = $date->dayOfWeek;
        $dateString = $date->toDateString();

        // Retrieve branch opening and closing hours.
        $branchHours = $this->getBranchHours(
            $branchId,
            $date,
            $lock
        );

        // Retrieve active stylists assigned to the selected branch.
        $stylistQuery = DB::table('stylists')
            ->where('status', 'active')
            ->whereIn('user_id', function ($query) use ($branchId) {
                $query->select('user_id')
                    ->from('staff_branches')
                    ->where('branch_id', $branchId);
            })
            ->orderBy('id');

        // Lock stylist records when required.
        $stylists = $this->applyLock(
            $stylistQuery,
            $lock
        )->get();

        // Retrieve all candidate stylist IDs.
        $stylistIds = $stylists->pluck('id')->all();

        // Retrieve stylist qualifications in a single query.
        $qualificationQuery = DB::table('stylist_services')
            ->whereIn('stylist_id', $stylistIds)
            ->whereIn('service_id', $serviceIds);

        $qualifications = $this->applyLock(
            $qualificationQuery,
            $lock
        )->get()->groupBy('stylist_id');

        // Keep stylists qualified for at least one package service.
        $stylists = $stylists->filter(
            function ($stylist) use ($qualifications, $serviceIds) {

                $qualifiedServiceIds = $qualifications
                    ->get($stylist->id, collect())
                    ->pluck('service_id')
                    ->map(fn($id) => (int) $id)
                    ->all();

                return !empty(array_intersect(
                    $serviceIds,
                    $qualifiedServiceIds
                ));
            }
        )->values();

        // Retrieve the qualified candidate stylist IDs.
        $stylistIds = $stylists->pluck('id')->all();

        // Retrieve stylist profile information.
        $users = DB::table('users')
            ->whereIn('id', $stylists->pluck('user_id')->all())
            ->select('id', 'name', 'profile_image')
            ->get()
            ->keyBy('id');

        // Retrieve working hours for all candidate stylists.
        $workingHourQuery = DB::table('working_hours')
            ->where('branch_id', $branchId)
            ->where('day_of_week', $dayOfWeek)
            ->whereIn('stylist_id', $stylistIds);

        $workingHours = $this->applyLock(
            $workingHourQuery,
            $lock
        )->get()->keyBy('stylist_id');

        // Retrieve scheduled breaks.
        $breakQuery = DB::table('staff_breaks')
            ->where('branch_id', $branchId)
            ->where('day_of_week', $dayOfWeek)
            ->whereIn('stylist_id', $stylistIds);

        $breaks = $this->applyLock($breakQuery, $lock)->get()->groupBy('stylist_id');

        // Retrieve approved leaves covering the selected date.
        $leaveQuery = DB::table('staff_leaves')
            ->where('branch_id', $branchId)
            ->where('status', 'approved')
            ->whereIn('stylist_id', $stylistIds)
            ->where('start_date', '<=', $dateString)
            ->where('end_date', '>=', $dateString);

        $leaves = $this->applyLock($leaveQuery, $lock)->get()->groupBy('stylist_id');

        // Capture time after acquiring the candidate stylist locks.
        $referenceTime = now();

        // Retrieve appointments that block stylist availability.
        // Check appointments across all branches.
        $appointmentQuery = Appointment::query()
            ->where('appointment_date', $dateString)

            // Find appointments containing candidate stylists.
            ->whereHas(
                'appointmentServices',
                function ($query) use ($stylistIds) {
                    $query->whereIn('stylist_id', $stylistIds);
                }
            )

            // Include appointments that block availability.
            ->where(function ($query) use ($referenceTime) {

                $query->whereIn('status', ['pending', 'confirmed', 'in_progress',])

                    // Include active payment reservations.
                    ->orWhere(
                        function ($paymentQuery) use ($referenceTime) {
                            $paymentQuery
                                ->where('status', 'pending_payment')
                                ->where('expires_at', '>', $referenceTime);
                        }
                    );
            })

            // Exclude the current appointment during rescheduling.
            ->when(
                $excludeAppointmentId !== null,
                function ($query) use ($excludeAppointmentId) {
                    $query->where('id', '!=', $excludeAppointmentId);
                }
            )

            // Load all appointment services in their stored sequence.
            ->with([
                'appointmentServices' => function ($query) use ($lock) {
                    $query->orderBy('sequence_order');
                    if ($lock) {
                        $query->lockForUpdate();
                    }
                },
            ]);

        // Retrieve matching appointments.
        $appointments = $this->applyLock($appointmentQuery, $lock)->get();

        // Calculate service-level conflicts once, outside the slot loops.
        $busyIntervals = $this->loadBusyIntervals($appointments, $stylistIds);

        // Return all scheduling data for in-memory processing.
        return [
            'branch_hours' => $branchHours,
            'stylists' => $stylists,
            'qualifications' => $qualifications,
            'users' => $users,
            'working_hours' => $workingHours,
            'breaks' => $breaks,
            'leaves' => $leaves,
            'busy_intervals' => $busyIntervals,
            'date' => $dateString,
            'reference_time' => $referenceTime,
        ];
    }


    /**
     * Calculate all stored service windows before grouping by stylist.
     * No database queries are performed here.
     */
    private function loadBusyIntervals(Collection $appointments, array $stylistIds): SupportCollection
    {
        $candidateIds = array_fill_keys(array_map('intval', $stylistIds), true);
        $intervals = collect();

        foreach ($appointments as $appointment) {
            if (!$appointment->relationLoaded('appointmentServices')) {
                throw new LogicException('Appointment services must be eager loaded.');
            }

            $services = $appointment->appointmentServices
                ->sortBy('sequence_order')->values();

            $date = Carbon::parse($appointment->appointment_date);
            $cursor = $this->atTime($date, $appointment->start_time);
            $appointmentEnd = $this->atTime($date, $appointment->end_time);

            // Fail closed if historical schedule data is inconsistent.
            if ($services->isEmpty() || $appointmentEnd->lte($cursor)) {
                throw new LogicException('Invalid stored appointment schedule: ' . $appointment->id);
            }

            foreach ($services as $index => $service) {
                $duration = (int) $service->duration;
                $stylistId = (int) $service->stylist_id;

                if (
                    (int) $service->sequence_order !== $index + 1 ||
                    $duration <= 0 || $duration >= 1440 || $stylistId <= 0
                ) {
                    throw new LogicException('Invalid stored appointment service: ' . $service->id);
                }

                $start = $cursor->copy();
                $end = $start->copy()->addMinutes($duration);

                if (!$start->isSameDay($end) || $end->gt($appointmentEnd)) {
                    throw new LogicException('Invalid stored service time window: ' . $service->id);
                }

                if (isset($candidateIds[$stylistId])) {
                    $intervals->push([
                        'stylist_id' => $stylistId,
                        'appointment_id' => $appointment->id,
                        'service_id' => $service->service_id,
                        'start_time' => $start,
                        'end_time' => $end,
                        'status' => $appointment->status,
                    ]);
                }

                // Advance even for services assigned to non-candidate stylists.
                $cursor = $end;
            }

            if (!$cursor->equalTo($appointmentEnd)) {
                throw new LogicException('Stored service durations do not match appointment: ' . $appointment->id);
            }
        }

        return $intervals->groupBy('stylist_id');
    }

    /**
     * Check whether a candidate stylist is qualified for a service.
     */
    public function isQualified(int $stylistId, int $serviceId, array $schedule): bool
    {
        return $schedule['qualifications']->get($stylistId, collect())
            ->contains(fn($qualification) => (int) $qualification->service_id === $serviceId);
    }

    /**
     * Return candidate stylists qualified for the requested service.
     */
    public function getQualifiedStylists(int $serviceId, array $schedule): SupportCollection
    {
        return $schedule['stylists']->filter(
            fn($stylist) => $this->isQualified((int) $stylist->id, $serviceId, $schedule)
        )->values();
    }

    /**
     * Validate the complete appointment time range and start-time grid.
     */
    public function appointmentUnavailableReason(
        Carbon $start,
        Carbon $end,
        array $schedule
    ): ?string {
        if ($start->lte($schedule['reference_time']->copy()->addMinutes(self::HOLD_MINUTES))) {
            return 'past_time';
        }

        $reason = $this->branchWindowReason($start, $end, $schedule);
        if ($reason !== null) {
            return $reason;
        }

        $opening = $this->atTime($start, $schedule['branch_hours']->open_time);
        $seconds = $start->getTimestamp() - $opening->getTimestamp();
        if ($seconds % (self::SLOT_INTERVAL * 60) !== 0 || $start->format('u') !== '000000') {
            return 'invalid_slot';
        }

        return null;
    }

    /**
     * Check branch boundaries without applying the appointment start grid.
     */
    private function branchWindowReason(Carbon $start, Carbon $end, array $schedule): ?string
    {
        if (
            $start->toDateString() !== $schedule['date'] ||
            $end->lte($start) || !$start->isSameDay($end) ||
            !$schedule['branch_hours']
        ) {
            return 'outside_branch_hours';
        }

        $hours = $schedule['branch_hours'];
        $opening = $this->atTime($start, $hours->open_time);
        $closing = $this->atTime($start, $hours->close_time);

        return $start->lt($opening) || $end->gt($closing)
            ? 'outside_branch_hours' : null;
    }

    /**
     * Retrieve the branch business hours for the selected date.
     */
    private function getBranchHours(
        int $branchId,
        Carbon $date,
        bool $lock = false
    ): ?object {

        $query = DB::table('branch_business_hours')
            ->where('branch_id', $branchId)
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_closed', false)
            ->whereNotNull('open_time')
            ->whereNotNull('close_time');

        $hours = $this->applyLock(
            $query,
            $lock
        )->first();

        // The branch has no valid business hours.
        if (!$hours) {
            return null;
        }

        $openingTime = $this->atTime(
            $date,
            $hours->open_time
        );

        $closingTime = $this->atTime(
            $date,
            $hours->close_time
        );

        // Reject invalid or overnight business hours.
        if ($closingTime->lte($openingTime)) {
            return null;
        }

        // Start times must be aligned to whole minutes.
        if ($openingTime->second !== 0) {
            return null;
        }

        return $hours;
    }

    /**
     * Determine why a stylist cannot perform an individual service.
     * The complete appointment must be validated separately.
     */
    public function unavailableReason(
        int $stylistId,
        int $serviceId,
        Carbon $start,
        Carbon $end,
        array $schedule
    ): ?string {
        $reason = $this->branchWindowReason($start, $end, $schedule);
        if ($reason !== null) {
            return $reason;
        }

        if (!$schedule['stylists']->contains(fn($stylist) => (int) $stylist->id === $stylistId)) {
            return 'stylist_unavailable';
        }

        if (!$this->isQualified($stylistId, $serviceId, $schedule)) {
            return 'stylist_not_qualified';
        }

        // Check approved stylist leaves.
        $leaves = $schedule['leaves']->get(
            $stylistId,
            collect()
        );

        if ($leaves->isNotEmpty()) {
            return 'approved_leave';
        }

        // Retrieve the stylist's working hours.
        $workingHours = $schedule['working_hours']->get(
            $stylistId
        );

        // Check whether the stylist is working on this date.
        if (
            !$workingHours ||
            $workingHours->is_day_off ||
            !$workingHours->start_time ||
            !$workingHours->end_time
        ) {
            return 'day_off';
        }

        $workingStart = $this->atTime(
            $start,
            $workingHours->start_time
        );

        $workingEnd = $this->atTime(
            $start,
            $workingHours->end_time
        );

        // Validate the stylist's working schedule.
        if ($workingEnd->lte($workingStart)) {
            return 'outside_working_hours';
        }

        // Ensure the appointment fits within stylist working hours.
        if (
            $start->lt($workingStart) ||
            $end->gt($workingEnd)
        ) {
            return 'outside_working_hours';
        }

        // Retrieve the stylist's scheduled breaks.
        $breaks = $schedule['breaks']->get($stylistId, collect());

        foreach ($breaks as $break) {
            $breakStart = $this->atTime($start, $break->start_time);
            $breakEnd = $this->atTime($start, $break->end_time);

            // Check whether the appointment overlaps a break.
            if ($this->overlaps(
                $start,
                $end,
                $breakStart,
                $breakEnd
            )) {
                return 'break_time';
            }
        }

        // Check precomputed busy intervals across all branches.
        $intervals = $schedule['busy_intervals']->get($stylistId, collect());

        foreach ($intervals as $interval) {
            if ($this->overlaps($start, $end, $interval['start_time'], $interval['end_time'])) {
                return $interval['status'] === 'pending_payment' ? 'reserved' : 'booked';
            }
        }

        // No scheduling conflicts were found.
        return null;
    }

    /**
     * Determine whether two time ranges overlap.
     */
    private function overlaps(Carbon $start, Carbon $end, Carbon $blockedStart, Carbon $blockedEnd): bool
    {
        return $start->lt($blockedEnd) &&
            $end->gt($blockedStart);
    }

    /**
     * Combine a date with a database time value.
     */
    private function atTime(Carbon $date, string $time): Carbon
    {
        return $date->copy()->setTimeFromTimeString($time)->setMicrosecond(0);
    }

    /**
     * Apply pessimistic locking when required.
     */
    private function applyLock($query, bool $lock)
    {
        return $lock ? $query->lockForUpdate() : $query;
    }

    /**
     * Build sequential time windows for all package services.
     */
    public function buildServiceWindows(
        SupportCollection $packageServices,
        Collection $branchServices,
        Carbon $appointmentStart
    ): array {

        // Ensure the package contains services.
        if ($packageServices->isEmpty()) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'The selected package does not contain services.',
                ],
            ]);
        }

        // Index branch services by service ID.
        $branchServiceMap = $branchServices->keyBy('service_id');

        $serviceWindows = [];

        // Initialize the scheduling cursor.
        $cursor = $appointmentStart->copy();

        foreach ($packageServices->values() as $index => $packageService) {

            // Retrieve the package service ID.
            $serviceId = (int) $packageService->service_id;

            // Retrieve the corresponding branch service.
            $branchService = $branchServiceMap->get($serviceId);

            // Ensure service information is available.
            if (!$branchService || !$branchService->service) {
                throw ValidationException::withMessages([
                    'salon_package_id' => [
                        'Package service information is unavailable.',
                    ],
                ]);
            }

            // Retrieve the service duration.
            $duration = (int) $branchService->service->duration;

            // Validate service duration.
            if ($duration <= 0 || $duration >= 1440) {
                throw ValidationException::withMessages([
                    'salon_package_id' => [
                        'The package contains an invalid service duration.',
                    ],
                ]);
            }

            // Calculate individual service time boundaries.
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

            // Build the service time window.
            $serviceWindows[] = [
                'service_id' => $serviceId,
                'duration' => $duration,
                'sequence_order' => $index + 1,
                'start_time' => $start,
                'end_time' => $end,
            ];

            // Advance to the next service.
            $cursor = $end->copy();
        }

        return $serviceWindows;
    }
}
