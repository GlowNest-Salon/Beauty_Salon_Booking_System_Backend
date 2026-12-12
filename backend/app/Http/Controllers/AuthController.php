<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationOtpMail;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    //
    public function login(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            // 1. Find User with Role
            $user = User::with('role')
                ->where('email', $validated['email'])
                ->first();

            // 2. Check Credentials
            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }
            // Check Email Verification
            if (!$user->email_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please verify your email before logging in.',
                    'email_verified' => false
                ], 403);
            }

            // 3. Check User Status
            if ($user->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'User account is inactive'
                ], 403);
            }

            // 4. Check Role
            if (!$user->role) {
                return response()->json([
                    'success' => false,
                    'message' => 'User has no assigned role'
                ], 403);
            }

            // 5. Get Dashboard Type
            $dashboardType = $user->role->dashboard_type;

            $redirect = null;
            $branches = [];
            $activeBranch = null;

            // 6. Determine Dashboard
            switch ($dashboardType) {

                // Super Admin
                case 'system':

                    $redirect = 'system-dashboard';

                    $branches = Branch::where('status', 'active')
                        ->get();

                    break;

                // Admin
                case 'selection':

                    $branches = $user->branches()
                        ->where('branches.status', 'active')
                        ->get();

                    if ($branches->isEmpty()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'You are not assigned to any branch'
                        ], 403);
                    }

                    $redirect = 'branch-selection';

                    break;

                // Receptionist, Stylist, and other branch users
                case 'branch':

                    $branches = $user->branches()
                        ->where('branches.status', 'active')
                        ->get();

                    if ($branches->isEmpty()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'You are not assigned to any branch'
                        ], 403);
                    }

                    if ($branches->count() === 1) {

                        $activeBranch = $branches->first();

                        $redirect = 'branch-dashboard';

                    } else {

                        $redirect = 'branch-selection';

                    }

                    break;

                default:

                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid dashboard configuration'
                    ], 403);
            }

            // 7. Generate Token
            $token = $user->createToken('auth_token')->plainTextToken;

            // 8. Return Response
            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'redirect' => $redirect,
                'active_branch' => $activeBranch,
                'available_branches' => $branches,
                'user' => $user
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Invalid input',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();
            return response()->json([
                'success' => true,
                'message' => 'Logout successful'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
                'error' => $e->getMessage()
            ], 500);
        }

    }
    public function register(Request $request)
    {
        try {
            // 1. Validate registration data
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'phone' => 'required|string|max:15|unique:users,phone',
                'password' => 'required|string|min:8|confirmed',
                'gender' => 'nullable|in:male,female,other',
                'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'address' => 'nullable|string|max:1000',
            ]);

            // 2. Hash password
            $validatedData['password'] = Hash::make($validatedData['password']);

            // 3. Upload profile image
            if ($request->hasFile('profile_image')) {
                $validatedData['profile_image'] = $request->file('profile_image')
                    ->store('profile_images', 'public');
            }

            // 4. Generate OTP
            $otp = (string) random_int(100000, 999999);

            // 5. Save temporary registration data
            $otpRecord = DB::transaction(function () use ($validatedData, $otp) {

                // Remove previous pending registration
                DB::table('otp_verifications')
                    ->where('email', $validatedData['email'])
                    ->delete();

                return DB::table('otp_verifications')->insertGetId([
                    'name' => $validatedData['name'],
                    'email' => $validatedData['email'],
                    'phone' => $validatedData['phone'],
                    'password' => $validatedData['password'],
                    'gender' => $validatedData['gender'] ?? null,
                    'address' => $validatedData['address'] ?? null,
                    'profile_image' => $validatedData['profile_image'] ?? null,
                    'otp' => Hash::make($otp),
                    'expires_at' => now()->addMinutes(5),
                    'attempts' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            // 6. Send OTP email
            Mail::to($validatedData['email'])->send(
                new RegistrationOtpMail($otp, $validatedData['name'])
            );

            // 7. Return response
            return response()->json([
                'success' => true,
                'message' => 'OTP has been sent to your email. Please verify to complete registration.',
                'email' => $validatedData['email'],
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function selectBranch(Request $request)
    {
        try {

            // 1. Validate Request
            $validated = $request->validate([
                'branch_id' => 'required|integer|exists:branches,id',
                'password' => 'required|string',
            ]);

            // 2. Get Authenticated User
            $user = $request->user();

            // 3. Check User Role
            if (!$user->role) {
                return response()->json([
                    'success' => false,
                    'message' => 'User has no assigned role'
                ], 403);
            }

            // 4. Confirm Password
            if (!Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid password'
                ], 401);
            }

            // 5. Check Branch Access
            if ($user->role->dashboard_type === 'system') {

                // Super Admin can access all active branches
                $branch = Branch::where('id', $validated['branch_id'])
                    ->where('status', 'active')
                    ->first();

            } else {

                // Normal users can access assigned branches only
                $branch = $user->branches()
                    ->where('branches.id', $validated['branch_id'])
                    ->where('branches.status', 'active')
                    ->first();
            }

            // 6. Verify Branch
            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this branch'
                ], 403);
            }

            // 7. Store Active Branch in Current Token
            $token = $user->currentAccessToken();

            if (!$token || !method_exists($token, 'forceFill')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid authentication token'
                ], 401);
            }

            $token->forceFill([
                'abilities' => [
                    'branch:' . $branch->id
                ]
            ])->save();

            // 8. Return Response
            return response()->json([
                'success' => true,
                'message' => 'Branch selected successfully',
                'redirect' => 'branch-dashboard',

                'active_branch' => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                ]

            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {

            throw $e;

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Failed to select branch',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function verifyOtp(Request $request)
    {
        try {
            // 1. Validate Request
            $validated = $request->validate([
                'email' => 'required|email',
                'otp' => 'required|string|digits:6',
            ]);

            // 2. Find Temporary OTP Record
            $otpRecord = DB::table('otp_verifications')
                ->where('email', $validated['email'])
                ->first();

            if (!$otpRecord) {
                return response()->json([
                    'success' => false,
                    'message' => 'Registration request not found. Please register again.'
                ], 404);
            }

            // 3. Check Expiration
            if (now()->greaterThan($otpRecord->expires_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'OTP has expired. Please register again.'
                ], 400);
            }

            // 4. Check Maximum Attempts
            if ($otpRecord->attempts >= 5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maximum OTP attempts exceeded.'
                ], 429);
            }

            // 5. Check OTP
            if (!Hash::check($validated['otp'], $otpRecord->otp)) {

                DB::table('otp_verifications')
                    ->where('id', $otpRecord->id)
                    ->increment('attempts');

                return response()->json([
                    'success' => false,
                    'message' => 'Invalid OTP.'
                ], 400);
            }

            // 6. Create User After OTP Verification
            $user = DB::transaction(function () use ($otpRecord) {

                $role = Role::where('slug', 'customer')->firstOrFail();

                $user = User::create([
                    'name' => $otpRecord->name,
                    'email' => $otpRecord->email,
                    'phone' => $otpRecord->phone,
                    'password' => $otpRecord->password,
                    'gender' => $otpRecord->gender,
                    'address' => $otpRecord->address,
                    'profile_image' => $otpRecord->profile_image,
                    'role_id' => $role->id,
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                // Delete Temporary OTP Record
                DB::table('otp_verifications')
                    ->where('id', $otpRecord->id)
                    ->delete();

                return $user;
            });

            // 7. Return Success Response
            return response()->json([
                'success' => true,
                'message' => 'Registration and email verification successful.',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified' => true,
                ]
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'OTP verification failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}