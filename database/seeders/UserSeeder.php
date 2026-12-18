<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $branch = Branch::where('name', 'Branch 1')->firstOrFail();

        $users = [
            [
                'name' => 'System Owner',
                'email' => 'owner@example.com',
                'role' => 'Owner',
                'branch_id' => null,
            ],
            [
                'name' => 'System Admin',
                'email' => 'admin@example.com',
                'role' => 'Admin',
                'branch_id' => null,
            ],
            [
                'name' => 'Branch Manager',
                'email' => 'manager@example.com',
                'role' => 'Branch Manager',
                'branch_id' => $branch->id,
            ],
            [
                'name' => 'Branch Employee',
                'email' => 'employee@example.com',
                'role' => 'Employee',
                'branch_id' => $branch->id,
            ],
        ];

        foreach ($users as $user) {
            $role = Role::where('name', $user['role'])->firstOrFail();

            $password = Str::password(16);

            $account = User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => $password,
                    'role_id' => $role->id,
                    'branch_id' => $user['branch_id'],
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]
            );

            if ($account->wasRecentlyCreated && app()->environment('local')) {
                $this->command->info($account->email.' — '.$password);
            }
        }
    }
}
