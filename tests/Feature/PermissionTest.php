<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed([
        RoleSeeder::class,
        PermissionSeeder::class,
        RolePermissionSeeder::class,
    ]);
});

test('admin page access depends on user role', function (
    string $role,
    int $status
) {
    /** @var TestCase $this */
    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->id,
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('admin.check'))
        ->assertStatus($status);
})->with([
    ['Owner', 200],
    ['Admin', 200],
    ['Branch Manager', 403],
    ['Employee', 403],
]);

test('inactive users cannot access the dashboard', function () {
    /** @var TestCase $this */
    $user = User::factory()->create([
        'role_id' => Role::where('name', 'Admin')->firstOrFail()->id,
        'is_active' => false,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('guests cannot access the admin page', function () {
    /** @var TestCase $this */
    $this->get(route('admin.check'))
        ->assertRedirect(route('login'));
});
