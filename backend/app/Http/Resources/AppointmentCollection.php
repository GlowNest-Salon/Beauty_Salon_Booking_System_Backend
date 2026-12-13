<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class AppointmentCollection extends ResourceCollection
{
    public $collects = AppointmentResource::class;

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'Appointments retrieved successfully',
        ];
    }
}