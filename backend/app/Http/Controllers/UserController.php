<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $users = User::with([
                'role',
                'permissions'
            ])->get();

            return response()->json([
                'success' => true,
                'message' => 'Users retrieved successfully',
                'data' => $users
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */


    public function store(Request $request)
    {
        // Get logged-in user
        $admin = $request->user();

        // Check logged-in user's role
        $adminRole = $admin->role->slug;

        // Define allowed roles
        if ($adminRole === 'super-admin') {
            $allowedRoles = Role::pluck('id')->toArray();

        } elseif ($adminRole === 'admin') {
            $allowedRoles = Role::whereIn('slug', [
                'admin',
                'staff',
                'receptionist',
                'customer',
            ])->pluck('id')->toArray();

        } else {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to create users'
            ], 403);
        }

        // Validate request
        $validatedData = $request->validate([
            'role_id' => 'required|exists:roles,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20|unique:users,phone',
            'password' => 'required|string|min:8|confirmed',
            'gender' => 'nullable|in:male,female,other',
            'profile_image' => 'nullable|string',
            'address' => 'nullable|string',
            'status' => 'nullable|in:active,inactive,suspended',
        ]);

        // Check whether the selected role is allowed
        if (!in_array($validatedData['role_id'], $allowedRoles)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to assign this role'
            ], 403);
        }

        try {
            $user = User::create([
                'role_id' => $validatedData['role_id'],
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'phone' => $validatedData['phone'] ?? null,
                'password' => Hash::make($validatedData['password']),
                'gender' => $validatedData['gender'] ?? null,
                'profile_image' => $validatedData['profile_image'] ?? null,
                'address' => $validatedData['address'] ?? null,
                'status' => $validatedData['status'] ?? 'active',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'data' => $user->load('role')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $user = User::with([
                'role',
                'permissions'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'User retrieved successfully',
                'data' => $user
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $user = User::findOrFail($id);

            $validatedData = $request->validate([
                'name' => 'sometimes|required|string|max:255',

                'email' => [
                    'sometimes',
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email')->ignore($user->id),
                ],

                'phone' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:15',
                    Rule::unique('users', 'phone')->ignore($user->id),
                ],

                'password' => 'sometimes|required|string|min:8|confirmed',

                'gender' => 'sometimes|required|in:male,female,other',

                'role_id' => 'sometimes|required|exists:roles,id',

                'profile_image' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',

                'status' => 'sometimes|required|in:active,inactive,suspended',

                'email_verified_at' => 'sometimes|nullable|date',
            ]);

            // Hash password
            if (isset($validatedData['password'])) {
                $validatedData['password'] = Hash::make($validatedData['password']);
            }

            // Upload profile image
            if ($request->hasFile('profile_image')) {

                $imagePath = $request->file('profile_image')
                    ->store('profile_images', 'public');

                // Delete old image
                if ($user->profile_image) {
                    Storage::disk('public')->delete($user->profile_image);
                }

                $validatedData['profile_image'] = $imagePath;
            }

            // Update user
            $user->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $user->fresh()->load('role')
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
        try {
            $user = User::findOrFail($id);

            // Delete profile image
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }

            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
