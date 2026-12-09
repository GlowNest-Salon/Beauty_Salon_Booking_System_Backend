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
        Schema::table('salon_package_services', function (Blueprint $table) {

            // Define the service execution order within a package.
            $table->unsignedInteger('sequence_order')
                ->nullable()
                ->after('service_id');

            // Prevent duplicate sequence positions within the same package.
            $table->unique(
                ['salon_package_id', 'sequence_order'],
                'package_service_sequence_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salon_package_services', function (Blueprint $table) {

            // Remove the unique constraint.
            $table->dropUnique('package_service_sequence_unique');

            // Remove the sequence order column.
            $table->dropColumn('sequence_order');
        });
    }
};