<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Prevent accidental loss of existing coupon data.
        if (DB::table('coupons')->exists()) {
            throw new \RuntimeException(
                'Existing coupon data must be migrated first.'
            );
        }

        Schema::table('coupons', function (Blueprint $table) {

            // Remove the legacy coupon code unique index.
            $table->dropUnique(['code']);

            // Remove obsolete coupon fields.
            $table->dropColumn([
                'code',
                'first_time_customer_only',
                'required_spending',
                'required_visits',
                'minimum_qualifying_amount',
                'validity_days',
            ]);
        });
    }

    public function down(): void
    {
        // Prevent unsafe rollback when coupon records exist.
        if (DB::table('coupons')->exists()) {
            throw new \RuntimeException(
                'Cannot restore legacy fields while coupon records exist.'
            );
        }

        Schema::table('coupons', function (Blueprint $table) {

            // Restore legacy coupon fields.
            $table->string('code', 100)->unique();

            $table->boolean('first_time_customer_only')
                ->default(false);

            // Restore legacy reward fields.
            $table->decimal('required_spending', 10, 2)
                ->nullable();

            $table->unsignedInteger('required_visits')
                ->nullable();

            $table->decimal('minimum_qualifying_amount', 10, 2)
                ->nullable();

            $table->unsignedInteger('validity_days')
                ->nullable();
        });
    }
};