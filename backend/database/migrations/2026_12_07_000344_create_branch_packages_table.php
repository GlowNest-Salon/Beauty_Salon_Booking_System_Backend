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
        Schema::create('branch_packages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('branch_id')
                  ->constrained('branches')
                  ->cascadeOnDelete();

            $table->foreignId('salon_package_id')
                  ->constrained('salon_packages')
                  ->cascadeOnDelete();

            $table->decimal('price', 10, 2);
            $table->boolean('is_available')->default(false);
            $table->timestamps();
            // Prevent duplicate package assign 
            $table->unique(['branch_id', 'salon_package_id']);
            // fast package retreival
            $table->index(['branch_id', 'is_available']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_packages');
    }
};
