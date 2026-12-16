<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('slug', 'super-admin')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'role_id' => $role->id,
                'name' => 'Super Admin',
                'phone' => '0123456789',
                'password' => Hash::make('app/Http/Controllers/AuthController.php'),
                'status' => 'active',
            ],
        );
        $roleCustomer = Role::where('slug', 'customer')->firstOrFail();
        User::updateOrCreate(
            ['email' => 'customer@gmail.com'],
            [
                'role_id' => $roleCustomer->id,
                'name' => 'Customer',
                'phone' => '0123456789',
                'password' => Hash::make('password123'),
                'status' => 'active',
            ],
        );

    }
}