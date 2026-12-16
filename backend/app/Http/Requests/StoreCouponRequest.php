<?php

namespace App\Http\Requests;

use App\Models\CouponType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCouponRequest extends FormRequest
{
    // Only authorized admins can create coupon campaigns.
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
            && $user->hasPermission('create-coupons')
            && $user->hasPermission('manage-branch-coupons');
    }

    public function rules(): array
    {
        return [
            // Coupon campaign information.
            'coupon_type_id' => [
                'required',
                'integer',
                Rule::exists('coupon_types', 'id')
                    ->where('is_active', true),
            ],

            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')
                    ->where('status', 'active'),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            // Discount configuration.
            'discount_type' => [
                'required',
                Rule::in(['percentage', 'fixed']),
            ],

            'discount_value' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:99999999.99',
            ],

            'minimum_amount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],

            'maximum_discount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:99999999.99',
            ],

            // Campaign validity period.
            'start_date' => [
                'required',
                'date_format:Y-m-d H:i:s',
                'after_or_equal:now',
            ],

            'end_date' => [
                'required',
                'date_format:Y-m-d H:i:s',
                'after:start_date',
            ],

            // Coupon usage limits.
            'usage_limit' => [
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'usage_per_customer' => [
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'status' => [
                'sometimes',
                Rule::in(['active', 'inactive']),
            ],

            // Reward configuration.
            'reward_rule' => [
                'required',
                'array:required_spending,required_visits,minimum_qualifying_amount,validity_days',
            ],

            'reward_rule.required_spending' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'gt:0',
                'max:99999999.99',
            ],

            'reward_rule.required_visits' => [
                'nullable',
                'integer',
                'min:1',
                'max:4294967295',
            ],

            'reward_rule.minimum_qualifying_amount' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:99999999.99',
            ],

            'reward_rule.validity_days' => [
                'required',
                'integer',
                'min:1',
                'max:365',
            ],

            // Backend-controlled fields.
            'created_by' => ['missing'],
            'code' => ['missing'],
            'first_time_customer_only' => ['missing'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $couponType = CouponType::find($this->input('coupon_type_id'));

            if (!$couponType) {
                return;
            }

            // Validate percentage discount.
            if (
                $this->input('discount_type') === 'percentage'
                && $this->input('discount_value') > 100
            ) {
                $validator->errors()->add('discount_value', 'Percentage discount cannot exceed 100%.');
            }

            // Maximum discount applies to percentage discounts.
            if (
                $this->input('discount_type') === 'fixed'
                && $this->filled('maximum_discount')
            ) {
                $validator->errors()->add(
                    'maximum_discount',
                    'Maximum discount is only allowed for percentage discounts.'
                );
            }

            // Validate coupon scope.
            if (
                $couponType->allowed_scope === 'global'
                && $this->filled('branch_id')
            ) {
                $validator->errors()->add(
                    'branch_id',
                    'This coupon type only supports global campaigns.'
                );
            }

            if (
                $couponType->allowed_scope === 'branch'
                && !$this->filled('branch_id')
            ) {
                $validator->errors()->add(
                    'branch_id',
                    'A branch is required for this coupon type.'
                );
            }

            // Validate reward conditions.
            $this->validateRewardRule(
                $validator,
                $couponType->code
            );

            // Validate campaign usage limits.
            if (
                $this->filled('usage_limit')
                && $this->filled('usage_per_customer')
                && $this->input('usage_per_customer')
                > $this->input('usage_limit')
            ) {
                $validator->errors()->add(
                    'usage_per_customer',
                    'Usage per customer cannot exceed the total usage limit.'
                );
            }
        });
    }

    private function validateRewardRule(
        Validator $validator,
        string $couponType
    ): void {
        $fields = match ($couponType) {
            'spending_reward' => [
                'required_spending',
            ],

            'visit_reward' => [
                'required_visits',
                'minimum_qualifying_amount',
            ],

            'first_visit_reward' => [
                'minimum_qualifying_amount',
            ],

            default => null,
        };

        if ($fields === null) {
            $validator->errors()->add(
                'coupon_type_id',
                'Unsupported coupon type.'
            );

            return;
        }

        $rewardFields = [
            'required_spending',
            'required_visits',
            'minimum_qualifying_amount',
        ];

        foreach ($rewardFields as $field) {
            $key = 'reward_rule.' . $field;

            // Validate required reward conditions.
            if (
                in_array($field, $fields, true)
                && !$this->filled($key)
            ) {
                $validator->errors()->add(
                    $key,
                    "The {$field} field is required."
                );
            }

            // Reject unrelated reward conditions.
            if (
                !in_array($field, $fields, true)
                && $this->filled($key)
            ) {
                $validator->errors()->add(
                    $key,
                    "The {$field} field is not allowed for this coupon type."
                );
            }
        }
    }
}
