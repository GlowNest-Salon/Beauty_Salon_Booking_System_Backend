<?php

namespace App\Services\Coupon;

use App\Models\Appointment;
use App\Models\Coupon;
use App\Models\CouponType;
use App\Models\CustomerCoupon;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use RuntimeException;
use Illuminate\Support\Facades\DB;

class CouponRewardService
{
    private const MAX_COUPONS_PER_CAMPAIGN_RUN = 1000;
    // Process rewards after an appointment is completed and fully paid.
    public function processAppointment(int $appointmentId): Collection
    {
        return DB::transaction(function () use ($appointmentId) {

            // Serialize reward processing and campaign configuration changes.
            CouponType::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $appointment = Appointment::query()
                ->withTrashed()
                ->findOrFail($appointmentId);

            // Lock the customer to prevent concurrent reward issuance.
            $customer = User::query()
                ->lockForUpdate()
                ->findOrFail($appointment->customer_id);

            // Lock and reload the appointment.
            $appointment = Appointment::query()
                ->withTrashed()
                ->lockForUpdate()
                ->findOrFail($appointmentId);

            $issuedCoupons = new Collection();

            // Ensure the locked customer still owns this appointment.
            if ((int) $appointment->customer_id !== (int) $customer->id) {
                throw new RuntimeException('Appointment ownership changed during reward processing.');
            }

            // Only customers can receive personal coupon rewards.
            if ($customer->role?->slug !== 'customer') {
                return $issuedCoupons;
            }

            // Check appointment eligibility.
            if (! $this->isAppointmentEligible($appointment)) {
                return $issuedCoupons;
            }

            // Retrieve eligible reward campaigns.
            $campaigns = $this->getEligibleCampaigns($appointment);

            if ($campaigns->isEmpty()) {
                return $issuedCoupons;
            }

            // Retrieve completed and fully paid appointment history.
            $appointments = $this->getEligibleAppointments($customer);

            // Process each eligible campaign independently (no exclusive priority).
            foreach ($campaigns as $coupon) {

                $rewards = match ($coupon->couponType->code) {
                    'spending_reward' => $this->processSpendingReward(
                        $coupon,
                        $customer,
                        $appointments
                    ),

                    'visit_reward' => $this->processVisitReward(
                        $coupon,
                        $customer,
                        $appointments
                    ),

                    'first_visit_reward' => $this->processFirstVisitReward(
                        $coupon,
                        $customer,
                        $appointment,
                        $appointments
                    ),

                    default => new Collection(),
                };

                foreach ($rewards as $reward) {
                    $issuedCoupons->push($reward);
                }
            }

            return $issuedCoupons;
        }, 3);
    }

    // Check whether an appointment qualifies for rewards.
    private function isAppointmentEligible(
        Appointment $appointment
    ): bool {
        if ($appointment->status !== 'completed') {
            return false;
        }

        if ($appointment->trashed()) {
            return false;
        }

        $paidCents = $this->getPaidAmountCents($appointment);

        $totalCents = $this->toCents(
            $appointment->total_amount
        );

        // Exclude appointments without a positive payment.
        return $totalCents > 0 && $paidCents >= $totalCents;
    }

    // Calculate successful payment amount.
    // Assumes refunded payments no longer have the paid status.
    private function getPaidAmountCents(
        Appointment $appointment
    ): int {
        if ($appointment->relationLoaded('payments')) {
            $amount = $appointment->payments
                ->where('payment_status', 'paid')
                ->sum(fn($payment) => $this->toCents($payment->amount));

            return (int) $amount;
        }

        $amount = $appointment->payments()
            ->where('payment_status', 'paid')
            ->sum('amount');

        return $this->toCents($amount);
    }

