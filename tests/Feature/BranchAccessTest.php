<?php

use App\Models\Branch;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BranchSeeder;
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
        BranchSeeder::class,
    ]);

    $branches = Branch::query()
        ->orderBy('id')
        ->limit(2)
        ->get();

    expect($branches)->toHaveCount(2);

    foreach ($branches as $branch) {
        Property::query()->forceCreate([
            'branch_id' => $branch->getKey(),
            'title' => 'Example property '.$branch->getKey(),
            'type' => 'apartment',
            'purpose' => 'rent',
            'address' => 'Example Street',
            'area' => 95,
            'price' => 800,
            'status' => 'available',
        ]);
    }
});

test('property lists respect branch access', function (
    string $role,
    bool $assigned,
    bool $active,
    int $status,
    int $count
) {
    /** @var TestCase $this */
    $properties = Property::query()->orderBy('id')->get();

    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->id,
        'branch_id' => $assigned
            ? $properties->firstOrFail()->getAttribute('branch_id')
            : null,
        'is_active' => $active,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->getJson(route('properties.index'));

    $response->assertStatus($status);

    if ($status === 200) {
        $response->assertJsonCount($count);

        expect(collect($response->json())->pluck('id')->all())
            ->toBe($properties->take($count)->modelKeys());
    }
})->with([
    'owner sees both' => ['Owner', false, true, 200, 2],
    'admin sees both' => ['Admin', false, true, 200, 2],
    'manager sees own office' => ['Branch Manager', true, true, 200, 1],
    'employee sees own office' => ['Employee', true, true, 200, 1],
    'unassigned employee sees none' => ['Employee', false, true, 200, 0],
    'inactive admin is blocked' => ['Admin', false, false, 403, 0],
]);

test('property links respect branch access', function (
    string $role,
    bool $assigned,
    bool $active,
    bool $otherOffice,
    int $status
) {
    /** @var TestCase $this */
    $first = Property::query()
        ->orderBy('id')
        ->firstOrFail();

    $other = Property::query()
        ->orderByDesc('id')
        ->firstOrFail();

    $user = User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->id,
        'branch_id' => $assigned
            ? $first->getAttribute('branch_id')
            : null,
        'is_active' => $active,
        'email_verified_at' => now(),
    ]);

    $property = $otherOffice ? $other : $first;

    $response = $this->actingAs($user)
        ->getJson(route('properties.show', $property));

    $response->assertStatus($status);

    if ($status === 200) {
        $response->assertJsonPath('id', $property->getKey());
    }
})->with([
    'owner can view another office' => ['Owner', false, true, true, 200],
    'admin can view another office' => ['Admin', false, true, true, 200],
    'manager can view own office' => ['Branch Manager', true, true, false, 200],
    'employee can view own office' => ['Employee', true, true, false, 200],
    'manager cannot change offices by URL' => ['Branch Manager', true, true, true, 403],
    'employee cannot change offices by URL' => ['Employee', true, true, true, 403],
    'unassigned manager is blocked' => ['Branch Manager', false, true, false, 403],
    'inactive owner is blocked' => ['Owner', false, false, false, 403],
]);
