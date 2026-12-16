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
        Schema::create('customer_coupons', function (Blueprint $table) {
            $table->id();

            // Identify the customer who owns the coupon
            $table->foreignId('customer_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Reference the original coupon campaign
            $table->foreignId('coupon_id')
                ->constrained('coupons')
                ->restrictOnDelete();

            // Automatically generated personal coupon code
            $table->string('code', 50)->unique();

            // Identify recurring reward cycles.
            $table->unsignedInteger('reward_cycle')->default(1);

            // Prevent duplicate first visit rewards
            $table->string('reward_email', 255)
                ->nullable()
                ->unique();

            $table->string('reward_phone', 30)
                ->nullable()
                ->unique();

            // Coupon lifecycle status
            $table->enum('status', [
                'available',
                'reserved',
                'used',
                'expired',
                'revoked',
            ])->default('available');

            // Coupon issuance and expiration
            $table->dateTime('acquired_at');
            $table->dateTime('expires_at');

            // Appointment currently reserving the coupon
            $table->foreignId('reserved_appointment_id')
                ->nullable()
                ->unique()
                ->constrained('appointments')
                ->restrictOnDelete();

            // Coupon reservation expiration.
            $table->dateTime('reserved_until')->nullable();

            // Successful coupon redemption time
            $table->dateTime('used_at')->nullable();

            $table->timestamps();

            // Prevent duplicate reward issuance
            $table->unique([
                'customer_id',
                'coupon_id',
                'reward_cycle',
            ]);

            // Filter customer coupons by status
            $table->index(['customer_id', 'status']);

            // Filter coupons by campaign and status
            $table->index(['coupon_id', 'status']);

            // Find expired coupons
            $table->index(['status', 'expires_at']);

            // Find expired coupon reservations.
            $table->index(['status', 'reserved_until']);
        });
    }

    /**
     * Reverse the migrations
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_coupons');
    }
};