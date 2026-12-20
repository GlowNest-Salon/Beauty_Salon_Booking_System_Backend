<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Appointment\AppointmentAvailabilityService;

class AppointmentAvailabilityRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Validate the selected branch.
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')
                    ->where('status', 'active'),
            ],

            // Validate the selected package.
            'salon_package_id' => [
                'required',
                'integer',
                Rule::exists('salon_packages', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            // Validate the selected appointment date.
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:' . now()->addDays(
                    AppointmentAvailabilityService::MAX_ADVANCE_BOOKING_DAYS
                )->toDateString(),
            ],

            // Required when searching for available stylists.
            'start_time' => ['required_with:service_id', 'date_format:H:i',],

            // Identify the service for stylist selection.
            'service_id' => [
                'required_with:start_time',
                'integer',
                Rule::exists('services', 'id')
                    ->where('status', 'active'),
            ],

            // Validate stylist preferences for individual services.
            'stylist_assignments' => ['sometimes', 'array',],

            // Allow only supported assignment fields.
            'stylist_assignments.*' => ['required', 'array:service_id,stylist_id',],

            // Validate each selected service.
            'stylist_assignments.*.service_id' => ['required', 'integer', 'distinct',
                Rule::exists('services', 'id')
                    ->where('status', 'active'),
            ],

            // A null stylist ID means automatic assignment.
            'stylist_assignments.*.stylist_id' => ['present', 'nullable', 'integer',
                Rule::exists('stylists', 'id')
                    ->where('status', 'active'),
            ],

            // Prevent the old single stylist assignment.
            'stylist_id' => 'missing',

            // Prevent client-controlled identity fields.
            'customer_id' => 'missing',
            'appointment_code' => 'missing',
            'service_ids' => 'missing',
            'package_name' => 'missing',
            'package_type' => 'missing',

            // Prevent client-controlled scheduling fields.
            'duration' => 'missing',
            'end_time' => 'missing',
            'sequence_order' => 'missing',
            'sequence_type' => 'missing',
            'assignment_type' => 'missing',
            'assignment_mode' => 'missing',

            // Prevent client-controlled pricing.
            'price' => 'missing',
            'subtotal' => 'missing',
            'discount_amount' => 'missing',
            'total_amount' => 'missing',
            'deposit_amount' => 'missing',

            // Prevent client-controlled appointment lifecycle.
            'status' => 'missing',
            'expires_at' => 'missing',
        ];
    }

    /**
     * Get custom validation error messages.
     */
    public function messages(): array
    {
        return [
            // Branch validation messages.
            'branch_id.required' => 'Please select a branch.',

            'branch_id.exists' => 'The selected branch is unavailable.',

            // Package validation messages.
            'salon_package_id.required' => 'Please select a package.',

            'salon_package_id.exists' => 'The selected package is unavailable.',

            // Appointment date validation messages.
            'appointment_date.required' => 'Please select an appointment date.',

            'appointment_date.date_format' => 'The appointment date must use YYYY-MM-DD format.',

            'appointment_date.after_or_equal' => 'The appointment date cannot be in the past.',

            'appointment_date.before_or_equal' => 'Appointments can only be booked up to ' . 
             AppointmentAvailabilityService::MAX_ADVANCE_BOOKING_DAYS . ' days in advance.',

            // Appointment time validation messages.
            'start_time.required_with' => 'Please select an appointment start time.',

            'start_time.date_format' => 'The start time must use HH:MM format.',

            // Service validation messages.
            'service_id.required_with' => 'Please select a service.',

            'service_id.exists' => 'The selected service is unavailable.',

            // Stylist assignment validation messages.
            'stylist_assignments.array' => 'Stylist assignments must be an array.',

            'stylist_assignments.*.array' => 'Each assignment must contain valid service and stylist fields.',
            'stylist_assignments.*.service_id.required' => 'A service is required for each assignment.',
            'stylist_assignments.*.service_id.distinct' => 'A service cannot have multiple stylist assignments.',
            'stylist_assignments.*.service_id.exists' => 'One or more selected services are unavailable.',
            'stylist_assignments.*.stylist_id.present' => 'The stylist field must be provided for each assignment.',
            'stylist_assignments.*.stylist_id.exists' => 'One or more selected stylists are unavailable.',
            'stylist_id.missing' => 'Please select stylists through stylist_assignments.',
        ];
    }
}
