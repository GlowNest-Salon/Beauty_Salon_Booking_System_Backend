<?php

namespace App\Http\Controllers;

use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    /**
     * Display a listing of appointments for authorized 
     */
    public function index(Request $request)
    {
        return $this->listAppointments(
            $request,
            Appointment::query()
        );
    }

    /**
     * Display appointments owned by the authenticated.
     * Customer Booking
     */
    public function myAppointments(Request $request)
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
    public function store(Request $request)
    {
        // Wait for Salon Package to completed
    }

    /**
     * Display the specified appointment.
     */
    public function show(Appointment $appointment)
    {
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
     * Update the specified appointment.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Soft delete the specified appointment.
     */
    public function destroy(Appointment $appointment)
    {
        try {
            return DB::transaction(function () use ($appointment) {

                // Retrieve and lock appointment
                $appointment = Appointment::query()
                    ->lockForUpdate()
                    ->findOrFail($appointment->id);

                // Check appointment can be archived
                if (!in_array($appointment->status, [
                    'cancelled',
                    'expired',
                ], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This appointment cannot be archived',
                    ], 409);
                }

                // Check existing payment records
                if ($appointment->payments()->exists()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Appointment with payment records cannot be archived',
                    ], 409);
                }

                // Soft delete appointment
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
            return response()->json([
                'success' => false,
                'message' => 'Failed to archive appointment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display archived appointments.
     */
    public function archived(Request $request)
    {
        return $this->listAppointments(
            $request,
            Appointment::onlyTrashed()
        );
    }

    /**
     * Restore an archived appointment.
     */
    public function restore(Request $request, string $id)
    {
        try {
            return DB::transaction(function () use ($id) {

                // Retrieve and lock archived appointment
                $appointment = Appointment::onlyTrashed()
                    ->lockForUpdate()
                    ->findOrFail($id);

                // Check appointment can be restored
                if (!in_array($appointment->status, [
                    'cancelled',
                    'expired',
                ], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'This appointment cannot be restored',
                    ], 409);
                }

                // Restore appointment
                $appointment->restore();

                // Load appointment services
                $appointment->load('appointmentServices');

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
            return response()->json([
                'success' => false,
                'message' => 'Failed to restore appointment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Private Helper Methods
     * Shared appointment listing logic.
     */
    private function listAppointments(Request $request, Builder $query)
    {
        // Validate request
        $validated = $request->validate([
            'status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'pending_payment',
                    'confirmed',
                    'in_progress',
                    'completed',
                    'cancelled',
                    'expired',
                    'no_show',
                ]),
            ],
            'appointment_date' => 'nullable|date_format:Y-m-d',
            'branch_id' => 'nullable|integer|min:1',
            'customer_id' => 'nullable|integer|min:1',
            'stylist_id' => 'nullable|integer|min:1',
            'search' => 'nullable|string|max:50',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        try {
            // Eager loading
            $query->with('appointmentServices');

            // Apply filters
            foreach (
                [
                    'status',
                    'appointment_date',
                    'branch_id',
                    'customer_id',
                    'stylist_id',
                ] as $field
            ) {
                if (isset($validated[$field])) {
                    $query->where($field, $validated[$field]);
                }
            }

            // Search by appointment code
            if (isset($validated['search'])) {
                $query->where(
                    'appointment_code',
                    'like',
                    '%' . $validated['search'] . '%'
                );
            }

            // Sorting and pagination
            $appointments = $query
                ->latest('created_at')
                ->orderByDesc('id')
                ->paginate($validated['per_page'] ?? 10)
                ->withQueryString();

            // Return API Resource
            return AppointmentResource::collection($appointments)
                ->additional([
                    'success' => true,
                    'message' => 'Appointments retrieved successfully',
                ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve appointments',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Shared appointment details logic.
     */
    private function appointmentDetails(Appointment $appointment)
    {
        try {
            // Load appointment services
            $appointment->load('appointmentServices');

            return response()->json([
                'success' => true,
                'message' => 'Appointment retrieved successfully',
                'data' => new AppointmentResource($appointment),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve appointment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
}