    // Retrieve active campaigns matching the appointment.
    private function getEligibleCampaigns(
        Appointment $appointment
    ): Collection {
        $now = now();

        // SQL datetime bindings must use the campaign storage timezone.
        // Assumes campaign dates are stored in the existing app timezone.
        $appointmentTime = $this->getAppointmentTime($appointment)
            ->setTimezone(config('app.timezone'));

        return Coupon::query()
            ->with([
                'couponType',
                'rewardRule',
            ])
            ->where('status', 'active')
            ->where('start_date', '<=', $now)
            ->where('end_date', '>', $now)
            ->where('start_date', '<=', $appointmentTime)
            ->where('end_date', '>', $appointmentTime)
            ->whereHas('couponType', function ($query) {
                $query->where('is_active', true)
                    ->whereIn('code', [
                        'spending_reward',
                        'visit_reward',
                        'first_visit_reward',
                    ]);
            })
            ->whereHas('rewardRule')
            ->where(function ($query) use ($appointment) {
                $query->whereNull('branch_id')
                    ->orWhere(function ($query) use ($appointment) {
                        $query->where(
                            'branch_id',
                            $appointment->branch_id
                        )
                            ->whereHas('couponType', function ($query) {
                                $query->where('code', 'visit_reward');
                            });
                    });
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    // Retrieve the customer's eligible appointment history.
    private function getEligibleAppointments(
        User $customer
    ): Collection {
        return Appointment::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->with('payments')
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get()
            ->filter(
                fn(Appointment $appointment) =>
                $this->isAppointmentEligible($appointment)
            )
            ->values();
    }

    // Filter appointment history according to campaign scope and dates.
    private function getCampaignAppointments(
        Coupon $coupon,
        Collection $appointments
    ): Collection {
        return $appointments->filter(function (
            Appointment $appointment
        ) use ($coupon) {

            // Branch campaigns only count visits in their own branch.
            if (
                $coupon->branch_id !== null &&
                (int) $coupon->branch_id !== (int) $appointment->branch_id
            ) {
                return false;
            }

            $appointmentTime = $this->getAppointmentTime(
                $appointment
            );

            // Only count appointments within the campaign period.
            return $appointmentTime->greaterThanOrEqualTo(
                $coupon->start_date
            ) && $appointmentTime->lessThan(
                $coupon->end_date
            );
        })->values();
    }

    // Process spending-based rewards.
    private function processSpendingReward(
        Coupon $coupon,
        User $customer,
        Collection $appointments
    ): Collection {
        $requiredCents = $this->toCents(
            $coupon->rewardRule->required_spending ?? 0
        );

        if ($requiredCents <= 0) {
            return new Collection();
        }

        $eligibleAppointments = $this->getCampaignAppointments(
            $coupon,
            $appointments
        );

        // Calculate actual qualifying spending.
        $totalSpendingCents = (int) $eligibleAppointments
            ->sum(function (Appointment $appointment) {
                return $this->getQualifyingAmountCents(
                    $appointment
                );
            });

        // Calculate the total number of earned reward cycles.
        $earnedCycles = intdiv(
            $totalSpendingCents,
            $requiredCents
        );

        return $this->issueRecurringRewards(
            $coupon,
            $customer,
            $earnedCycles
        );
    }

    // Process visit-based rewards.
    private function processVisitReward(
        Coupon $coupon,
        User $customer,
        Collection $appointments
    ): Collection {
        $requiredVisits = (int) (
            $coupon->rewardRule->required_visits ?? 0
        );

        if ($requiredVisits <= 0) {
            return new Collection();
        }

        $minimumCents = $this->toCents(
            $coupon->rewardRule->minimum_qualifying_amount ?? 0
        );

        $eligibleAppointments = $this->getCampaignAppointments(
            $coupon,
            $appointments
        );

        // Count visits that satisfy the minimum qualifying amount.
        $totalVisits = $eligibleAppointments
            ->filter(function (
                Appointment $appointment
            ) use ($minimumCents) {
                return $this->getQualifyingAmountCents(
                    $appointment
                ) >= $minimumCents;
            })
            ->count();

        // Calculate earned reward cycles.
        $earnedCycles = intdiv(
            $totalVisits,
            $requiredVisits
        );

        return $this->issueRecurringRewards(
            $coupon,
            $customer,
            $earnedCycles
        );
    }

    // Process the first-visit reward.
    private function processFirstVisitReward(
        Coupon $coupon,
        User $customer,
        Appointment $appointment,
        Collection $appointments
    ): Collection {
        $issuedCoupons = new Collection();

        // Require a verified customer email.
        if ($customer->email_verified_at === null) {
            return $issuedCoupons;
        }

        // Retrieve the customer's first eligible appointment.
        $firstAppointment = $appointments->first();

        if (
            $firstAppointment === null ||
            $firstAppointment->id !== $appointment->id
        ) {
            return $issuedCoupons;
        }

        // Check the minimum qualifying amount.
        $minimumCents = $this->toCents(
            $coupon->rewardRule->minimum_qualifying_amount ?? 0
        );

        if (
            $this->getQualifyingAmountCents($appointment)
            < $minimumCents
        ) {
            return $issuedCoupons;
        }

        // Normalize identity information from the customer account.
        $email = $this->normalizeEmail($customer->email);

        $phone = $this->normalizePhone($customer->phone);

        if ($email === null || $phone === null) {
            return $issuedCoupons;
        }

        // Prevent first-visit rewards across multiple campaigns.
        $alreadyReceived = CustomerCoupon::query()
            ->whereHas('coupon.couponType', function ($query) {
                $query->where('code', 'first_visit_reward');
            })
            ->where(function ($query) use (
                $customer,
                $email,
                $phone
            ) {
                $query->where('customer_id', $customer->id)
                    ->orWhere('reward_email', $email)
                    ->orWhere('reward_phone', $phone);
            })
            ->exists();

        if ($alreadyReceived) {
            return $issuedCoupons;
        }

        // Issue the first-visit coupon.
        $issuedCoupons->push(
            $this->issueCustomerCoupon(
                $coupon,
                $customer,
                1,
                $email,
                $phone
            )
        );

        return $issuedCoupons;
    }

    // Issue recurring spending or visit rewards.
    private function issueRecurringRewards(
        Coupon $coupon,
        User $customer,
        int $earnedCycles
    ): Collection {
        $issuedCoupons = new Collection();

        // Include all previously issued coupons, regardless of status.
        $issuedCycles = (int) CustomerCoupon::query()
            ->where('customer_id', $customer->id)
            ->where('coupon_id', $coupon->id)
            ->max('reward_cycle');

        // No additional reward has been earned.
        if ($earnedCycles <= $issuedCycles) {
            return $issuedCoupons;
        }

        // Fail explicitly rather than silently discard earned rewards.
        if ($earnedCycles - $issuedCycles > self::MAX_COUPONS_PER_CAMPAIGN_RUN) {
            throw new RuntimeException(
                'Reward issuance exceeds the synchronous processing limit.'
            );
        }

        // Issue each newly earned reward cycle.
        for (
            $cycle = $issuedCycles + 1;
            $cycle <= $earnedCycles;
            $cycle++
        ) {
            $issuedCoupons->push(
                $this->issueCustomerCoupon(
                    $coupon,
                    $customer,
                    $cycle
                )
            );
        }

        return $issuedCoupons;
    }

    // Generate and store a personal customer coupon.
    private function issueCustomerCoupon(
        Coupon $coupon,
        User $customer,
        int $rewardCycle,
        ?string $rewardEmail = null,
        ?string $rewardPhone = null
    ): CustomerCoupon {
        $acquiredAt = now();

        $expiresAt = $acquiredAt->copy()->addDays(
            (int) $coupon->rewardRule->validity_days
        );

        $attributes = [
            'customer_id' => $customer->id,
            'coupon_id' => $coupon->id,
            'reward_cycle' => $rewardCycle,
            'reward_email' => $rewardEmail,
            'reward_phone' => $rewardPhone,
            'status' => 'available',
            'acquired_at' => $acquiredAt,
            'expires_at' => $expiresAt,
        ];

        // Retry only collisions on the generated personal coupon code.
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(
                    fn() => CustomerCoupon::create($attributes)
                );
            } catch (QueryException $exception) {
                $duplicateCode = (int) ($exception->errorInfo[1] ?? 0) === 1062
                    && str_contains(
                        (string) ($exception->errorInfo[2] ?? ''),
                        'customer_coupons_code_unique'
                    );

                if (! $duplicateCode || $attempt === 3) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to generate a unique coupon code.');
    }

    // Determine the qualifying spending amount.
    private function getQualifyingAmountCents(
        Appointment $appointment
    ): int {
        return max(
            0,
            min(
                $this->getPaidAmountCents($appointment),
                $this->toCents($appointment->total_amount)
            )
        );
    }

    // Convert appointment date and start time into a datetime.
    private function getAppointmentTime(
        Appointment $appointment
    ): Carbon {
        return Carbon::parse(
            $appointment->appointment_date->format('Y-m-d')
                . ' '
                . $appointment->start_time,
            'Asia/Phnom_Penh'
        );
    }

    // Normalize customer email for duplicate reward prevention.
    private function normalizeEmail(?string $email): ?string
    {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $email = strtolower(trim($email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        [$localPart, $domain] = explode('@', $email, 2);

        // Normalize Gmail aliases.
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
            $localPart = explode('+', $localPart, 2)[0];

            $localPart = str_replace('.', '', $localPart);

            $domain = 'gmail.com';
        }

        return $localPart . '@' . $domain;
    }

    // Normalize Cambodian and international phone numbers.
    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        // Remove common formatting characters.
        $phone = preg_replace('/[\s().-]+/', '', trim($phone));

        // Convert international prefix.
        if (str_starts_with($phone, '00')) {
            $phone = '+' . substr($phone, 2);
        }

        // Convert Cambodian local phone numbers.
        if (str_starts_with($phone, '0')) {
            $phone = '+855' . substr($phone, 1);
        } elseif (str_starts_with($phone, '855')) {
            $phone = '+' . $phone;
        }

        // Check the international phone number format.
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            return null;
        }

        return $phone;
    }

    // Convert decimal monetary amounts into integer cents.
    private function toCents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
