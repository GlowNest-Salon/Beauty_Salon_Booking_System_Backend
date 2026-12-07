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
        Schema::create('salon_packages', function (Blueprint $table) {
            $table->id();
            // create by admin or customer
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('package_type',
                    ['salon_package', 'custom_package']);
            
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['package_type', 'is_active']);
            $table->index(['created_by', 'package_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salon_packages');
    }
};
