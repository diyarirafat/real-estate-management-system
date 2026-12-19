<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Tests\TestCase;

test('guests are redirected to the login page', function () {
    /** @var TestCase $this */
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('authorized users can visit the dashboard', function () {
    /** @var TestCase $this */
    $this->seed([
        RoleSeeder::class,
        PermissionSeeder::class,
        RolePermissionSeeder::class,
    ]);

    $user = User::factory()->create([
        'role_id' => Role::where('name', 'Employee')->firstOrFail()->id,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});
