<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            AdminUserSeeder::class,
            BranchSeeder::class,
            CouponTypeSeeder::class,
        ]);
    }
}

//command to run
//1- php artisan key:generate
//2- php artisan migrate
//3- php artisan db:seed
