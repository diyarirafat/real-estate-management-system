<?php

namespace Database\Seeders;

use App\Models\Agreement;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

class AgreementSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'employee@example.com')
            ->firstOrFail();

        $property = Property::where('title', 'Apartment in Empire')
            ->where('branch_id', $user->branch_id)
            ->firstOrFail();

        $customer = Customer::where('phone', '00000000001')
            ->firstOrFail();

        Agreement::firstOrCreate(
            [
                'property_id' => $property->id,
                'customer_id' => $customer->id,
                'agreement_date' => '2026-11-01',
            ],
            [
                'user_id' => $user->id,
                'type' => 'rent',
                'amount' => 800,
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'status' => 'completed',
                'notes' => 'Sample monthly rental agreement.',
            ]
        );
    }
}
