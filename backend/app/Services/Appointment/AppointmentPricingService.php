<?php

namespace App\Services\Appointment;

use App\Models\BranchPackage;
use App\Models\SalonPackage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class AppointmentPricingService
{
    // Maximum amount supported by DECIMAL(10, 2).
    private const MAX_AMOUNT_CENTS = 9999999999;
    // Appointment deposit percentage.
    private const DEPOSIT_PERCENT = 50;

    /**
     * Calculate appointment pricing, 
     */
    public function calculate(
        SalonPackage $package,
        ?BranchPackage $branchPackage,
        Collection $branchServices,
        int $additionalDiscountCents = 0
    ): array 
    {

        // Initialize pricing amounts in integer cents.
        $subtotal = 0;
        $discountAmount = 0;

        // Ensure the package contains available services.
        if ($branchServices->isEmpty()) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['The selected package does not contain any available services.',],
            ]);
        }

        // Calculate the original total price of all services.
        foreach ($branchServices as $branchService) {
            $subtotal += $this->convertToCent(
                $branchService->getRawOriginal('price')
            );
        }

        // Ensure the subtotal does not exceed the database limit.
        if ($subtotal > self::MAX_AMOUNT_CENTS) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['The appointment amount exceeds the allowed limit.',],
            ]);
        }

        // Ensure the subtotal is greater than zero.
        if ($subtotal <= 0) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['The appointment subtotal must be greater than zero.',],
            ]);
        }

        // Set the subtotal as the default total amount.
        $totalAmount = $subtotal;

        // Calculate salon package pricing.
        if ($package->package_type === 'salon_package') {

            // Prevent additional discounts on salon packages.
            if ($additionalDiscountCents !== 0) {
                throw ValidationException::withMessages([
                    'discount' => ['Additional discounts are not allowed for salon packages.',],
                ]);
            }

            // Salon packages require branch-specific pricing.
            if (!$branchPackage) {
                throw ValidationException::withMessages([
                    'salon_package_id' => ['Branch package pricing was not found.',],
                ]);
            }

            // Convert the salon package price into integer cents.
            $packagePrice = $this->convertToCent(
                $branchPackage->getRawOriginal('price')
            );

            // Ensure the package price is positive and lower than the original service subtotal.
            if ($packagePrice <= 0 || $packagePrice >= $subtotal) {
                throw ValidationException::withMessages([
                    'salon_package_id' => ['The selected package has invalid pricing.',],
                ]);
            }

            // Calculate the salon package savings.
            $discountAmount = $subtotal - $packagePrice;

            // Set the salon package price as the final total.
            $totalAmount = $packagePrice;
        } elseif ($package->package_type === 'custom_package') {

            // Validate the additional discount amount.
            if (
                $additionalDiscountCents < 0 ||
                $additionalDiscountCents >= $subtotal
            ) {
                throw ValidationException::withMessages([
                    'discount' => ['Invalid appointment discount amount.',],
                ]);
            }

            // Apply the validated additional discount.
            // default 0 until implement integretion with discount
            $discountAmount = $additionalDiscountCents;

            // Calculate the final custom package price.
            $totalAmount = $subtotal - $discountAmount;
        } else {

            // Reject unsupported package types.
            throw ValidationException::withMessages([
                'salon_package_id' => ['Invalid package type.',],
            ]);
        }

        // Ensure the final appointment amount is positive.
        if ($totalAmount <= 0) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['Invalid appointment total amount.',],
            ]);
        }

        // Calculate the required deposit.
        // Round up to the nearest cent.
        $depositAmount = intdiv(($totalAmount * self::DEPOSIT_PERCENT) + 99, 100);

        // Calculate the remaining amount after the required deposit.
        $remainingAmount = $totalAmount - $depositAmount;

        // Return all pricing amounts as decimal strings.
        return [
            'subtotal' => $this->convertToDecimal($subtotal),
            'discount_amount' => $this->convertToDecimal($discountAmount),
            'total_amount' => $this->convertToDecimal($totalAmount),
            'deposit_amount' => $this->convertToDecimal($depositAmount),
            'remaining_amount' => $this->convertToDecimal($remainingAmount),
        ];
    }

    /**
     * Convert a decimal price into integer cents.
     */
    private function convertToCent(mixed $price): int
    {
        // Accept database decimal strings and integer values only.
        if (!is_string($price) && !is_int($price)) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['Invalid service or package price.',],
            ]);
        }

        $value = (string) $price;

        // Validate the supported decimal format.
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $value)) {
            throw ValidationException::withMessages([
                'salon_package_id' => ['Invalid service or package price.',],
            ]);
        }

        // Separate the whole and fractional amounts.
        $parts = explode('.', $value);

        $whole = (int) $parts[0];

        $fraction = (int) str_pad(
            $parts[1] ?? '', 2, '0', STR_PAD_RIGHT
        );

        return ($whole * 100) + $fraction;
    }

    /**
     * Convert integer (cents) to Decimal
     */
    private function convertToDecimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
