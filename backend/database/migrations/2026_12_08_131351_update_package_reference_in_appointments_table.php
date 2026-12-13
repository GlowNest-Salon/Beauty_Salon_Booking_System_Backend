<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Prevent losing existing package booking information.
        $hasLegacyPackageBookings = DB::table('appointments')
            ->whereNotNull('booking_type')
            ->where('booking_type', '!=', 'individual_service')
            ->exists();

        if ($hasLegacyPackageBookings) {
            throw new \RuntimeException(
                'Cannot remove booking_type: existing booking data requires migration.'
            );
        }

        Schema::table('appointments', function (Blueprint $table) {

            // Reference the selected salon or custom package.
            $table->foreignId('salon_package_id')
                ->nullable()
                ->after('stylist_id')
                ->constrained('salon_packages')
                ->restrictOnDelete();

            // Preserve the package name at booking time.
            $table->string('package_name', 150)
                ->nullable()
                ->after('salon_package_id');
        });

        Schema::table('appointments', function (Blueprint $table) {

            // Remove redundant booking type column.
            $table->dropColumn('booking_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Prevent losing historical package booking data.
        $hasPackageBookings = DB::table('appointments')
            ->where(function ($query) {
                $query->whereNotNull('salon_package_id')
                    ->orWhereNotNull('package_name');
            })
            ->exists();

        if ($hasPackageBookings) {
            throw new \RuntimeException(
                'Cannot rollback: package booking data exists.'
            );
        }

        Schema::table('appointments', function (Blueprint $table) {

            // Restore the original booking type column.
            $table->string('booking_type', 30)
                ->nullable()
                ->after('stylist_id');
        });

        DB::table('appointments')->update([
            'booking_type' => 'individual_service',
        ]);

        Schema::table('appointments', function (Blueprint $table) {

            // Remove package reference and snapshot.
            $table->dropConstrainedForeignId('salon_package_id');
            $table->dropColumn('package_name');
        });
    }
};