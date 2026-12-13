<?php

namespace App\Services\Appointment;

use App\Services\Appointment\AppointmentAvailabilityService;
use Carbon\Carbon;
use LogicException;

class StylistAssignmentService
{
    /**
     *  Inject the appointment available service
     */
    public function __construct(
        private AppointmentAvailabilityService $availabilityService
    ) {}

    /**
     * Validate service windows and return appointment time boundaries.
     *
     * Services must be sequential, continuous, and non-overlapping.
     */
    private function validateServiceWindow(array $serviceWindows): array
    {
        // Ensure the appointment contains services.
        if (empty($serviceWindows)) {
            throw new LogicException(
                'Service windows must not be empty.'
            );
        }

        // Normalize array indexes.
        $serviceWindows = array_values($serviceWindows);

        $serviceIds = [];
        $previousEnd = null;
        $totalDuration = 0;

        foreach ($serviceWindows as $index => $window) {

            // Validate service window structure.
            if (!is_array($window)) {
                throw new LogicException(
                    'Invalid service window structure.'
                );
            }

            // Ensure all required fields exist.
            foreach (['service_id', 'duration', 'sequence_order', 'start_time','end_time',] as $field
            ) {
                if (!isset($window[$field])) {
                    throw new LogicException(
                        'Missing service window field: ' . $field
                    );
                }
            }

            // Retrieve service window information.
            $serviceId = $window['service_id'];
            $duration = $window['duration'];
            $sequenceOrder = $window['sequence_order'];

            $start = $window['start_time'];
            $end = $window['end_time'];

            // Validate the service ID.
            if (!is_int($serviceId) || $serviceId <= 0) {
                throw new LogicException(
                    'Invalid service ID.'
                );
            }

            // Validate the service duration.
            if (!is_int($duration) || $duration <= 0 || $duration >= 1440) {
                throw new LogicException(
                    'Invalid service duration.'
                );
            }

            // Validate the service sequence.
            if (
                !is_int($sequenceOrder) ||
                $sequenceOrder !== $index + 1
            ) {
                throw new LogicException(
                    'Invalid service sequence order.'
                );
            }

            // Prevent duplicate services.
            if (isset($serviceIds[$serviceId])) {
                throw new LogicException(
                    'Duplicate service windows are not allowed.'
                );
            }

            // Validate the date and time objects.
            if (!($start instanceof Carbon) || !($end instanceof Carbon)) {
                throw new LogicException(
                    'Service start and end times must be Carbon objects.'
                );
            }

            // Validate service duration and time boundaries.
            if (
                $end->lte($start) || !$start->isSameDay($end) || 
                !$start->copy()->addMinutes($duration)->equalTo($end)
            ) {
                throw new LogicException(
                    'Invalid service time window.'
                );
            }

            // Ensure services are continuous and do not overlap.
            if (
                $previousEnd !== null &&
                !$start->equalTo($previousEnd)
            ) {
                throw new LogicException(
                    'Service windows must be continuous.'
                );
            }

            // Track the validated service ID.
            $serviceIds[$serviceId] = true;

            // Accumulate total appointment duration.
            $totalDuration += $duration;

            // Advance to the next service window.
            $previousEnd = $end;
        }

        // Retrieve the complete appointment time range.
        $appointmentStart = $serviceWindows[0]['start_time'];
        $appointmentEnd = $previousEnd;

        // Prevent overnight or excessively long appointments.
        if ($totalDuration >= 1440 || !$appointmentStart->isSameDay($appointmentEnd)) {
            throw new LogicException(
                'Invalid total appointment duration.'
            );
        }

        // Return validated scheduling information.
        return [
            'service_ids' => array_keys($serviceIds),
            'start_time' => $appointmentStart,
            'end_time' => $appointmentEnd,
            'total_duration' => $totalDuration,
        ];
    }

