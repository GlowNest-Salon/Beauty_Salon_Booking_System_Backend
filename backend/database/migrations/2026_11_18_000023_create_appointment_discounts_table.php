<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointment_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->enum('discount_type', ['membership', 'coupon', 'manual']);
            // Polymorphic reference: membership tier ID or coupon ID; validated in application code.
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('discount_name');
            $table->decimal('discount_amount', 10, 2);
            $table->timestamps();

            $table->index(['discount_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_discounts');
    }
};
