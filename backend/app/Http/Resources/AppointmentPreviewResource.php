<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentPreviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Selected branch information.
            'branch_id' => $this['branch_id'],
            'branch_name' => $this['branch_name'],

            // Selected package information.
            'salon_package_id' => $this['salon_package_id'],
            'package_name' => $this['package_name'],
            'booking_type' => $this['booking_type'],

            // Selected stylist or automatic assignment.
            'stylist_id' => $this['stylist_id'],
            'stylist_name' => $this['stylist_name'],

            // Appointment schedule information.
            'appointment_date' => $this['appointment_date'],
            'start_time' => $this['start_time'],
            'end_time' => $this['end_time'],
            'duration' => (int) $this['duration'],

            // Services included in the selected package.
            'services' => $this['services'],

            // Appointment pricing information.
            'subtotal' => $this['pricing']['subtotal'],
            'discount_amount' => $this['pricing']['discount_amount'],
            'total_amount' => $this['pricing']['total_amount'],

            // Payment information.
            'deposit_amount' => $this['pricing']['deposit_amount'],
            'remaining_amount' => $this['pricing']['remaining_amount'],

            // Optional customer notes.
            'notes' => $this['notes'] ?? null,
        ];
    }
}