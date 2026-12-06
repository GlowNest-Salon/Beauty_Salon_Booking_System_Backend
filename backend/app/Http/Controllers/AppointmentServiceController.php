<?php

namespace App\Http\Controllers;

use App\Http\Resources\AppointmentServiceResource;
use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Appointment $appointment)
    {
        try {
            // Retrieve appointment services
            $services = $appointment->appointmentServices()
                ->orderBy('id')
                ->get();

            // Returna api resource
            return AppointmentServiceResource::collection($services)
                ->additional([
                    'success' => true,
                    'message' => 'Appointment services retrieved successfully',
                ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve appointment services',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // wait business rule
    }

    /**
     * Calculate Booking / appointment price
     */
    public function calculatePrice(Request $request)
    {
        // wait salon package
    }


}
