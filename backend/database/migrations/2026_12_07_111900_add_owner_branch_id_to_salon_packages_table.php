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
        Schema::table('salon_packages', function (Blueprint $table) {
            $table->foreignId('owner_branch_id')
                ->nullable()
                ->after('created_by')
                ->constrained('branches')
                ->restrictOnDelete();

            // Allow other branches to adopt the package
            $table->boolean('is_shareable')
                ->default(false)
                ->after('is_active');


            $table->index(['owner_branch_id', 'package_type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salon_packages', function (Blueprint $table) {
            // remove the foreign key constraint
            $table->dropForeign(['owner_branch_id']);
            // remove the composite index
            $table->dropIndex(['owner_branch_id', 'package_type', 'is_active']);
            // remove the add column
            $table->dropColumn(['owner_branch_id', 'is_shareable']);
        });
    }
};
