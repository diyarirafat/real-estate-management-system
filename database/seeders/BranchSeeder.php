<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'name' => 'Branch 1',
                'address' => 'Erbil',
                'phone' => '00000000011',
            ],
            [
                'name' => 'Branch 2',
                'address' => 'Ankawa, Erbil',
                'phone' => '00000000012',
            ],
            [
                'name' => 'Branch 3',
                'address' => 'Dream City, Erbil',
                'phone' => '00000000013',
            ],
            [
                'name' => 'Branch 4',
                'address' => 'Baharka, Erbil',
                'phone' => '00000000014',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(
                ['name' => $branch['name']],
                $branch
            );
        }
    }
}
