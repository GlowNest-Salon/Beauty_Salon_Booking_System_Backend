<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends FormRequest
{
    // Only authorized admins can update coupon campaigns.
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        // Super Admin can manage global campaigns.
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Branch Admin must have the required permissions.
        return $user->role?->slug === 'admin'
            && $user->hasPermission('update-coupons')
            && $user->hasPermission('manage-branch-coupons');
    }

    public function rules(): array
    {
        return [
            // Coupon campaign information.
            'coupon_type_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('coupon_types', 'id')
                    ->where('is_active', true),
            ],

            'branch_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('branches', 'id')
                    ->where('status', 'active'),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            // Discount configuration.
            'discount_type' => [
                'sometimes',
                'required',
                Rule::in(['percentage', 'fixed']),
            ],

            'discount_value' => [
                'sometimes',
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:99999999.99',
            ],

            'minimum_amount' => [
                'sometimes',
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],

            'maximum_discount' => [
                'sometimes',
                'nullable',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:99999999.99',
            ],

            // Campaign validity period.
            'start_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d H:i:s',
            ],

            'end_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d H:i:s',
            ],

            // Coupon usage limits.
            'usage_limit' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'usage_per_customer' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'status' => [
                'sometimes',
                'required',
                Rule::in(['active', 'inactive']),
            ],

            // Reward configuration.
            'reward_rule' => [
                'sometimes',
                'required',
                'array:required_spending,required_visits,minimum_qualifying_amount,validity_days',
            ],

            'reward_rule.required_spending' => [
                'sometimes',
                'nullable',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:99999999.99',
            ],

            'reward_rule.required_visits' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'reward_rule.minimum_qualifying_amount' => [
                'sometimes',
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],

            'reward_rule.validity_days' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:365',
            ],

            // Backend-controlled fields.
            'id' => ['missing'],
            'created_by' => ['missing'],
            'code' => ['missing'],
            'first_time_customer_only' => ['missing'],
            'created_at' => ['missing'],
            'updated_at' => ['missing'],
        ];
    }
}
