<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalonPackagePublicResource extends JsonResource
{
    /**
     * Transform the salon package into a public API response.
     */
    public function toArray(Request $request): array
    {
        return [
            // Basic package information.
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image' => $this->image,
            'sequence_type' => $this->sequence_type,

            // Package summary.
            'total_services' => $this->packageServices->count(),
            'total_duration' => (int) $this->total_duration,
            'currency' => 'USD',

            // Package price range across available branches.
            'min_package_price' => $this->min_price,
            'max_package_price' => $this->max_price,
            'available_branch_count' => $this->available_branch_count,

            // Services included in the package.
            'services' => $this->packageServices
                ->map(function ($item) {

                    $service = $item->service;

                    return [
                        'id' => $service->id,
                        'name' => $service->name,
                        'description' => $service->description,
                        'duration' => (int) $service->duration,
                        'image' => $service->image,
                        'sequence_order' => $item->sequence_order,
                    ];
                })
                ->values(),

            // Available branches and branch-specific pricing.
            'available_branches' => collect($this->branches)
                ->map(function ($branch) {

                    $totalServicePrice = (float) $branch['total_service_price'];
                    $savings = (float) $branch['savings'];

                    return [
                        'branch_id' => $branch['branch_id'],
                        'branch_name' => $branch['branch_name'],
                        'total_service_price' => $branch['total_service_price'],
                        'package_price' => $branch['price'],
                        'savings' => $branch['savings'],

                        // Calculate the package discount percentage.
                        'discount_percentage' => $totalServicePrice > 0
                            ? round(($savings / $totalServicePrice) * 100, 2)
                            : 0,
                    ];
                })
                ->values(),
        ];
    }
}