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
        Schema::table('appointment_status_histories', function (Blueprint $table) {

            // Improve appointment status history queries
            $table->index(['appointment_id', 'created_at']);

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointment_status_histories', function (Blueprint $table) {

            $table->dropIndex(['appointment_id', 'created_at']);

        });
    }
};