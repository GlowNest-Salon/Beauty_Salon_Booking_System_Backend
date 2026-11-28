<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('code', 50)->nullable()->unique();
            $table->text('description')->nullable();

            $table->enum('promotion_type', [
                'percentage',
                'fixed',
                'buy_x_get_y',
            ]);

            $table->decimal('discount_value', 10, 2)->default(0);

            $table->decimal('minimum_amount', 10, 2)->nullable();
            $table->decimal('maximum_discount', 10, 2)->nullable();

            $table->dateTime('start_date');
            $table->dateTime('end_date');

            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_per_customer')->nullable();

            $table->boolean('applies_to_all_branches')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};