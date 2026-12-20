<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentServiceResource extends JsonResource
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
            'appointment_id' => $this->appointment_id,
            'service_id' => $this->service_id,

            // Stylist assignment information
            'stylist_id' => $this->stylist_id,
            'assignment_type' => $this->assignment_type,

            // Historical service information
            'service_name' => $this->service_name,
            'price' => $this->price,
            'duration' => $this->duration,
            'sequence_order' => $this->sequence_order,

            // Assigned stylist information
            'stylist' => $this->whenLoaded('stylist', function () {

                $stylist = $this->stylist;

                // Access user information only when eager loaded.
                $user = $stylist->relationLoaded('user') ? $stylist->user : null;

                return [
                    'id' => $stylist->id,
                    'specialization' => $stylist->specialization,
                    'name' => $user?->name,
                    'profile_image' => $user?->profile_image,
                ];
            }),
        ];
    }
}