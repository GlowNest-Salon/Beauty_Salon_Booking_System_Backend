<?php

namespace App\Http\Controllers;

use App\Http\Resources\AppointmentServiceResource;
use App\Models\Appointment;
use App\Models\StaffBranch;
use Illuminate\Http\Request;

class AppointmentServiceController extends Controller
{
    /**
     * Display services belonging to an authorized appointment.
     */
    public function index(Request $request, Appointment $appointment)
    {
        // Restrict access to the user's assigned branches.
        $appointment = Appointment::query()
            ->whereIn(
                'branch_id',
                StaffBranch::query()
                    ->where('user_id', $request->user()->id)
                    ->select('branch_id')
            )
            ->findOrFail($appointment->id);

        // Retrieve services in the correct sequence.
        $services = $appointment->appointmentServices()
            ->orderBy('sequence_order')
            ->orderBy('id')
            ->get();

        return AppointmentServiceResource::collection($services)
            ->additional([
                'success' => true,
                'message' => 'Appointment services retrieved successfully',
            ]);
    }
}
