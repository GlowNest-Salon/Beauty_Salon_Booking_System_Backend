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
        Schema::table('coupon_usages', function (Blueprint $table) {

            // Reference the personal coupon used by the customer
            $table->foreignId('customer_coupon_id')
                ->nullable()
                ->unique()
                ->constrained('customer_coupons')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('coupon_usages', function (Blueprint $table) {
            // Remove the foreign key constraint
            $table->dropForeign(['customer_coupon_id']);

            // Remove the unique constraint
            $table->dropUnique(['customer_coupon_id']);

            // Remove the added column
            $table->dropColumn('customer_coupon_id');
        });
    }
};