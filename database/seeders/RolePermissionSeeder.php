<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $employeePermissions = [
            'properties.view',
            'properties.create',
            'properties.edit',
            'customers.manage',
            'agreements.create',
            'dashboard.view',
        ];

        $managerPermissions = [
            ...$employeePermissions,
            'properties.delete',
            'agreements.manage',
            'finance.view',
            'finance.manage',
        ];

        $adminPermissions = [
            ...$managerPermissions,
            'users.manage',
            'roles.manage',
            'branches.manage',
        ];

        $rolePermissions = [
            'Owner' => $adminPermissions,
            'Admin' => $adminPermissions,
            'Branch Manager' => $managerPermissions,
            'Employee' => $employeePermissions,
        ];

        DB::transaction(function () use ($rolePermissions) {
            foreach ($rolePermissions as $roleName => $permissions) {
                $role = Role::where('name', $roleName)->firstOrFail();

                $permissionIds = Permission::whereIn('name', $permissions)
                    ->pluck('id');

                if ($permissionIds->count() !== count($permissions)) {
                    throw new RuntimeException("Missing permissions for {$roleName}");
                }

                $role->permissions()->sync($permissionIds);
            }
        });
    }
}
