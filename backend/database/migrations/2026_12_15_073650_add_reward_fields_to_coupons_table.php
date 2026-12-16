<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {

            // Coupon type relationship.
            $table->foreignId('coupon_type_id')
                ->nullable()
                ->constrained('coupon_types')
                ->restrictOnDelete();

            // Coupon scope:
            // NULL = Global coupon.
            // Branch ID = Branch-specific coupon.
            $table->foreignId('branch_id')
                ->nullable()
                ->constrained('branches')
                ->restrictOnDelete();

            // Identify the user who created the coupon.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Spending Reward:
            // Total accumulated spending required to earn a coupon.
            $table->decimal('required_spending', 10, 2)
                ->nullable();

            // Visit Reward:
            // Number of qualifying completed appointments
            // required to earn a coupon.
            $table->unsignedInteger('required_visits')
                ->nullable();

            // Visit Reward and First Visit Reward:
            // Minimum paid amount required for an appointment
            // to qualify for a reward.
            $table->decimal('minimum_qualifying_amount', 10, 2)
                ->nullable();

            // Number of days the coupon remains valid
            // after being issued to a customer.
            $table->unsignedInteger('validity_days')
                ->nullable();

            // Optimize filtering by coupon type and status.
            $table->index(['coupon_type_id', 'status']);

            // Optimize filtering by branch and status.
            $table->index(['branch_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {

            // Remove foreign key constraints.
            $table->dropForeign(['coupon_type_id']);
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['created_by']);

            // Remove composite indexes.
            $table->dropIndex(['coupon_type_id', 'status']);
            $table->dropIndex(['branch_id', 'status']);

            // Remove added columns.
            $table->dropColumn([
                'coupon_type_id',
                'branch_id',
                'created_by',
                'required_spending',
                'required_visits',
                'minimum_qualifying_amount',
                'validity_days',
            ]);
        });
    }
};