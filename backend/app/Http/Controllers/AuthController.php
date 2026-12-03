<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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

            $user = User::with('role')->where('email', $validated['email'])->first();

            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }
            if (!$user->status == 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'User account is inactive'
                ], 403);
            }
            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid input',
                'error' => $e->getMessage()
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

            // Validate registration data
            $validatedData = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email',
                'phone' => 'required|string|max:15|unique:users,phone',
                'password' => 'required|string|min:8|confirmed',
                'gender' => 'nullable|in:male,female,other',
                'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
                'address' => 'nullable|string|max:1000',
            ]);

            // Get default customer role
            $role = Role::where('slug', 'customer')->firstOrFail();

            // Assign default role
            $validatedData['role_id'] = $role->id;

            // Set default status
            $validatedData['status'] = 'active';

            // Hash password
            $validatedData['password'] = Hash::make($validatedData['password']);

            // Upload profile image
            if ($request->hasFile('profile_image')) {

                $imagePath = $request->file('profile_image')
                    ->store('profile_images', 'public');

                $validatedData['profile_image'] = $imagePath;
            }

            // Create user
            $user = User::create($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully',
                'data' => $user->load('role')
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {

            throw $e;

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Failed to register user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
  

}
