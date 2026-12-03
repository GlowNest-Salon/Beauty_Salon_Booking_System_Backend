<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Full system access',
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Manage salon operations',
            ],
            [
                'name' => 'Receptionist',
                'slug' => 'receptionist',
                'description' => 'Manage customers and appointments',
            ],
            [
                'name' => 'Stylist',
                'slug' => 'stylist',
                'description' => 'Manage services and schedules',
            ],
            [
                'name' => 'Customer',
                'slug' => 'customer',
                'description' => 'Book salon services',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }
    }
}