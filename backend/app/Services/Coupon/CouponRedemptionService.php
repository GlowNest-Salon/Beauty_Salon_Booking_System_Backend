<?php

namespace App\Services\Coupon;

use App\Models\Appointment;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\CustomerCoupon;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class CouponRedemptionService
{
    private const DEPOSIT_PERCENT = 50;

    private const MAX_AMOUNT_CENTS = 9999999999;

    public function preview(
        int $customerId,
        int $branchId,
        string $packageType,
        string $subtotal,
        string $code
    ): array {
        $customerCoupon = CustomerCoupon::query()
            ->where('customer_id', $customerId)
            ->where('code', strtoupper(trim($code)))
            ->with('coupon')
            ->first();

        if (! $customerCoupon || ! $customerCoupon->coupon) {
            $this->fail('Invalid coupon code.');
        }

        $coupon = $customerCoupon->coupon;

        $subtotalCents = $this->toCents($subtotal);

        $discountCents = $this->validateCoupon(
            $customerCoupon,
            $coupon,
            $customerId,
            $branchId,
            $packageType,
            $subtotalCents
        );

        $totalCents = $subtotalCents - $discountCents;

        $depositCents = $this->calculateDeposit($totalCents);

        $remainingCents = $totalCents - $depositCents;

        return [
            'customer_coupon_id' => $customerCoupon->id,
            'coupon_id' => $coupon->id,
            'code' => $customerCoupon->code,
            'coupon_name' => $coupon->name,
            'discount_type' => $coupon->discount_type,
            'discount_value' => $coupon->discount_value,
            'minimum_amount' => $coupon->minimum_amount,
            'maximum_discount' => $coupon->maximum_discount,
            'subtotal' => $this->fromCents($subtotalCents),
            'discount_amount' => $this->fromCents($discountCents),
            'total_amount' => $this->fromCents($totalCents),
            'deposit_amount' => $this->fromCents($depositCents),
            'remaining_amount' => $this->fromCents($remainingCents),
            'expires_at' => $customerCoupon->expires_at
                ->toIso8601String(),
        ];
    }

    public function reserve(
        Appointment $appointment,
        string $code
    ): CustomerCoupon {
        $this->ensureTransaction();

        $appointment = Appointment::query()
            ->lockForUpdate()
            ->findOrFail($appointment->id);

        if ($appointment->status !== 'pending_payment') {
            $this->fail('The appointment is not awaiting payment.');
        }

        if (
            $appointment->expires_at === null ||
            $appointment->expires_at->lessThanOrEqualTo(now())
        ) {
            $this->fail('The appointment payment deadline has expired.');
        }

        $candidate = CustomerCoupon::query()
            ->where('customer_id', $appointment->customer_id)
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $candidate) {
            $this->fail('Invalid coupon code.');
        }

        // Lock the campaign to protect its usage limits.
        $coupon = Coupon::query()
            ->lockForUpdate()
            ->findOrFail($candidate->coupon_id);

        $customerCoupon = CustomerCoupon::query()
            ->lockForUpdate()
            ->findOrFail($candidate->id);

        $existingDiscount = $appointment->discounts()
            ->lockForUpdate()
            ->first();

        if ($existingDiscount) {
            $this->fail('The appointment already contains a discount.');
        }

        $existingReservation = CustomerCoupon::query()
            ->where('reserved_appointment_id', $appointment->id)
            ->lockForUpdate()
            ->first();

        if ($existingReservation) {
            $this->fail('The appointment already has a reserved coupon.');
        }

        $existingUsage = CouponUsage::query()
            ->where('appointment_id', $appointment->id)
            ->lockForUpdate()
            ->first();

        if ($existingUsage) {
            $this->fail('A coupon has already been redeemed for this appointment.');
        }

        $packageType = $appointment->salonPackage?->package_type;

        $subtotalCents = $this->toCents($appointment->subtotal);

        $discountCents = $this->validateCoupon(
            $customerCoupon,
            $coupon,
            (int) $appointment->customer_id,
            (int) $appointment->branch_id,
            $packageType ?? '',
            $subtotalCents,
            true
        );

        // Recheck the deadline after acquiring database locks.
        if (
            $appointment->expires_at->lessThanOrEqualTo(now())
        ) {
            $this->fail('The appointment payment deadline has expired.');
        }

        // Ensure the coupon remains valid throughout the payment hold.
        if (
            $customerCoupon->expires_at->lessThan($appointment->expires_at)
        ) {
            $this->fail('The coupon expires before the payment deadline.');
        }

        $totalCents = $subtotalCents - $discountCents;

        $depositCents = $this->calculateDeposit($totalCents);

        if (
            $this->toCents($appointment->discount_amount)
            !== $discountCents ||
            $this->toCents($appointment->total_amount)
            !== $totalCents ||
            $this->toCents($appointment->deposit_amount)
            !== $depositCents
        ) {
            $this->fail('The appointment pricing has changed.');
        }

        $customerCoupon->update([
            'status' => 'reserved',
            'reserved_appointment_id' => $appointment->id,
            'reserved_until' => $appointment->expires_at,
            'used_at' => null,
        ]);

        $appointment->discounts()->create([
            'discount_type' => 'coupon',
            'reference_id' => $coupon->id,
            'discount_name' => $coupon->name,
            'discount_amount' => $this->fromCents($discountCents),
        ]);

        return $customerCoupon;
    }

    // Settle existing reservations even if the customer role changes.
    public function confirm(Appointment $appointment): ?CouponUsage {
        $this->ensureTransaction();

        $appointment = Appointment::query()
            ->lockForUpdate()
            ->findOrFail($appointment->id);

        $discount = $appointment->discounts()
            ->where('discount_type', 'coupon')
            ->lockForUpdate()
            ->first();

        if (! $discount) {
            return null;
        }

        $coupon = Coupon::query()
            ->lockForUpdate()
            ->findOrFail($discount->reference_id);

        // Prevent duplicate coupon usage records.
        $existingUsage = CouponUsage::query()
            ->where('appointment_id', $appointment->id)
            ->lockForUpdate()
            ->first();

        if ($existingUsage) {
            return $existingUsage;
        }

        if (
            ! in_array(
                $appointment->status,
                ['pending_payment', 'confirmed'],
                true
            )
        ) {
            $this->fail('The appointment cannot redeem a coupon.');
        }

        $customerCoupon = CustomerCoupon::query()
            ->where('reserved_appointment_id', $appointment->id)
            ->where('coupon_id', $coupon->id)
            ->lockForUpdate()
            ->first();

        if (! $customerCoupon) {
            $this->fail('No reserved coupon was found.');
        }

        if (
            (int) $customerCoupon->customer_id !==
            (int) $appointment->customer_id
        ) {
            $this->fail('Invalid coupon ownership.');
        }

        if ($customerCoupon->status !== 'reserved') {
            $this->fail('The coupon is not reserved.');
        }

        if ($customerCoupon->reserved_until === null) {
            $this->fail('The coupon reservation deadline is missing.');
        }

        if (
            $customerCoupon->expires_at === null ||
            $customerCoupon->expires_at->lessThan($customerCoupon->reserved_until)
        ) {
            $this->fail('Invalid coupon reservation expiration.');
        }

        // Retrieve successful payments made before the deadline.
        $payments = $appointment->payments()
            ->where('payment_status', 'paid')
            ->whereNotNull('paid_at')
            ->where('paid_at', '<', $customerCoupon->reserved_until)
            ->lockForUpdate()
            ->get(['id', 'amount']);

        $paidCents = (int) $payments->sum(
            fn($payment) => $this->toCents($payment->amount)
        );

        $subtotalCents = $this->toCents($appointment->subtotal);

        $discountCents = $this->toCents($appointment->discount_amount);

        $totalCents = $this->toCents($appointment->total_amount);

        $depositCents = $this->toCents($appointment->deposit_amount);

        if (
            $subtotalCents <= 0 ||
            $subtotalCents > self::MAX_AMOUNT_CENTS ||
            $discountCents <= 0 ||
            $totalCents < 2 ||
            $subtotalCents - $discountCents !== $totalCents
        ) {
            $this->fail('Invalid appointment pricing.');
        }

        $expectedDepositCents = $this->calculateDeposit($totalCents);

        if (
            $depositCents <= 0 ||
            $depositCents !== $expectedDepositCents ||
            $totalCents - $depositCents <= 0
        ) {
            $this->fail('Invalid appointment deposit amount.');
        }

        if ($paidCents < $depositCents) {
            $this->fail('The required deposit has not been paid.');
        }

        if (
            $this->toCents($discount->discount_amount)
            !== $discountCents
        ) {
            $this->fail('Invalid appointment discount amount.');
        }

        $personalUsage = CouponUsage::query()
            ->where('customer_coupon_id', $customerCoupon->id)
            ->lockForUpdate()
            ->first();

        if ($personalUsage) {
            $this->fail('This coupon has already been redeemed.');
        }

        $usedAt = now();

        $customerCoupon->update([
            'status' => 'used',
            'reserved_appointment_id' => null,
            'reserved_until' => null,
            'used_at' => $usedAt,
        ]);

        return CouponUsage::create([
            'coupon_id' => $coupon->id,
            'customer_coupon_id' => $customerCoupon->id,
            'customer_id' => $appointment->customer_id,
            'appointment_id' => $appointment->id,
            'discount_amount' => $discount->discount_amount,
            'used_at' => $usedAt,
        ]);
    }

    public function release(Appointment $appointment): void {
        $this->ensureTransaction();

        $appointment = Appointment::query()
            ->lockForUpdate()
            ->findOrFail($appointment->id);

        $discount = $appointment->discounts()
            ->where('discount_type', 'coupon')
            ->lockForUpdate()
            ->first();

        if (! $discount) {
            return;
        }

        $coupon = Coupon::query()
            ->lockForUpdate()
            ->findOrFail($discount->reference_id);

        // Do not restore an already redeemed coupon.
        $existingUsage = CouponUsage::query()
            ->where('appointment_id', $appointment->id)
            ->lockForUpdate()
            ->first();

        if ($existingUsage) {
            return;
        }

        $customerCoupon = CustomerCoupon::query()
            ->where('reserved_appointment_id', $appointment->id)
            ->where('coupon_id', $coupon->id)
            ->lockForUpdate()
            ->first();

        if (! $customerCoupon || $customerCoupon->status !== 'reserved') {
            return;
        }

        if (
            (int) $customerCoupon->customer_id !==
            (int) $appointment->customer_id
        ) {
            $this->fail('Invalid coupon ownership.');
        }

        if (
            ! in_array(
                $appointment->status,
                ['cancelled', 'expired'],
                true
            )
        ) {
            $this->fail('The appointment must be cancelled or expired first.');
        }

        // Check for successful payments requiring reconciliation.
        $paidPayments = $appointment->payments()
            ->where('payment_status', 'paid')
            ->lockForUpdate()
            ->get(['id']);

        if ($paidPayments->isNotEmpty()) {
            $this->fail('The appointment payment must be resolved first.');
        }

        $status = (
            $customerCoupon->expires_at === null ||
            $customerCoupon->expires_at->lessThanOrEqualTo(now())
        ) ? 'expired' : 'available';

        $customerCoupon->update([
            'status' => $status,
            'reserved_appointment_id' => null,
            'reserved_until' => null,
            'used_at' => null,
        ]);
    }

    private function validateCoupon(
        CustomerCoupon $customerCoupon,
        Coupon $coupon,
        int $customerId,
        int $branchId,
        string $packageType,
        int $subtotalCents,
        bool $lockUsage = false
    ): int {
        $this->ensureCustomer($customerId);

        if ($packageType !== 'custom_package') {
            $this->fail('Coupons can only be applied to custom packages.');
        }

        if (
            (int) $customerCoupon->customer_id !==
            $customerId
        ) {
            $this->fail('This coupon does not belong to you.');
        }

        if (
            (int) $customerCoupon->coupon_id !==
            (int) $coupon->id
        ) {
            $this->fail('Invalid coupon campaign.');
        }

        if ($customerCoupon->status !== 'available') {
            $this->fail('This coupon is not available.');
        }

        if (
            $customerCoupon->reserved_appointment_id !== null ||
            $customerCoupon->reserved_until !== null ||
            $customerCoupon->used_at !== null
        ) {
            $this->fail('This coupon has an invalid redemption state.');
        }

        if (
            $customerCoupon->expires_at === null ||
            $customerCoupon->expires_at->lessThanOrEqualTo(now())
        ) {
            $this->fail('This coupon has expired.');
        }

        if (
            $coupon->branch_id !== null &&
            (int) $coupon->branch_id !== $branchId
        ) {
            $this->fail('This coupon is not available at the selected branch.');
        }

        if (
            $subtotalCents <= 0 ||
            $subtotalCents > self::MAX_AMOUNT_CENTS
        ) {
            $this->fail('Invalid appointment subtotal.');
        }

        $minimumCents = $this->toCents($coupon->minimum_amount ?? 0);

        if ($subtotalCents < $minimumCents) {
            $this->fail('The appointment does not meet the minimum coupon amount.');
        }

        $discountCents = $this->calculateDiscount(
            $coupon,
            $subtotalCents
        );

        if ($discountCents <= 0) {
            $this->fail('The coupon discount amount is invalid.');
        }

        $totalCents = $subtotalCents - $discountCents;

        if ($totalCents <= 0) {
            $this->fail('This coupon requires a positive remaining booking amount.');
        }

        $depositCents = $this->calculateDeposit($totalCents);

        // Require both payment stages to have positive amounts.
        if (
            $depositCents <= 0 ||
            $totalCents - $depositCents <= 0
        ) {
            $this->fail('The remaining booking amount is too small for two-stage payment.');
        }

        $this->validateUsageLimits(
            $coupon,
            $customerId,
            $lockUsage
        );

        return $discountCents;
    }

    private function ensureCustomer(int $customerId): void
    {
        $isCustomer = User::query()
            ->whereKey($customerId)
            ->whereHas('role', function ($query) {
                $query->where('slug', 'customer');
            })
            ->exists();

        abort_unless(
            $isCustomer,
            403,
            'Only customers can use personal coupons.'
        );
    }

    private function validateUsageLimits(
        Coupon $coupon,
        int $customerId,
        bool $lockUsage
    ): void {
        if (
            $coupon->usage_limit === null &&
            $coupon->usage_per_customer === null
        ) {
            return;
        }

        $usageQuery = CouponUsage::query()
            ->where('coupon_id', $coupon->id);

        // Include reserved coupons to prevent oversubscription.
        $reservationQuery = CustomerCoupon::query()
            ->where('coupon_id', $coupon->id)
            ->where('status', 'reserved');

        if ($coupon->usage_limit === null) {
            $usageQuery->where('customer_id', $customerId);

            $reservationQuery->where('customer_id', $customerId);
        }

        // Use locking reads during actual coupon reservation.
        if ($lockUsage) {
            $usageQuery->lockForUpdate();

            $reservationQuery->lockForUpdate();
        }

        $usages = $usageQuery->get(['id', 'customer_id']);

        $reservations = $reservationQuery->get(['id', 'customer_id']);

        $totalUsage = $usages->count()
            + $reservations->count();

        if (
            $coupon->usage_limit !== null &&
            $totalUsage >= $coupon->usage_limit
        ) {
            $this->fail('The coupon usage limit has been reached.');
        }

        $customerUsage = $usages
            ->where('customer_id', $customerId)
            ->count()

            + $reservations
            ->where('customer_id', $customerId)
            ->count();

        if (
            $coupon->usage_per_customer !== null &&
            $customerUsage >= $coupon->usage_per_customer
        ) {
            $this->fail('You have reached the usage limit for this coupon campaign.');
        }
    }

    private function calculateDiscount(
        Coupon $coupon,
        int $subtotalCents
    ): int {
        $discountValue = $this->toCents($coupon->discount_value);

        if ($discountValue <= 0) {
            $this->fail('Invalid coupon discount value.');
        }

        if ($coupon->discount_type === 'fixed') {
            $discountCents = $discountValue;

        } elseif ($coupon->discount_type === 'percentage') {
            if ($discountValue > 10000) {
                $this->fail('Invalid coupon percentage.');
            }

            // Calculate percentage discount with rounding.
            $discountCents = intdiv(
                ($subtotalCents * $discountValue) + 5000,
                10000
            );

            if ($coupon->maximum_discount !== null) {
                $maximumCents = $this->toCents($coupon->maximum_discount);

                if ($maximumCents <= 0) {
                    $this->fail('Invalid maximum coupon discount.');
                }

                $discountCents = min(
                    $discountCents,
                    $maximumCents
                );
            }
        } else {
            $this->fail('Invalid coupon discount type.');
        }

        return max(
            0,
            min(
                $discountCents,
                $subtotalCents
            )
        );
    }

    private function calculateDeposit(int $totalCents): int {
        return intdiv(
            ($totalCents * self::DEPOSIT_PERCENT) + 50,
            100
        );
    }

    private function ensureTransaction(): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Coupon redemption requires a database transaction.');
        }
    }

    private function fail(string $message): never {
        throw ValidationException::withMessages([
            'coupon_code' => $message,
        ]);
    }

    private function toCents(string|int|float $amount): int {
        if (! is_numeric($amount)) {
            $this->fail('Invalid monetary amount.');
        }

        $numericAmount = (float) $amount;

        if (
            ! is_finite($numericAmount) ||
            $numericAmount < 0 ||
            $numericAmount > self::MAX_AMOUNT_CENTS / 100
        ) {
            $this->fail('Monetary amount is outside the supported range.');
        }

        return (int) round($numericAmount * 100);
    }

    private function fromCents(int $amount): string {
        return number_format(
            $amount / 100,
            2,
            '.',
            ''
        );
    }
}
