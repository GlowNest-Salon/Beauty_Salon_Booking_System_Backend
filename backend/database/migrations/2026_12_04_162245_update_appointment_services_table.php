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
        Schema::table('appointment_services', function (Blueprint $table) {

            // Prevent duplicate services in the same appointment
            $table->unique(['appointment_id', 'service_id']);
        });

        Schema::table('appointment_services', function (Blueprint $table) {

            // Remove the old normal index
            $table->dropIndex(['appointment_id', 'service_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {

            // Restore the original index
            $table->index(['appointment_id', 'service_id']);
        });

        Schema::table('appointment_services', function (Blueprint $table) {

            // Remove the unique constraint
            $table->dropUnique(['appointment_id', 'service_id']);
        });
    }
};