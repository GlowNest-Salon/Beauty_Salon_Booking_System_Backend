<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponUsageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'coupon_id' => $this->coupon_id,
            'customer_coupon_id' => $this->customer_coupon_id,
            'customer_id' => $this->customer_id,
            'appointment_id' => $this->appointment_id,

            // Coupon campaign information.
            'coupon' => $this->whenLoaded('coupon', function () {
                return [
                    'id' => $this->coupon->id,
                    'name' => $this->coupon->name,
                    'branch_id' => $this->coupon->branch_id,
                    'scope' => $this->coupon->branch_id === null
                        ? 'global'
                        : 'branch',
                ];
            }),

            // Personal coupon information.
            'customer_coupon' => $this->whenLoaded(
                'customerCoupon',
                function () {
                    return [
                        'id' => $this->customerCoupon->id,
                        'code' => $this->customerCoupon->code,
                    ];
                }
            ),

            // Customer information.
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer->id,
                    'name' => $this->customer->name,
                ];
            }),

            // Appointment information.
            'appointment' => $this->whenLoaded(
                'appointment',
                function () {
                    return [
                        'id' => $this->appointment->id,
                        'appointment_code' =>
                            $this->appointment->appointment_code,
                        'branch_id' => $this->appointment->branch_id,
                        'package_name' => $this->appointment->package_name,
                        'status' => $this->appointment->status,

                        'branch' => $this->when(
                            $this->appointment->relationLoaded('branch'),
                            fn () => [
                                'id' => $this->appointment->branch?->id,
                                'name' => $this->appointment->branch?->name,
                            ]
                        ),
                    ];
                }
            ),

            // Coupon usage information.
            'discount_amount' => $this->discount_amount,
            'used_at' => $this->used_at?->toDateTimeString(),
        ];
    }
}