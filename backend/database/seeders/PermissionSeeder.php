<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            [
                'name' => 'View Users',
                'slug' => 'users.view',
                'group' => 'User Management',
            ],
            [
                'name' => 'Create Users',
                'slug' => 'users.create',
                'group' => 'User Management',
            ],
            [
                'name' => 'Edit Users',
                'slug' => 'users.edit',
                'group' => 'User Management',
            ],
            [
                'name' => 'Delete Users',
                'slug' => 'users.delete',
                'group' => 'User Management',
            ],
            [
                'name' => 'View Roles',
                'slug' => 'roles.view',
                'group' => 'Role Management',
            ],
            [
                'name' => 'Manage Permissions',
                'slug' => 'permissions.manage',
                'group' => 'Permission Management',
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }
    }
}