<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ForgotPasswordController extends Controller
{
    /**
     * STEP 1: Send OTP to registered email
     */
    public function sendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        // Find user by email (all supported roles)
        $user = User::where('email', $email)->first();

        // Do not reveal whether an email is registered
        if (!$user) {
            return response()->json([
                'success' => true,
                'message' => 'If this email is registered, an OTP will be sent.',
            ], 200);
        }

        // Generate random 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Store hashed OTP, replacing previous OTP
        PasswordResetOtp::updateOrCreate(
            ['email' => $email],
            [
                'otp' => Hash::make($otp),
                'expires_at' => now()->addMinutes(5),
                'verified_at' => null,
            ]
        );

        // Send OTP email
        try {
            app(\App\Services\GmailService::class)->send(
                $email,
                new PasswordResetOtpMail($otp)
            );
        } catch (\Throwable $e) {

            \Illuminate\Support\Facades\Log::error('OTP Email Error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to send OTP. Please try again later.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP has been sent to your email.',
        ], 200);
    }


    /**
     * STEP 2: Verify OTP
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        $otpRecord = PasswordResetOtp::where('email', $email)
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP.',
            ], 400);
        }

        // Check expiration
        if (now()->greaterThanOrEqualTo($otpRecord->expires_at)) {
            $otpRecord->delete();

            return response()->json([
                'success' => false,
                'message' => 'OTP has expired. Please request a new OTP.',
            ], 400);
        }

        // Prevent verifying an already verified OTP again
        if ($otpRecord->verified_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'OTP has already been verified.',
            ], 400);
        }

        // Compare plain OTP with hashed OTP
        if (!Hash::check($request->otp, $otpRecord->otp)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect OTP.',
            ], 400);
        }

        // Mark OTP as verified
        $otpRecord->update([
            'verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully.',
        ], 200);
    }


    /**
     * STEP 3: Reset password
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim($request->email));

        $result = DB::transaction(function () use ($email, $request) {

            // Lock OTP record during password reset
            $otpRecord = PasswordResetOtp::where('email', $email)
                ->lockForUpdate()
                ->first();

            if (!$otpRecord) {
                return 'invalid';
            }

            // OTP must have been verified
            if ($otpRecord->verified_at === null) {
                return 'unverified';
            }

            // Verification must still be within 5 minutes
            if (now()->greaterThanOrEqualTo($otpRecord->expires_at)) {
                $otpRecord->delete();
                return 'expired';
            }

            $user = User::where('email', $email)
                ->lockForUpdate()
                ->first();

            if (!$user) {
                $otpRecord->delete();
                return 'invalid';
            }

            // Update password
            $user->password = Hash::make($request->password);
            $user->save();

            // Delete OTP to prevent reuse
            $otpRecord->delete();

            return 'success';
        });

        if ($result !== 'success') {
            return response()->json([
                'success' => false,
                'message' => match ($result) {
                    'unverified' => 'Please verify your OTP first.',
                    'expired' => 'OTP has expired. Please request a new OTP.',
                    default => 'Invalid password reset request.',
                },
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully.',
        ], 200);
    }
}
