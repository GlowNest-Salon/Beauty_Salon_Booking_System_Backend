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
            'stylist_id' => $this->stylist_id,

            // Booking information
            'booking_type' => $this->booking_type,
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

            // Relationships
            'services' => AppointmentServiceResource::collection(
                $this->whenLoaded('appointmentServices')
            ),

            'status_history' => AppointmentStatusHistoryResource::collection(
                $this->whenLoaded('statusHistories')
            ),

            // Timestamps
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
