<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect user to Google Login.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')
            ->stateless()
            ->redirect();
    }

    /**
     * Handle Google Login Callback.
     */
    public function handleGoogleCallback()
    {
        try {

            // Get Google user information
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->user();

            // Check Google email
            if (
                empty($googleUser->email) ||
                !filter_var($googleUser->email, FILTER_VALIDATE_EMAIL)
            ) {
                return redirect(
                    config('app.frontend_url') . '/login?error=' .
                    urlencode('Unable to retrieve your Google email.')
                );
            }

            // Check whether Google email is verified
            $googleEmailVerified = filter_var(
                $googleUser->user['email_verified'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            if (!$googleEmailVerified) {
                return redirect(
                    config('app.frontend_url') . '/login?error=' .
                    urlencode('Your Google email is not verified.')
                );
            }

            // Find user by Google ID or email
            $user = User::where('google_id', $googleUser->id)
                ->orWhere('email', $googleUser->email)
                ->first();

            // Create new customer if user does not exist
            if (!$user) {

                $customerRole = Role::where('slug', 'customer')
                    ->firstOrFail();

                $user = User::create([
                    'role_id' => $customerRole->id,
                    'name' => $googleUser->name ?? 'Google User',
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'provider' => 'google',
                    'profile_image' => $googleUser->avatar,
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

            } else {

                // Link Google account to existing account
                $user->update([
                    'google_id' => $googleUser->id,
                    'provider' => 'google',
                    'profile_image' => $user->profile_image
                        ?: $googleUser->avatar,
                    'email_verified_at' => $user->email_verified_at
                        ?: now(),
                ]);
            }

            // Check account status
            if ($user->status !== 'active') {
                return redirect(
                    config('app.frontend_url') . '/login?error=' .
                    urlencode('Your account is inactive. Please contact support.')
                );
            }

            // Generate Sanctum token
            $token = $user->createToken('google-auth-token')->plainTextToken;

            // Redirect to React frontend with token
            return redirect(
                rtrim(config('app.frontend_url'), '/') .
                '/auth/google/callback?token=' .
                urlencode($token)
            );

        } catch (\Throwable $e) {

            Log::error('Google Login Failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect(
                config('app.frontend_url') . '/login?error=' .
                urlencode('Google login failed. Please try again.')
            );
        }
    }
}
