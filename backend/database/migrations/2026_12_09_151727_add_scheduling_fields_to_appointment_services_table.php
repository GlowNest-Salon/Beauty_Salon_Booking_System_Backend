<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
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

        // Add stylist assignment column.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->unsignedBigInteger('stylist_id')
                ->after('service_id');
        });

        // Add stylist foreign key separately.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->foreign('stylist_id')
                ->references('id')
                ->on('stylists')
                ->restrictOnDelete();
        });

        // Add assignment type.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->enum('assignment_type', [
                'manual',
                'auto',
            ])->after('stylist_id');
        });

        // Add service sequence.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->unsignedInteger('sequence_order')
                ->after('duration');
        });

        // Prevent duplicate sequence positions
        // within the same appointment.
        Schema::table('appointment_services', function (Blueprint $table) {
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

        // Remove foreign key.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropForeign(['stylist_id']);
        });

        // Remove unique sequence constraint.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropUnique(
                'appointment_service_sequence_unique'
            );
        });

        // Remove scheduling and assignment fields.
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropColumn([
                'stylist_id',
                'assignment_type',
                'sequence_order',
            ]);
        });
    }
};