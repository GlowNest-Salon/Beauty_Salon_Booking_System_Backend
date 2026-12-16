<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerCouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'coupon_id' => $this->coupon_id,
            'code' => $this->code,

            // Coupon campaign information.
            'coupon' => $this->whenLoaded('coupon', function () {
                return [
                    'id' => $this->coupon->id,
                    'name' => $this->coupon->name,
                    'description' => $this->coupon->description,
                    'branch_id' => $this->coupon->branch_id,
                    'scope' => $this->coupon->branch_id === null
                        ? 'global'
                        : 'branch',

                    'coupon_type' => new CouponTypeResource(
                        $this->coupon->whenLoaded('couponType')
                    ),

                    'discount_type' => $this->coupon->discount_type,
                    'discount_value' => $this->coupon->discount_value,
                    'minimum_amount' => $this->coupon->minimum_amount,
                    'maximum_discount' => $this->coupon->maximum_discount,
                ];
            }),

            // Personal coupon information.
            'status' => $this->getCouponStatus(),
            'acquired_at' => $this->acquired_at?->toDateTimeString(),
            'expires_at' => $this->expires_at?->toDateTimeString(),
            'reserved_until' => $this->reserved_until?->toDateTimeString(),
            'used_at' => $this->used_at?->toDateTimeString(),
        ];
    }

    // Determine the effective coupon status.
    private function getCouponStatus(): string
    {
        if (
            $this->status === 'available' &&
            $this->expires_at->lessThanOrEqualTo(now())
        ) {
            return 'expired';
        }

        return $this->status;
    }
}