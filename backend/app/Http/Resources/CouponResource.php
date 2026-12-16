<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    // Transform the coupon campaign into an API response.
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            // Campaign information.
            'name' => $this->name,
            'description' => $this->description,

            // Coupon type and scope.
            'coupon_type_id' => $this->coupon_type_id,
            'branch_id' => $this->branch_id,
            'scope' => $this->branch_id === null
                ? 'global'
                : 'branch',

            'coupon_type' => new CouponTypeResource(
                $this->whenLoaded('couponType')
            ),

            // Branch information.
            'branch' => $this->whenLoaded('branch', function () {
                return [
                    'id' => $this->branch->id,
                    'name' => $this->branch->name,
                ];
            }),

            // Discount configuration.
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'minimum_amount' => $this->minimum_amount,
            'maximum_discount' => $this->maximum_discount,

            // Campaign period.
            'start_date' => $this->start_date?->toDateTimeString(),
            'end_date' => $this->end_date?->toDateTimeString(),

            // Usage limits.
            'usage_limit' => $this->usage_limit,
            'usage_per_customer' => $this->usage_per_customer,

            // Campaign status.
            'status' => $this->status,
            'campaign_status' => $this->getCampaignStatus(),

            // Reward configuration.
            'reward_rule' => $this->whenLoaded('rewardRule', function () {
                return [
                    'required_spending' => $this->rewardRule->required_spending,
                    'required_visits' => $this->rewardRule->required_visits,
                    'minimum_qualifying_amount' => $this->rewardRule->minimum_qualifying_amount,
                    'validity_days' => $this->rewardRule->validity_days,
                ];
            }),

            // Campaign creator.
            'created_by' => $this->created_by,

            'creator' => $this->whenLoaded('createdBy', function () {
                return [
                    'id' => $this->createdBy->id,
                    'name' => $this->createdBy->name,
                ];
            }),

            // Timestamps.
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }

    // Determine the current campaign status.
    private function getCampaignStatus(): string
    {
        $now = now();

        if ($this->status === 'inactive') {
            return 'inactive';
        }

        if ($this->start_date->greaterThan($now)) {
            return 'upcoming';
        }

        if ($this->end_date->lessThanOrEqualTo($now)) {
            return 'expired';
        }

        return 'ongoing';
    }
}