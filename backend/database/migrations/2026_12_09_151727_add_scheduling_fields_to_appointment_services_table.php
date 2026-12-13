<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Protect existing appointment and service records.
        if (
            DB::table('appointments')->exists() ||
            DB::table('appointment_services')->exists()
        ) {
            throw new \RuntimeException(
                'Existing appointments require data migration.'
            );
        }

        Schema::table('appointment_services', function (Blueprint $table) {

            // Assign a qualified stylist to each service.
            $table->foreignId('stylist_id')
                ->after('service_id')
                ->constrained('stylists')
                ->restrictOnDelete();

            // Identify how the stylist was selected.
            $table->enum('assignment_type', [
                'manual',
                'auto',
            ])->after('stylist_id');

            // Store the final validated service sequence.
            $table->unsignedInteger('sequence_order')
                ->after('duration');

            // Prevent duplicate sequence positions
            // within the same appointment.
            $table->unique(
                ['appointment_id', 'sequence_order'],
                'appointment_service_sequence_unique'
            );
        });
    }

    public function down(): void
    {
        // Prevent losing existing stylist assignments
        // and service sequence information.
        if (DB::table('appointment_services')->exists()) {
            throw new \RuntimeException(
                'Cannot safely remove existing service assignments.'
            );
        }

        Schema::table('appointment_services', function (Blueprint $table) {

            // Remove the stylist foreign key.
            $table->dropForeign(['stylist_id']);

            // Remove the unique sequence constraint.
            $table->dropUnique(
                'appointment_service_sequence_unique'
            );

            // Remove scheduling and assignment fields.
            $table->dropColumn([
                'stylist_id',
                'assignment_type',
                'sequence_order',
            ]);
        });
    }
};