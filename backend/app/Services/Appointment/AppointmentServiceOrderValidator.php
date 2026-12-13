<?php

namespace App\Services\Appointment;

use App\Models\SalonPackage;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use LogicException;

class AppointmentServiceOrderValidator
{
    /**
     * Validate the package and return its ordered services.
     */
    public function validate(SalonPackage $package): Collection
    {
        // Validate the supported package types.
        if (!in_array(
            $package->package_type,
            ['salon_package', 'custom_package'],
            true
        )) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'Invalid package type.',
                ],
            ]);
        }

        // Only fixed service sequences are currently supported.
        if ($package->sequence_type !== 'fixed') {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'The selected package sequence type is not supported.',
                ],
            ]);
        }

        // Ensure package services were loaded in advance.
        if (!$package->relationLoaded('packageServices')) {
            throw new LogicException(
                'Package services must be eager loaded.'
            );
        }

        // Retrieve services in their configured sequence.
        $packageServices = $package->packageServices
            ->sortBy('sequence_order')
            ->values();

        // Ensure the package contains services.
        if ($packageServices->isEmpty()) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'The selected package does not contain services.',
                ],
            ]);
        }

        // Retrieve and normalize package service IDs.
        $serviceIds = $packageServices
            ->pluck('service_id')
            ->map(fn ($id) => (int) $id);

        // Reject invalid service IDs.
        if ($serviceIds->contains(fn ($id) => $id <= 0)) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'The selected package contains invalid services.',
                ],
            ]);
        }

        // Prevent duplicate services in the package.
        if ($serviceIds->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'salon_package_id' => [
                    'The selected package contains duplicate services.',
                ],
            ]);
        }

        // Ensure service sequence orders are continuous.
        foreach ($packageServices as $index => $packageService) {
            $expectedOrder = $index + 1;

            if (
                (int) $packageService->sequence_order !== $expectedOrder
            ) {
                throw ValidationException::withMessages([
                    'salon_package_id' => [
                        'The selected package contains an invalid service sequence.',
                    ],
                ]);
            }
        }

        return $packageServices;
    }

    /**
     * Validate stylist assignment preferences for the package.
     *
     * The assignment structure must be validated by the Form Request
     * before calling this method.
     */
    public function validateStylistAssignments(
        Collection $packageServices,
        array $stylistAssignments
    ): void {

        // Retrieve all valid service IDs from the package.
        $packageServiceIds = $packageServices
            ->pluck('service_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Track services that already have assignment preferences.
        $assignedServiceIds = [];

        foreach ($stylistAssignments as $index => $assignment) {

            $serviceId = (int) $assignment['service_id'];

            // Ensure the service belongs to the selected package.
            if (!in_array($serviceId, $packageServiceIds, true)) {
                throw ValidationException::withMessages([
                    "stylist_assignments.{$index}.service_id" => [
                        'The selected service does not belong to this package.',
                    ],
                ]);
            }

            // Prevent duplicate assignment preferences.
            if (isset($assignedServiceIds[$serviceId])) {
                throw ValidationException::withMessages([
                    "stylist_assignments.{$index}.service_id" => [
                        'Duplicate stylist assignment for the selected service.',
                    ],
                ]);
            }

            // Mark the service as already processed.
            $assignedServiceIds[$serviceId] = true;
        }
    }
}