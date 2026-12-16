<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Prevent migration when invalid records exist.
        $hasInvalidRecords = DB::table('coupons')
            ->whereNull('coupon_type_id')
            ->orWhereNull('created_by')
            ->exists();

        if ($hasInvalidRecords) {
            throw new \RuntimeException(
                'Cannot apply NOT NULL constraints because invalid coupon records exist.'
            );
        }

        // Make required coupon fields non-nullable.
        DB::statement("
            ALTER TABLE coupons
            MODIFY COLUMN coupon_type_id BIGINT UNSIGNED NOT NULL,
            MODIFY COLUMN created_by BIGINT UNSIGNED NOT NULL
        ");
    }

    public function down(): void
    {
        // Restore nullable columns.
        DB::statement("
            ALTER TABLE coupons
            MODIFY COLUMN coupon_type_id BIGINT UNSIGNED NULL,
            MODIFY COLUMN created_by BIGINT UNSIGNED NULL
        ");
    }
};