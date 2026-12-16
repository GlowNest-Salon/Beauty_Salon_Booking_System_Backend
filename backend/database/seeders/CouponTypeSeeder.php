<?php

namespace Database\Seeders;

use App\Models\CouponType;
use Illuminate\Database\Seeder;

class CouponTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $couponTypes = [
            [
                'code' => 'spending_reward',
                'name' => 'Spending Reward',
                'description' => 'Earn coupons based on accumulated spending.',
                'allowed_scope' => 'global',
                'is_active' => true,
            ],
            [
                'code' => 'visit_reward',
                'name' => 'Visit Reward',
                'description' => 'Earn coupons after completing qualifying appointments.',
                'allowed_scope' => 'both',
                'is_active' => true,
            ],
            [
                'code' => 'first_visit_reward',
                'name' => 'First Visit Reward',
                'description' => 'Earn a one-time coupon after the first qualifying appointment.',
                'allowed_scope' => 'global',
                'is_active' => true,
            ],
        ];

        // Create or update coupon types without duplicates.
        foreach ($couponTypes as $couponType) {
            CouponType::updateOrCreate(
                ['code' => $couponType['code']],
                $couponType
            );
        }
    }
}