<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Support\Str;
use App\Models\User;
use Laravel\Socialite\Socialite;
use phpseclib4\Crypt\Hash;

class GoogleAuthController extends Controller
{
    //
    // Redirect user to Google
    public function redirectToGoogle()
    {
        return Socialite::driver('google')
            ->stateless()
            ->redirect();
    }
    //Handle Google callback
    public function handleGoogleCallback()
    {
        try {
            // Get user info from Google
            $googleUser = Socialite::driver('google')->stateless()->user();

            //find user by google_id
            $user = User::where('google_id', $googleUser->id)->first();
            if ($user) {
                //check whether user already exists
                $user = User::where('email', $googleUser->email)->first();
                if ($user) {
                    //update google_id and provider
                    $user->update([
                        'google_id' => $googleUser->id,
                        'provider' => 'google',
                    ]);
                } else {
                    //find your default customer role
                    $customerRole = Role::where('slug', 'customer')->findOrFail();
                    //create new user
                    $user = User::create([
                        'role_id' => $customerRole->id,
                        'name' => $googleUser->name,
                        'email' => $googleUser->email,
                        'google_id' => $googleUser->id,
                        'provider' => 'google',
                        'profile_image' => $googleUser->avatar,
                        'password' => Hash::make(Str::random(32)),
                        'status' => 'active',
                    ]);
                }
            }
            //check user is active
            if ($user && $user->status !== 'active') {
                return redirect(config('app.frontend_url') . '/login?error=Your account is inactive. Please contact support.');
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Google login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
