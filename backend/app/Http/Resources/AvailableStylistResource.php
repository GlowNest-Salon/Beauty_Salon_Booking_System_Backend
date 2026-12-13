<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AvailableStylistResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Stylist identification.
            'id' => $this['id'],

            // Stylist profile information.
            'name' => $this['name'],
            'profile_image' => $this['profile_image'] ?? null,

            // Stylist professional information.
            'specialization' => $this['specialization'],
            'experience_years' => (int) $this['experience_years'],

            // Determine whether the stylist is available on the selected appointment date.
            'is_available' => (bool) $this['is_available'],

            // Total number of available appointment start times.
            'available_slots_count' => (int) $this['available_slots_count'],
        ];
    }
}