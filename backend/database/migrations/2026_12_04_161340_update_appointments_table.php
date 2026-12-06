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
        Schema::table('appointments', function (Blueprint $table) {
            // Type: 'salon_package' or 'custom_package'
            $table->string('booking_type', 30)
                  ->nullable()->after('stylist_id');
            // Required deposit booking (50% of total amount) 
            $table->decimal('deposit_amount', 10, 2)
                    ->nullable()->after('total_amount');
            // Temporary reservation deadline
            $table->timestamp('expires_at')
                 ->nullable()->after('status');
            
            // Archive and restore appointments for admin
            $table->softDeletes();
            
            // Improve reservation expiration queries
            $table->index(['status', 'expires_at']);
        });

        // Update appointment status ENUM 
         DB::statement("
            ALTER TABLE appointments
            MODIFY COLUMN status ENUM(
                'pending',
                'confirmed',
                'in_progress',
                'completed',
                'cancelled',
                'no_show',
                'pending_payment',
                'expired'
            ) NOT NULL DEFAULT 'pending'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Prevent rollback when new data is in use
        if(DB::table('appointments')
            ->where(function ($query){
                $query->whereIn('status', [
                    'pending_payment',
                    'expired'
                ])
                ->orWhereNotNull('booking_type')
                ->orWhereNotNull('deposit_amount')
                ->orWhereNotNull('expires_at');
        })->exists()){
            throw new \RuntimeException(
                'Cannot rollback: new appointment data exists'
            );
        }

         // Restore original status ENUM
        DB::statement("
            ALTER TABLE appointments
            MODIFY COLUMN status ENUM(
                'pending',
                'confirmed',
                'in_progress',
                'completed',
                'cancelled',
                'no_show'
            ) NOT NULL DEFAULT 'pending'
        ");
        
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'booking_type',
                'deposit_amount',
                'expires_at'
            ]);
        });
    }
};
