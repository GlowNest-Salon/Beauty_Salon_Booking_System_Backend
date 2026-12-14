<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Remove the old foreign key if it exists.
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'otp_verifications'
            AND COLUMN_NAME = 'user_id'
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($foreignKeys as $foreignKey) {
            DB::statement(
                "ALTER TABLE otp_verifications DROP FOREIGN KEY `{$foreignKey->CONSTRAINT_NAME}`"
            );
        }

        // Remove indexes that depend on user_id.
        $indexes = [
            'otp_verifications_user_id_foreign',
            'otp_verifications_user_id_expires_at_index',
        ];

        foreach ($indexes as $index) {
            $exists = DB::selectOne("
                SELECT COUNT(*) AS total
                FROM information_schema.statistics
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'otp_verifications'
                AND INDEX_NAME = ?
            ", [$index]);

            if ($exists->total > 0) {
                DB::statement(
                    "ALTER TABLE otp_verifications DROP INDEX `{$index}`"
                );
            }
        }

        // Remove old user_id column.
        if (Schema::hasColumn('otp_verifications', 'user_id')) {
            Schema::table('otp_verifications', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }

        // Add temporary registration data only if missing.
        Schema::table('otp_verifications', function (Blueprint $table) {

            if (!Schema::hasColumn('otp_verifications', 'name')) {
                $table->string('name');
            }

            if (!Schema::hasColumn('otp_verifications', 'email')) {
                $table->string('email');
            }

            if (!Schema::hasColumn('otp_verifications', 'phone')) {
                $table->string('phone', 15);
            }

            if (!Schema::hasColumn('otp_verifications', 'password')) {
                $table->string('password');
            }

            if (!Schema::hasColumn('otp_verifications', 'gender')) {
                $table->enum('gender', ['male', 'female', 'other'])->nullable();
            }

            if (!Schema::hasColumn('otp_verifications', 'address')) {
                $table->text('address')->nullable();
            }

            if (!Schema::hasColumn('otp_verifications', 'profile_image')) {
                $table->string('profile_image')->nullable();
            }
        });

        // Add unique email index if it does not exist.
        $emailIndex = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM information_schema.statistics
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'otp_verifications'
            AND COLUMN_NAME = 'email'
            AND NON_UNIQUE = 0
        ");

        if ($emailIndex->total == 0) {
            Schema::table('otp_verifications', function (Blueprint $table) {
                $table->unique('email');
            });
        }
    }

    public function down(): void
    {
        // Do not remove registration data if records exist.
        if (DB::table('otp_verifications')->exists()) {
            throw new RuntimeException(
                'Cannot rollback: OTP registration data exists.'
            );
        }

        // Remove unique email index.
        $emailIndex = DB::selectOne("
            SELECT COUNT(*) AS total
            FROM information_schema.statistics
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'otp_verifications'
            AND INDEX_NAME = 'otp_verifications_email_unique'
        ");

        if ($emailIndex->total > 0) {
            Schema::table('otp_verifications', function (Blueprint $table) {
                $table->dropUnique('otp_verifications_email_unique');
            });
        }

        // Remove temporary registration fields.
        Schema::table('otp_verifications', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'email',
                'phone',
                'password',
                'gender',
                'address',
                'profile_image',
            ]);
        });

        // Restore user_id and its relationship.
        Schema::table('otp_verifications', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
        });
    }
};