<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Property;
use Illuminate\Database\Seeder;

class PropertySeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::firstOrCreate(
            ['name' => 'Branch 1'],
            ['address' => 'Erbil']
        );

        $properties = [
            [
                'title' => 'Luxury House in Dream City',
                'type' => 'house',
                'purpose' => 'sale',
                'address' => 'Dream City, Erbil',
                'area' => 250,
                'price' => 250000,
                'status' => 'available',
                'description' => 'Modern house with a garden.',
            ],
            [
                'title' => 'Apartment in Empire',
                'type' => 'apartment',
                'purpose' => 'rent',
                'address' => 'Empire, Erbil',
                'area' => 150,
                'price' => 800,
                'status' => 'available',
                'description' => 'Fully furnished apartment.',
            ],
            [
                'title' => 'Land in Baharka',
                'type' => 'land',
                'purpose' => 'sale',
                'address' => 'Baharka, Erbil',
                'area' => 500,
                'price' => 120000,
                'status' => 'available',
                'description' => 'Residential land.',
            ],
        ];

        foreach ($properties as $property) {
            $property['branch_id'] = $branch->id;

            Property::firstOrCreate(
                [
                    'title' => $property['title'],
                    'branch_id' => $branch->id,
                ],
                $property
            );
        }
    }
}
