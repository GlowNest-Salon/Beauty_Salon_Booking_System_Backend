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

            // Package summary.
            'total_services' => $this->packageServices->count(),
            'total_duration' => (int) $this->total_duration,
            'currency' => 'USD',

            // Package price range across available branches.
            'min_package_price' => $this->min_price,
            'max_package_price' => $this->max_price,

            // Number of branches offering this package.
            'available_branch_count' => $this->available_branch_count,

            // Services included in the package.
            'services' => $this->packageServices
                ->map(function ($item) {
                    return [
                        'id' => $item->service->id,
                        'name' => $item->service->name,
                        'description' => $item->service->description,
                        'duration' => (int) $item->service->duration,
                        'image' => $item->service->image,
                    ];
                })
                ->values(),

            // Available branches and branch-specific pricing.
            'available_branches' => collect($this->branches)
                ->map(function ($branch) {

                    $totalServicePrice = (float)
                        $branch['total_service_price'];

                    $savings = (float) $branch['savings'];

                    // Calculate the package discount percentage.
                    $discountPercentage = $totalServicePrice > 0
                        ? round(
                            ($savings / $totalServicePrice) * 100,
                            2
                        )
                        : 0;

                    return [
                        'branch_id' => $branch['branch_id'],
                        'branch_name' => $branch['branch_name'],

                        // Original price before package discount.
                        'total_service_price' =>
                            $branch['total_service_price'],

                        // Final package selling price.
                        'package_price' => $branch['price'],

                        // Customer savings.
                        'savings' => $branch['savings'],

                        'discount_percentage' => $discountPercentage,
                    ];
                })
                ->values(),
        ];
    }
}
