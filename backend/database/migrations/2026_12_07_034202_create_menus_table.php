<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();

            // Parent Menu / Submenu
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('menus')
                ->cascadeOnDelete();

            // Menu Information
            $table->string('name', 100);
            $table->string('slug', 100)->unique();

            // Frontend Route
            $table->string('path', 255)->nullable();

            // Lucide React Icon Name
            $table->string('icon', 100)->nullable();

            // Menu Sorting
            $table->unsignedInteger('sort_order')->default(0);

            // Menu Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index('parent_id');
            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};