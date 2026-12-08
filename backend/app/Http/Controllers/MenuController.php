<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    /**
     * Get all menus for Admin management.
     */
    public function index()
    {
        try {
            $menus = Menu::with([
                'children',
                'permissions:id,name,slug'
            ])
                ->whereNull('parent_id')
                ->orderBy('sort_order')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Menus retrieved successfully.',
                'data' => $menus
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve menus.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get menu by ID.
     */
    public function show($id)
    {
        try {
            $menu = Menu::with([
                'parent',
                'children',
                'permissions:id,name,slug'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Menu retrieved successfully.',
                'data' => $menu
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Menu not found.'
            ], 404);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve menu.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create new menu.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                'exists:menus,id'
            ],
            'name' => [
                'required',
                'string',
                'max:100'
            ],
            'slug' => [
                'required',
                'string',
                'max:100',
                'unique:menus,slug'
            ],
            'path' => [
                'nullable',
                'string',
                'max:255'
            ],
            'icon' => [
                'nullable',
                'string',
                'max:100'
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0'
            ],
            'is_active' => [
                'sometimes',
                'boolean'
            ],
            'permission_ids' => [
                'sometimes',
                'array'
            ],
            'permission_ids.*' => [
                'integer',
                'distinct',
                'exists:permissions,id'
            ],
        ]);

        try {
            $menu = DB::transaction(function () use ($validated) {

                $menu = Menu::create([
                    'parent_id' => $validated['parent_id'] ?? null,
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'path' => $validated['path'] ?? null,
                    'icon' => $validated['icon'] ?? null,
                    'sort_order' => $validated['sort_order'] ?? 0,
                    'is_active' => $validated['is_active'] ?? true,
                ]);

                $menu->permissions()->sync(
                    $validated['permission_ids'] ?? []
                );

                return $menu->load('permissions');
            });

            return response()->json([
                'success' => true,
                'message' => 'Menu created successfully.',
                'data' => $menu
            ], 201);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create menu.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update menu.
     */
    public function update(Request $request, $id)
    {
        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu not found.'
            ], 404);
        }

        $validated = $request->validate([
            'parent_id' => [
                'nullable',
                'integer',
                'exists:menus,id',
                Rule::notIn([$menu->id])
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100'
            ],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('menus', 'slug')->ignore($menu->id)
            ],
            'path' => [
                'nullable',
                'string',
                'max:255'
            ],
            'icon' => [
                'nullable',
                'string',
                'max:100'
            ],
            'sort_order' => [
                'sometimes',
                'integer',
                'min:0'
            ],
            'is_active' => [
                'sometimes',
                'boolean'
            ],
            'permission_ids' => [
                'sometimes',
                'array'
            ],
            'permission_ids.*' => [
                'integer',
                'distinct',
                'exists:permissions,id'
            ],
        ]);

        try {
            $menu = DB::transaction(function () use ($menu, $validated) {
                $menu->update(
                    collect($validated)->except('permission_ids')->all()
                );

                if (array_key_exists('permission_ids', $validated)) {
                    $menu->permissions()->sync(
                        $validated['permission_ids']
                    );
                }

                return $menu->load('permissions');
            });

            return response()->json([
                'success' => true,
                'message' => 'Menu updated successfully.',
                'data' => $menu
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update menu.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete menu.
     */
    public function destroy($id)
    {
        try {
            $menu = Menu::findOrFail($id);

            $menu->delete();

            return response()->json([
                'success' => true,
                'message' => 'Menu deleted successfully.'
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Menu not found.'
            ], 404);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete menu.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Assign permissions to menu.
     */
    public function assignPermissions(Request $request, $id)
    {
        $menu = Menu::find($id);

        if (!$menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu not found.'
            ], 404);
        }

        $validated = $request->validate([
            'permission_ids' => [
                'required',
                'array'
            ],
            'permission_ids.*' => [
                'integer',
                'distinct',
                'exists:permissions,id'
            ],
        ]);

        try {
            $menu->permissions()->sync(
                $validated['permission_ids']
            );

            return response()->json([
                'success' => true,
                'message' => 'Menu permissions assigned successfully.',
                'data' => $menu->load('permissions')
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign permissions.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function sidebar(Request $request)
    {
        try {

            // 1. Get authenticated user
            $user = $request->user();

            // 2. Get role permissions
            $rolePermissionIds = DB::table('role_permissions')
                ->where('role_id', $user->role_id)
                ->pluck('permission_id')
                ->toArray();

            // 3. Get user direct permissions
            $userPermissions = DB::table('user_permissions')
                ->where('user_id', $user->id)
                ->get();




            // 4. Calculate effective permissions
            $effectivePermissionIds = collect($rolePermissionIds);

            foreach ($userPermissions as $permission) {

                if ($permission->type === 'allow') {

                    $effectivePermissionIds->push($permission->permission_id);

                } elseif ($permission->type === 'deny') {

                    $effectivePermissionIds = $effectivePermissionIds
                        ->reject(function ($id) use ($permission) {
                            return $id == $permission->permission_id;
                        });
                }
            }

            $effectivePermissionIds = $effectivePermissionIds
                ->unique()
                ->values()
                ->toArray();

            // 5. Get active main menus and submenus
            $menus = Menu::with([
                'children' => function ($query) {
                    $query->where('is_active', true)
                        ->with('permissions:id');
                },
                'permissions:id'
            ])
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
            //If user is super-admin get all menu
            if ($user->isSuperAdmin()) {
                return response()->json([
                    'success' => true,
                    'data' => $menus
                ]);
            }

            // 6. Filter menus based on permissions
            $sidebar = $menus->map(function ($menu) use ($effectivePermissionIds) {

                // Check submenu permissions
                $children = $menu->children->filter(function ($child) use ($effectivePermissionIds) {

                    $permissionIds = $child->permissions
                        ->pluck('id')
                        ->toArray();

                    return count(array_intersect(
                        $permissionIds,
                        $effectivePermissionIds
                    )) > 0;
                })->values();

                // Check parent menu permission (for standalone menus)
                $parentPermissionIds = $menu->permissions
                    ->pluck('id')
                    ->toArray();

                // If parent has children, show only when at least one child is accessible
                if ($menu->children->isNotEmpty()) {

                    if ($children->isEmpty()) {
                        return null;
                    }

                } else {

                    // Standalone menu requires permission
                    if (
                        empty($parentPermissionIds) ||
                        count(array_intersect(
                            $parentPermissionIds,
                            $effectivePermissionIds
                        )) === 0
                    ) {
                        return null;
                    }
                }

                return [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'slug' => $menu->slug,
                    'path' => $menu->path,
                    'icon' => $menu->icon,
                    'children' => $children->map(function ($child) {

                        return [
                            'id' => $child->id,
                            'name' => $child->name,
                            'slug' => $child->slug,
                            'path' => $child->path,
                            'icon' => $child->icon,
                        ];

                    })->values()
                ];

            })->filter()->values();

            // 7. Return response
            return response()->json([
                'success' => true,
                'message' => 'Sidebar retrieved successfully.',
                'data' => $sidebar
            ], 200);


        } catch (\Throwable $e) {

            \Illuminate\Support\Facades\Log::error('Sidebar Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve sidebar.'
            ], 500);
        }
    }
}