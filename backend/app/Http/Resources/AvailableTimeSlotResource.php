<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AvailableTimeSlotResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Appointment start and end times.
            'start_time' => $this['start_time'],
            'end_time' => $this['end_time'],

            // Determine whether the time slot can be selected.
            'is_available' => (bool) $this['is_available'],

            //  the time slot is unavailable Null indicates that the time slot is available.
            'reason' => $this['reason'] ?? null,
        ];
    }
}