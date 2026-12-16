<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidateCouponRequest extends FormRequest
{
    // Only authenticated customers can validate personal coupons.
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'customer';
    }

    // Normalize the coupon code before validation.
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('coupon_code'))) {
            $this->merge([
                'coupon_code' => strtoupper(
                    trim($this->input('coupon_code'))
                ),
            ]);
        }
    }

    // Define validation rules.
    public function rules(): array
    {
        return [
            'coupon_code' => [
                'required',
                'string',
                'max:50',
            ],

            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')
                    ->where('status', 'active'),
            ],

            'salon_package_id' => [
                'required',
                'integer',
                Rule::exists('salon_packages', 'id')
                    ->where('package_type', 'custom_package')
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->where('created_by', $this->user()->id),
            ],

            // Prevent client-controlled identity and pricing fields.
            'customer_id' => ['missing'],
            'customer_coupon_id' => ['missing'],
            'coupon_id' => ['missing'],
            'package_type' => ['missing'],
            'subtotal' => ['missing'],
            'discount_type' => ['missing'],
            'discount_value' => ['missing'],
            'discount_amount' => ['missing'],
            'total_amount' => ['missing'],
            'deposit_amount' => ['missing'],
            'remaining_amount' => ['missing'],
        ];
    }

    // Define custom validation messages.
    public function messages(): array
    {
        return [
            'coupon_code.required' =>
            'Please enter a coupon code.',

            'coupon_code.string' =>
            'The coupon code must be a valid string.',

            'coupon_code.max' =>
            'The coupon code must not exceed 50 characters.',

            'branch_id.required' =>
            'Please select a branch.',

            'branch_id.exists' =>
            'The selected branch is invalid or unavailable.',

            'salon_package_id.required' =>
            'Please select a custom package.',

            'salon_package_id.exists' =>
            'The selected custom package is invalid or unavailable.',
        ];
    }
}
