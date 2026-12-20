<?php

namespace App\Http\Controllers;

use App\Http\Resources\AppointmentStatusHistoryResource;
use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentStatusHistoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Appointment $appointment)
    {
        try {
            // Retrieve appointment status histories
            $histories = $appointment->statusHistories()->get();

            // Return API Resource
            return AppointmentStatusHistoryResource::collection($histories)
                ->additional([
                    'success' => true,
                    'message' => 'Appointment status histories retrieved successfully',
                ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve appointment status histories',
                'error' => $e->getMessage(),
            ], 500);
        }
    
    }
}
