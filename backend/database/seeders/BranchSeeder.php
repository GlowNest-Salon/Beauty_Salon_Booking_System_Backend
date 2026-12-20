<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
         $branches = [
            [
                'name' => 'BKK Branch',
                'code' => 'BR001',
                'phone' => '012345601',
                'email' => 'bkk@example.com',
                'address' => 'Street 310, BKK',
                'city' => 'Phnom Penh',
                'description' => 'Main beauty salon branch',
                'status' => 'active',
            ],
            [
                'name' => 'Toul Kork Branch',
                'code' => 'BR002',
                'phone' => '012345602',
                'email' => 'tk@example.com',
                'address' => 'Toul Kork District',
                'city' => 'Phnom Penh',
                'description' => 'Toul Kork salon branch',
                'status' => 'active',
            ],
            [
                'name' => 'Sen Sok Branch',
                'code' => 'BR003',
                'phone' => '012345603',
                'email' => 'sensok@example.com',
                'address' => 'Sen Sok District',
                'city' => 'Phnom Penh',
                'description' => 'Sen Sok salon branch',
                'status' => 'active',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(
                ['code' => $branch['code']],
                $branch
            );
        }
    }
}
