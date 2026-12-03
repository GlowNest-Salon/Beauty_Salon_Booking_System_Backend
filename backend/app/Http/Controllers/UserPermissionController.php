<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserPermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($roleId)
    {
        //
        try {
            $user = User::with(['role', 'permissions'])->findOrFail($roleId);
            return response()->json([
                'success' => true,
                'message' => 'User permissions retrieved successfully',
                'data' => $user
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve user permissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function assignPermissionUser(Request $request, $userId)
    {
        //
        try {
            $validated = $request->validate([
                'permission_ids' => 'required|array',
                'permission_ids.*.id' => 'exists:permissions,id',
                'permission_ids.*.type' => ['required', Rule::in(['allow', 'deny'])],
            ]);
            try {
                $userId = User::findOrFail($userId);
                DB::transaction(function () use ($userId, $validated) {
                    foreach ($validated['permission_ids'] as $permission) {
                        $userId->permissions()->syncWithoutDetaching([
                            $permission['id'] => ['type' => $permission['type']]
                        ]);
                    }
                });
                return response()->json([
                    'success' => true,
                    'message' => 'Permission assigned to user successfully',
                ], 200);
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Failed to assign permission to user',
                    'error' => $e->getMessage()
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to assign permission to user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        try {
            $user = User::with(['role', 'permissions'])->findOrFail($id);
            return response()->json([
                'success' => true,
                'message' => 'User permissions retrieved successfully',
                'data' => $user
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve user permissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function updatePermissionUser(Request $request, string $id)
    {
        //
        try {
            $validated = $request->validate([
                'permissions' => 'required|array',
                'permissions.*.permission_id' => 'exists:permissions,id',
                'permissions.*.type' => ['required', Rule::in(['allow', 'deny'])],
            ]);
            try {
                $userId = User::findOrFail($id);
                DB::transaction(function () use ($userId, $validated) {
                    foreach ($validated['permissions'] as $permission) {
                        $userId->permissions()->syncWithoutDetaching([
                            $permission['permission_id'] => ['type' => $permission['type']]
                        ]);
                    }
                });
                return response()->json([
                    'success' => true,
                    'message' => 'Permission updated for user successfully',
                ], 200);
            } catch (\Exception $e) {
                return response()->json([
                    'message' => 'Failed to update permission for user',
                    'error' => $e->getMessage()
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update permission for user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function deletePermissionUser(string $id)
    {
        //
        try {
            $user = User::findOrFail($id);
            $user->permissions()->detach();
            return response()->json([
                'success' => true,
                'message' => 'All permissions removed from user successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to remove permissions from user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function profile(Request $request)
    {
        try {
            $user = $request->user()->load([
                'role.permissions',
                'permissions',
            ]);
            return response()->json([
                'success' => true,
                'message' => 'User profile retrieved successfully',
                'data' => $user
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function updateProfile(Request $request)
    {

        try {
            $user = $request->user();

            // Validate profile update data
            $validatedData = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $user->id,
                'phone' => 'sometimes|required|string|max:15|unique:users,phone,' . $user->id,
                'gender' => 'nullable|in:male,female,other',
                'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ]);

            // Upload profile image if provided
            if ($request->hasFile('profile_image')) {
                $imagePath = $request->file('profile_image')
                    ->store('profile_images', 'public');
                $validatedData['profile_image'] = $imagePath;
            }

            // Update user profile
            $user->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => $user->load('role')
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
