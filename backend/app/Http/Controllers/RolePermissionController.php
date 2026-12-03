<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

class RolePermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($roleId)
    {
        try {
            $role = Role::with('permissions')->findOrFail($roleId);

            return response()->json([
                'success' => true,
                'message' => 'Role permissions retrieved successfully',
                'data' => $role
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Role not found'
            ], 404);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve role permissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Store a newly created resource in storage.
     */
    public function assignPermissionRole(Request $request, $roleId)
    {
        // Validate request
        $validatedData = $request->validate([
            'permission_ids' => 'required|array',
            'permission_ids.*' => 'required|integer|distinct|exists:permissions,id',
        ]);

        try {
            // Find role
            $role = Role::findOrFail($roleId);

            // Assign permissions to role
            $role->permissions()->sync($validatedData['permission_ids']);

            return response()->json([
                'success' => true,
                'message' => 'Permissions assigned to role successfully',
                'data' => $role->load('permissions')
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Role not found'
            ], 404);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Failed to assign permissions to role',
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
            $role = Role::with('permissions')->findOrFail($id);
            return response()->json([
                'success' => true,
                'message' => 'Role retrieved successfully',
                'data' => $role
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve role',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
        try {
            $request->validate([
                'permissions' => 'required|array',
                'permissions.*' => 'exists:permissions,id',
            ]);
            try {
                $role = Role::findOrFail($id);
                $role->permissions()->sync($request->permissions);
                return response()->json([
                    'success' => true,
                    'message' => 'Permissions updated for role successfully',
                    'data' => $role->load('permissions')
                ], 200);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update permissions for role',
                    'error' => $e->getMessage()
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update permissions for role',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function removePermissionRole(string $id)
    {
        //
        try {
            $role = Role::findOrFail($id);
            $role->permissions()->detach();
            return response()->json([
                'success' => true,
                'message' => 'Permissions removed from role successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove permissions from role',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
