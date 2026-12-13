<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StylistAppointmentResource extends JsonResource
{
    /**
     * Transform the appointment into a stylist-specific response.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Retrieve the authenticated stylist.
        $stylistId = (int) $request->user()->stylist->id;

        // Initialize the appointment start time.
        $cursor = Carbon::parse(
            $this->appointment_date->format('Y-m-d')
            . ' ' . $this->start_time
        );

        $assignedServices = [];

        // Process services in their booking sequence.
        foreach (
            $this->appointmentServices->sortBy('sequence_order')
            as $service
        ) {
            $startTime = $cursor->copy();

            $endTime = $startTime->copy()
                ->addMinutes((int) $service->duration);

            // Include only services assigned to the current stylist.
            if ((int) $service->stylist_id === $stylistId) {
                $assignedServices[] = [
                    'id' => $service->id,
                    'service_id' => $service->service_id,
                    'service_name' => $service->service_name,
                    'duration' => (int) $service->duration,
                    'sequence_order' => (int) $service->sequence_order,
                    'start_time' => $startTime->format('H:i:s'),
                    'end_time' => $endTime->format('H:i:s'),
                    'assignment_type' => $service->assignment_type,
                ];
            }

            // Advance to the next service.
            $cursor = $endTime;
        }

        return [
            'id' => $this->id,
            'appointment_code' => $this->appointment_code,
            'branch_id' => $this->branch_id,
            'package_name' => $this->package_name,
            'appointment_date' => $this->appointment_date
                ->format('Y-m-d'),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'status' => $this->status,
            'notes' => $this->notes,
            'services' => $assignedServices,
        ];
    }
}