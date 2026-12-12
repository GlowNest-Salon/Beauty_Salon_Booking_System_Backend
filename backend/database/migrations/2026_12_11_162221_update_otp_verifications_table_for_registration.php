<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('otp_verifications', function (Blueprint $table) {

            // Remove old foreign key and user_id
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');

            // Add temporary registration data
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 15);
            $table->string('password');
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->text('address')->nullable();
            $table->string('profile_image')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('otp_verifications', function (Blueprint $table) {

            $table->dropUnique(['email']);

            $table->dropColumn([
                'name',
                'email',
                'phone',
                'password',
                'gender',
                'address',
                'profile_image',
            ]);

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
        });
    }
};