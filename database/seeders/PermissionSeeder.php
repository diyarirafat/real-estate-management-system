<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'users.manage',
            'roles.manage',
            'branches.manage',

            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',

            'customers.manage',

            'agreements.create',
            'agreements.manage',

            'finance.view',
            'finance.manage',

            'dashboard.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
            ]);
        }
    }
}
