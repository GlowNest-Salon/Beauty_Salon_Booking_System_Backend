<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Protect existing appointment records.
        if (DB::table('appointments')->exists()) {
            throw new \RuntimeException(
                'Existing appointments require data migration.'
            );
        }

        Schema::table('appointments', function (Blueprint $table) {

            // Remove the appointment-level stylist foreign key.
            $table->dropForeign(['stylist_id']);

            // Remove the old stylist scheduling index.
            $table->dropIndex([
                'stylist_id',
                'appointment_date',
            ]);

            // Stylist assignments now belong to appointment services.
            $table->dropColumn('stylist_id');
        });
    }

    public function down(): void
    {
        // Multiple stylists cannot safely be converted
        // into a single appointment-level stylist.
        if (DB::table('appointments')->exists()) {
            throw new \RuntimeException(
                'Cannot safely restore a single stylist assignment.'
            );
        }

        Schema::table('appointments', function (Blueprint $table) {

            // Restore the appointment-level stylist.
            $table->foreignId('stylist_id')
                ->after('customer_id')
                ->constrained('stylists')
                ->restrictOnDelete();

            // Restore the original scheduling index.
            $table->index([
                'stylist_id',
                'appointment_date',
            ]);
        });
    }
};