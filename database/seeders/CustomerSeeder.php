<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'name' => 'Ahmed Karim',
                'phone' => '00000000001',
                'address' => 'Erbil',
            ],
            [
                'name' => 'Sara Hassan',
                'phone' => '00000000002',
                'address' => 'Duhok',
            ],
            [
                'name' => 'Aram Mohammed',
                'phone' => '00000000003',
                'address' => 'Sulaymaniyah',
            ],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(
                ['phone' => $customer['phone']],
                $customer
            );
        }
    }
}
