
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_otps', function (Blueprint $table) {
            $table->id();

            // One OTP record per email
            $table->string('email')->unique();

            // Store hashed OTP, never plain OTP
            $table->string('otp');

            // OTP expiration time
            $table->timestamp('expires_at');

            // Null until OTP is successfully verified
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_otps');
    }
};
