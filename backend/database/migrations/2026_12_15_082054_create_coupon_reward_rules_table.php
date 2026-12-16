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
        Schema::create('coupon_reward_rules', function (Blueprint $table) {
            $table->id();
            // each coupon has one reward configuration
            $table->foreignId('coupon_id')
                ->unique()
                ->constrained('coupons')
                ->cascadeOnDelete();
            
            // spending reward
            // total accumulated spending required to earn a coupon
            $table->decimal('required_spending', 10, 2)->nullable();

            // visit reward
            // number of qualifying completed appointments
            $table->unsignedInteger('required_visits')->nullable();
            
            // visit reward and first visit reward
            // minimum paid amount required per qualifying appointment
            $table->decimal('minimum_qualifying_amount', 10, 2)->nullable();
            
            // number of days the coupon remains valid after issueance
            $table->unsignedInteger('validity_days');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupon_reward_rules');
    }
};