    /**
     * Normalize and validate customer stylist
     * preferences by service ID.
     */
    private function normalizePreferences(array $stylistAssigns): array
    {
        $preferences = [];
        foreach ($stylistAssigns as $assign) {

            // Validate required fields.
            if (!is_array($assign) || !isset($assign['service_id']) || !array_key_exists('stylist_id', $assign)) {
                throw new LogicException(
                    'Invalid stylist preference information.'
                );
            }

            // Retrieve service and stylist IDs.
            $serviceId = $assign['service_id'];
            $stylistId = $assign['stylist_id'];

            // Validate service ID.
            if (!is_int($serviceId) || $serviceId <= 0) {
                throw new LogicException(
                    'Invalid service ID.'
                );
            }

            // Validate manually selected stylist ID.
            if ($stylistId !== null && (!is_int($stylistId) || $stylistId <= 0)) {
                throw new LogicException(
                    'Invalid stylist ID.'
                );
            }
            // Prevent duplicate service preferences.
            if (array_key_exists($serviceId, $preferences)) {
                throw new LogicException(
                    'Duplicate stylist preferences are not allowed.'
                );
            }
            // Store the validated stylist preference.
            $preferences[$serviceId] = $stylistId;
        }

        return $preferences;
    }

    /**
     *  build avialable stylist candidate 
     *  Return null when any service cannot be assigned.
     */
    private function buildCandidates(array $serviceWindows, array $preferences, array $schedule): ?array
    {
        $candidates = [];

        foreach ($serviceWindows as $window) {

            // retrieve the service window
            $serviceId = (int) $window['service_id'];
            // retrieve the customer's stylist preference
            $preferredStylistId = $preferences[$serviceId] ?? null;

            // retrieve stylists qualified for the current service
            $qualifiedStylists = $this->availabilityService->getQualifiedStylists($serviceId, $schedule);

            // store available stylist ids for the current service
            $availableStylistIds = [];
            foreach ($qualifiedStylists as $stylist) {
                $stylistId = (int) $stylist->id;

                if ($preferredStylistId !== null && $stylistId !== $preferredStylistId) {
                    continue;
                }
                $reason = $this->availabilityService
                    ->unavailableReason(
                        $stylistId,
                        $serviceId,
                        $window['start_time'],
                        $window['end_time'],
                        $schedule
                    );

                // keep only avialable stylists
                if ($reason === null) {
                    $availableStylistIds[] = $stylistId;
                }
            }
            // reject the entire schedule when a service has no candidates
            if (empty($availableStylistIds)) {
                return null;
            }
            // store candidate stylist Ids by service id
            $candidates[$serviceId] = $availableStylistIds;
        }
        return $candidates;
    }

    /**
     * Search for an optimal stylist assigned using backtracking
     * mininize totals of dinstinct stylist
     */

    private function searchBestAssigned(
        array $candidates,
        array $serviceIds,
        int $index,
        array $currentAssign,
        array $usedStylists,
        ?array &$bestAssign,
        int &$bestStylistCount
    ): void {
        $currentStylistCount = count($usedStylists);

        // skip branches that connot improve the best assign
        if ($currentStylistCount >= $bestStylistCount) {
            return;
        }

        // save the assign when all services have been assigned
        if ($index === count($serviceIds)) {
            $bestAssign = $currentAssign;
            $bestStylistCount = $currentStylistCount;
            return;
        }

        // Retrieve the current service ID.
        $serviceId = $serviceIds[$index];

        // retrieve available stylist candidates
        $stylistIds = $candidates[$serviceId];

        // prefer stylists already used in the current assigned
        usort($stylistIds, function ($first, $second) use ($usedStylists) {
            $firstUsed = isset($usedStylists[$first]);
            $secondUsed = isset($usedStylists[$second]);

            if ($firstUsed !== $secondUsed) {
                return $firstUsed ? -1 : 1;
            }

            // use stylist id a deterministric tie-breaker
            return $first <=> $second;
        });

        // explore each available stylist candidate
        foreach ($stylistIds as $stylistId) {

            // create a new assign for the current branch
            $nextAssign = $currentAssign;
            $nextAssign[$serviceId] = $stylistId;

            // track the distinct stylists used in this branch
            $nextUsedStylists = $usedStylists;
            $nextUsedStylists[$stylistId] = true;

            // continue searching for the next service
            $this->searchBestAssigned(
                $candidates,
                $serviceIds,
                $index + 1,
                $nextAssign,
                $nextUsedStylists,
                $bestAssign,
                $bestStylistCount
            );
        }
    }

