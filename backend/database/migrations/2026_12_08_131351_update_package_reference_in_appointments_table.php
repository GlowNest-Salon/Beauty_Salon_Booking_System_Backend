<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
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

        // Add salon package reference.
        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedBigInteger('salon_package_id')
                ->nullable()
                ->after('stylist_id');
        });

        // Add foreign key separately.
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreign('salon_package_id')
                ->references('id')
                ->on('salon_packages')
                ->restrictOnDelete();
        });

        // Add package name snapshot.
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('package_name', 150)
                ->nullable()
                ->after('salon_package_id');
        });

        // Remove redundant booking type column.
        Schema::table('appointments', function (Blueprint $table) {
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

        // Restore the original booking type column.
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('booking_type', 30)
                ->nullable()
                ->after('stylist_id');
        });

        DB::table('appointments')->update([
            'booking_type' => 'individual_service',
        ]);

        // Remove foreign key.
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['salon_package_id']);
        });

        // Remove package reference and snapshot.
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['salon_package_id', 'package_name']);
        });
    }
};