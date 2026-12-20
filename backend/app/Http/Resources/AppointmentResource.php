<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Identification
            'id' => $this->id,
            'appointment_code' => $this->appointment_code,

            // Foreign keys
            'branch_id' => $this->branch_id,
            'customer_id' => $this->customer_id,
            'salon_package_id' => $this->salon_package_id,

            // Booking information
            'booking_type' => $this->whenLoaded(
                'salonPackage',
                fn () => $this->booking
            ),

            'package_name' => $this->package_name,

            // Overall stylist assignment mode
            'assignment_mode' => $this->whenLoaded(
                'appointmentServices',
                fn () => $this->assignment_mode
            ),

            // Appointment schedule
            'appointment_date' => $this->appointment_date->format('Y-m-d'),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,

            // Pricing information
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'total_amount' => $this->total_amount,
            'deposit_amount' => $this->deposit_amount,

            // Reservation information
            'status' => $this->status,
            'expires_at' => $this->expires_at?->toISOString(),
            'notes' => $this->notes,

            // Appointment services
            'services' => AppointmentServiceResource::collection(
                $this->whenLoaded('appointmentServices')
            ),

            // Appointment status history
            'status_history' => AppointmentStatusHistoryResource::collection(
                $this->whenLoaded('statusHistories')
            ),

            // Timestamps
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}