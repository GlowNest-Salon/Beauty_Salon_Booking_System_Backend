<?php

namespace App\Http\Requests;

use App\Services\Appointment\AppointmentAvailabilityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine whether the user can make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the appointment booking validation rules.
     */
    public function rules(): array
    {
        return [
            // Branch information.
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('status', 'active')
            ],

            // Package information.
            'salon_package_id' => [
                'required',
                'integer',
                Rule::exists('salon_packages', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            // Stylist preferences.
            'stylist_assignments' => [
                'sometimes',
                'array',
            ],

            'stylist_assignments.*' => [
                'required',
                'array:service_id,stylist_id',
            ],

            'stylist_assignments.*.service_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
                'exists:services,id',
            ],

            'stylist_assignments.*.stylist_id' => [
                'present',
                'nullable',
                'integer',
                'min:1',
                'exists:stylists,id',
            ],

            // Appointment date and time.
            'appointment_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:' . now()->addDays(
                    AppointmentAvailabilityService::MAX_ADVANCE_BOOKING_DAYS
                )->toDateString(),
            ],

            'start_time' => [
                'required',
                'date_format:H:i',
            ],

            // Additional customer notes.
            'notes' => [
                'nullable',
                'string',
                'max:255',
            ],

            // Prevent client-controlled fields.
            'appointment_code' => 'missing',
            'customer_id' => 'missing',
            'stylist_id' => 'missing',
            'booking_type' => 'missing',
            'package_name' => 'missing',
            'service_ids' => 'missing',
            'end_time' => 'missing',
            'subtotal' => 'missing',
            'discount_amount' => 'missing',
            'total_amount' => 'missing',
            'deposit_amount' => 'missing',
            'remaining_amount' => 'missing',
            'status' => 'missing',
            'expires_at' => 'missing',
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'Please select a branch.',

            'branch_id.exists' => 'The selected branch is unavailable.',

            'appointment_date.after_or_equal' => 'The appointment date cannot be in the past.',

            'appointment_date.before_or_equal' => 'Appointments can only be booked up to '
                . AppointmentAvailabilityService::MAX_ADVANCE_BOOKING_DAYS
                . ' days in advance.',
        ];
    }

    /**
     * Return normalized stylist preferences.
     */
    public function stylistAssignments(): array
    {
        $assignments = $this->validated(
            'stylist_assignments',
            []
        );

        return array_values(array_map(
            function (array $assignment): array {
                return [
                    'service_id' => (int) $assignment['service_id'],

                    'stylist_id' => $assignment['stylist_id'] !== null
                        ? (int) $assignment['stylist_id']
                        : null,
                ];
            },
            $assignments
        ));
    }
}
