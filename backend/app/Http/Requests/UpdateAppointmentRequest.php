<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAppointmentRequest extends FormRequest
{
    /**
     * Determine whether the user can update appointments.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('update-appointment') ?? false;
    }

    /**
     * Get the appointment update validation rules.
     */
    public function rules(): array
    {
        return [
            // Validate the new appointment start time.
            'start_time' => ['sometimes', 'required', 'date_format:H:i',],

            // Validate updated stylist preferences.
            'stylist_assignments' => ['sometimes', 'array', 'min:1',],

            // Allow only supported assignment fields.
            'stylist_assignments.*' => ['required', 'array:service_id,stylist_id',],

            // Validate each service assignment.
            'stylist_assignments.*.service_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'distinct',
                Rule::exists('services', 'id'),
            ],

            // Null means automatic stylist assignment.
            'stylist_assignments.*.stylist_id' => [
                'bail',
                'present',
                'nullable',
                'integer',
                'min:1',
                Rule::exists('stylists', 'id')
                    ->where('status', 'active'),
            ],

            // Validate optional appointment notes.
            'notes' => ['sometimes', 'nullable', 'string', 'max:255',],
        ];
    }

    /**
     * Reject empty requests and unsupported update fields.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            $allowedFields = ['start_time', 'stylist_assignments', 'notes',];

            $inputFields = array_keys($this->all());

            // Ensure at least one update field is provided.
            if (empty($inputFields)) {
                $validator->errors()->add(
                    'fields',
                    'At least one update field is required.'
                );
            }

            // Prevent updates to protected fields.
            foreach (
                array_diff($inputFields, $allowedFields) as $field
            ) {
                $validator->errors()->add(
                    $field,
                    "The {$field} field cannot be updated."
                );
            }
        });
    }

    /**
     * Get custom validation error messages.
     */
    public function messages(): array
    {
        return [
            // Appointment time validation messages.
            'start_time.required' => 'Please select an appointment time.',

            'start_time.date_format' => 'The start time must use HH:MM format.',

            // Stylist assignment validation messages.
            'stylist_assignments.array' => 'Stylist assignments must be an array.',

            'stylist_assignments.min' => 'Please provide at least one stylist assignment to update.',
            'stylist_assignments.*.array' => 'Each assignment must contain valid service and stylist fields.',
            'stylist_assignments.*.service_id.required' => 'A service is required for each assignment.',
            'stylist_assignments.*.service_id.distinct' => 'A service cannot have multiple stylist assignments.',

            'stylist_assignments.*.service_id.exists' => 'The selected service does not exist.',

            'stylist_assignments.*.stylist_id.present' => 'The stylist field must be provided for each assignment.',

            'stylist_assignments.*.stylist_id.exists' => 'The selected stylist is unavailable.',

            // Appointment notes validation messages.
            'notes.max' => 'Notes must not exceed 255 characters.',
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