    /**
     * Build the final service assigned result
     * Preserve the original service sequence and customer preferences
     */
    private function buildAssignedResult(
        array $serviceWindows,
        array $preferences,
        array $bestAssign
    ): array {
        $results = [];

        foreach ($serviceWindows as $window) {
            // retrieve the current service id
            $serviceId = (int) $window['service_id'];

            // ensure every service has a stylist assigned
            if (!isset($bestAssign[$serviceId])) {
                throw new LogicException('The service does not have a stylist assigned.');
            }
            // Retrieve the assigned stylist ID
            $stylistId = $bestAssign[$serviceId];

            // Retrieve the customer's stylist preference
            $preferredStylistId = $preferences[$serviceId] ?? null;
            // Ensure manual stylist preferences are preserved

            if ($preferredStylistId !== null && $preferredStylistId !== $stylistId) {
                throw new LogicException(
                    'The assigned stylist does not match the customer preference.'
                );
            }

            // Determine the assignment type
            $assignmentType = $preferredStylistId !== null ? 'manual' : 'auto';

            // Build the final service assignment
            $results[] = [
                'service_id' => $serviceId,
                'stylist_id' => $stylistId,
                'assignment_type' => $assignmentType,
                'duration' => $window['duration'],
                'sequence_order' => $window['sequence_order'],
                'start_time' => $window['start_time'],
                'end_time' => $window['end_time'],
            ];
        }

        return $results;
    }

    /**
     * Prepare validated data for stylist assignment.
     * Return null when the requested schedule is unavailable.
     */
    private function prepareAssignment(array $serviceWindows, array $stylistAssignments, array $schedule): ?array
    {

        // Validate service windows.
        $validated = $this->validateServiceWindow($serviceWindows);

        // Validate overall appointment availability.
        $reason = $this->availabilityService
            ->appointmentUnavailableReason(
                $validated['start_time'],
                $validated['end_time'],
                $schedule
            );

        if ($reason !== null) {
            return null;
        }

        // Normalize customer stylist preferences.
        $preferences = $this->normalizePreferences($stylistAssignments);

        // Create a lookup for valid service IDs.
        $validServiceIds = array_fill_keys($validated['service_ids'], true);

        // Ensure preferences belong to the appointment.
        foreach ($preferences as $serviceId => $stylistId) {

            if (!isset($validServiceIds[$serviceId])) {
                throw new LogicException(
                    'Stylist preference does not belong to the appointment.'
                );
            }
        }

        // Build available stylist candidates.
        $candidates = $this->buildCandidates($serviceWindows, $preferences, $schedule);

        // Reject when any service cannot be assigned.
        if ($candidates === null) {
            return null;
        }

        // Return prepared assignment data.
        return [
            'service_ids' => $validated['service_ids'],
            'preferences' => $preferences,
            'candidates' => $candidates,
        ];
    }

    /**
     * Check whether all services can be assigned
     * without running the optimization algorithm.
     */
    public function canAssign(array $serviceWindows, array $stylistAssignments, array $schedule): bool
    {
        $prepared = $this->prepareAssignment(
            $serviceWindows,
            $stylistAssignments,
            $schedule
        );

        return $prepared !== null;
    }

    /**
     * Find a complete and optimal stylist assignment.
     * Return null when the requested schedule is unavailable.
     */
    public function assign(array $serviceWindows, array $stylistAssignments, array $schedule): ?array
    {

        // Prepare validated assignment data
        $prepared = $this->prepareAssignment($serviceWindows, $stylistAssignments, $schedule);

        // Reject unavailable appointments
        if ($prepared === null) {
            return null;
        }

        // Initialize the optimization result
        $bestAssign = null;
        $bestStylistCount = PHP_INT_MAX;

        // Search for the optimal stylist assignment
        $this->searchBestAssigned(
            $prepared['candidates'],
            $prepared['service_ids'],
            0,
            [],
            [],
            $bestAssign,
            $bestStylistCount
        );
        // Ensure a complete assignment was found
        if ($bestAssign === null) {
            return null;
        }
        // Build and return the final assignment result
        return $this->buildAssignedResult(
            $serviceWindows,
            $prepared['preferences'],
            $bestAssign
        );
    }
}
