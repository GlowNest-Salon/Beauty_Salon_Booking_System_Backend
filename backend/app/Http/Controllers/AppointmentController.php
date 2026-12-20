<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\AppointmentListRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\StaffBranch;
use App\Services\Appointment\AppointmentBookingService;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Http\Resources\AppointmentCollection;
use App\Http\Resources\StylistAppointmentResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    private const RELATIONS = [
        'appointmentServices.stylist.user',
        'salonPackage:id,package_type',
    ];

    private const DETAIL_RELATIONS = [
        'appointmentServices.stylist.user',
        'salonPackage:id,package_type',
        'statusHistories',
    ];

    /**
     * Inject appointment services.
     */
    public function __construct(
        private AppointmentBookingService $bookingService
    ) {}

    /**
     * Display a listing of appointments for authorized 
     */
    public function index(AppointmentListRequest $request):AppointmentCollection
    {
        return $this->listAppointments(
            $request,
            $this->accessibleAppointments($request)
        );
    }

    /**
     * Display appointments owned by the authenticated.
     * Customer Booking
     */
    public function myAppointments(AppointmentListRequest $request):AppointmentCollection
    {
        $query = Appointment::where(
            'customer_id',
            $request->user()->id
        );

        return $this->listAppointments($request, $query);
    }

    /**
     * Store a newly created appointment.
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = $this->bookingService->book(
            $request->validated(),
            (int) $request->user()->id,
            $request->stylistAssignments()
        );

        return response()->json([
            'success' => true,
            'message' => 'Appointment created successfully',
            'data' => new AppointmentResource(
                $appointment->loadMissing(self::DETAIL_RELATIONS)
            ),
        ], 201);
    }

    /**
     * Display the specified appointment.
     */
    public function show(Request $request, Appointment $appointment)
    {
        $appointment = $this->accessibleAppointments($request)->findOrFail($appointment->id);
        return $this->appointmentDetails($appointment);
    }

    /**
     * Display the authenticated user's appointment.
     * Customer Booking
     */
    public function showMyAppointment(Request $request, Appointment $appointment)
    {
        if ($appointment->customer_id != $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Appointment not found',
            ], 404);
        }
        return $this->appointmentDetails($appointment);
    }

    /**
     * Update an appointment by authorized staff.
     */
    public function update(UpdateAppointmentRequest $request, string $id): JsonResponse
    {

        $appointment = $this->bookingService->update(
            (int) $id,
            $request->validated(),
            $request->stylistAssignments(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Appointment updated successfully',
            'data' => new AppointmentResource(
                $appointment->loadMissing(self::DETAIL_RELATIONS)
            ),
        ], 200);
    }

    /**
     * Allow customers to update their own appointment notes.
     */
    public function updateMyNotes(Request $request, string $id): JsonResponse
    {
        // Prevent changes to protected appointment fields.
        if ($request->except('notes') !== []) {
            throw ValidationException::withMessages([
                'fields' => [
                    'Only appointment notes can be updated.',
                ],
            ]);
        }

        // Validate customer notes.
        $validated = $request->validate([
            'notes' => ['present', 'nullable', 'string', 'max:255'],
        ]);

        $appointment = $this->bookingService->updateCustomerNotes(
            (int) $id,
            (int) $request->user()->id,
            $validated['notes']
        );

        return response()->json([
            'success' => true,
            'message' => 'Appointment notes updated successfully',
            'data' => new AppointmentResource(
                $appointment->loadMissing(self::DETAIL_RELATIONS)
            ),
        ], 200);
    }

    /**
     * Soft delete the specified appointment.
     */
    public function destroy(Request $request, Appointment $appointment)
    {
        try {
            return DB::transaction(function () use ($request, $appointment) {

                // Retrieve and lock an authorized appointment.
                $appointment = $this->accessibleAppointments($request)
                    ->lockForUpdate()
                    ->findOrFail($appointment->id);

                // Only cancelled or expired appointments can be archived.
                if (!in_array($appointment->status, [
                    'cancelled',
                    'expired',
                ], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This appointment cannot be archived',
                    ], 409);
                }

                // Protect appointments with payment records.
                if ($appointment->payments()->exists()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Appointment with payment records cannot be archived',
                    ], 409);
                }

                // Soft delete appointment.
                $appointment->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'Appointment archived successfully',
                ], 200);
            });
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Appointment not found',
            ], 404);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to archive appointment',
            ], 500);
        }
    }

    /**
     * Display archived appointments.
     */
    public function archived(AppointmentListRequest $request):AppointmentCollection
    {
        return $this->listAppointments(
            $request,
            $this->accessibleAppointments($request)->onlyTrashed()
        );
    }

    /**
     * Restore an archived appointment.
     */
    public function restore(Request $request, string $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                // Retrieve and lock an authorized archived appointment.
                $appointment = $this->accessibleAppointments($request)
                    ->onlyTrashed()
                    ->lockForUpdate()
                    ->findOrFail($id);

                // Check whether the appointment can be restored.
                if (!in_array($appointment->status, [
                    'cancelled',
                    'expired',
                ], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This appointment cannot be restored',
                    ], 409);
                }

                // Restore without changing the appointment status.
                $appointment->restore();

                // Load required relationships.
                $appointment->loadMissing(self::DETAIL_RELATIONS);

                return response()->json([
                    'success' => true,
                    'message' => 'Appointment restored successfully',
                    'data' => new AppointmentResource($appointment),
                ], 200);
            });
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Archived appointment not found',
            ], 404);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to restore appointment',
            ], 500);
        }
    }

    /**
     * Display appointments assigned to the authenticated stylist
     */
    public function assignedAppointments(AppointmentListRequest $request): JsonResponse 
    {
        $validated = $request->validated();
        
        $appointments = $this->assignedAppointmentsQuery($request)
            ->with('appointmentServices')
            ->orderByDesc('appointment_date')
            ->orderBy('start_time')
            ->orderByDesc('id')
            ->paginate(
                perPage: (int) ($validated['per_page'] ?? 10),
                page: (int) ($validated['page'] ?? 1)
            )->withQueryString();   

        return StylistAppointmentResource::collection($appointments)->additional([
            'success' => true,
            'message' => 'Assigned appointments retrieved successfully'
        ])->response()->setStatusCode(200);
    }

    /**
     * Display a specific appointment assigned to the stylist
     */
    public function showAssignedAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $appointment = $this->assignedAppointmentsQuery($request)
            ->with('appointmentServices')->findOrFail($appointment->id);

        return response()->json([
            'success' => true,
            'message' => 'Assigned appointment retrieved successfully.',
            'data' => new StylistAppointmentResource($appointment),
        ],200);
    }

    /**
     * Shared appointment listing logic.
     */
    private function listAppointments(AppointmentListRequest $request, Builder $query): AppointmentCollection
    {

        $validated = $request->validated();
        // Retrieve appointments with sorting and pagination.
        $appointments = $query
            ->with(self::RELATIONS)
            ->orderByDesc('appointment_date')
            ->orderBy('start_time')
            ->orderByDesc('id')
            ->paginate(
                perPage: (int) ($validated['per_page'] ?? 10),
                page: (int) ($validated['page'] ?? 1)
            )
            ->withQueryString();

        return new AppointmentCollection($appointments);
    }

    /**
     * Shared appointment details logic.
     */
    private function appointmentDetails(Appointment $appointment)
    {
        // Load required appointment relationships.
        $appointment->loadMissing(self::DETAIL_RELATIONS);

        return response()->json([
            'success' => true,
            'message' => 'Appointment retrieved successfully',
            'data' => new AppointmentResource($appointment),
        ], 200);
    }



    // Restrict appointments to the user's assigned branches.
    private function accessibleAppointments(Request $request): Builder
    {
        return Appointment::query()
            ->whereIn(
                'branch_id',
                StaffBranch::query()
                    ->where('user_id', $request->user()->id)
                    ->select('branch_id')
            );
    }

    /**
     * Restrict appointments to stylist's assigned branch and assigned services
     */

    private function assignedAppointmentsQuery(Request $request): Builder
    {  
        // Retrieve the authenticated stylist profile
        $stylist = $request->user()->stylist;

        // ensure the user has stylist profile
        abort_unless($stylist, 403, 'Stylist profile not found.');

        // Restrict appointments by branch and stylist assignment
        return $this->accessibleAppointments($request)
            ->whereHas('appointmentServices', function ($query) use ($stylist){
                $query->where('stylist_id', $stylist->id);
            }); 
    }
}
