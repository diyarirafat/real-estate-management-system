<?php

use App\Models\Branch;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed([
        RoleSeeder::class,
        PermissionSeeder::class,
        RolePermissionSeeder::class,
        BranchSeeder::class,
    ]);
});

function createPropertyForPageTest(Branch $branch, string $title): Property
{
    return Property::query()->forceCreate([
        'branch_id' => $branch->getKey(),
        'title' => $title,
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 150,
        'price' => 900000,
        'status' => 'available',
    ]);
}

test('employee can only see properties from their own branch on the property page', function () {
    /** @var TestCase $this */
    $branchOne = Branch::where('name', 'Branch 1')->firstOrFail();

    $branchTwo = Branch::where('name', 'Branch 2')->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branchTwo->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    createPropertyForPageTest($branchOne, 'Branch 1 Apartment');

    $property = createPropertyForPageTest($branchTwo, 'Branch 2 Apartment');

    $response = $this->actingAs($user)
        ->get(route('properties.index'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('properties/index')
        ->where('canCreate', true)
        ->has('properties', 1)
        ->where('properties.0.id', $property->getKey())
        ->where('properties.0.title', 'Branch 2 Apartment')
        ->where('properties.0.branch_id', $branchTwo->getKey())
        ->where('properties.0.type', 'apartment')
        ->where('properties.0.purpose', 'rent')
        ->has('properties.0.area')
        ->has('properties.0.price')
        ->where('properties.0.status', 'available')
    );
});

test('admin can see properties from all branches on the property page', function () {
    /** @var TestCase $this */
    $branchOne = Branch::where('name', 'Branch 1')->firstOrFail();

    $branchTwo = Branch::where('name', 'Branch 2')->firstOrFail();

    $role = Role::where('name', 'Admin')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => null,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $propertyOne = createPropertyForPageTest(
        $branchOne, 'Branch 1 Apartment'
    );

    $propertyTwo = createPropertyForPageTest(
        $branchTwo, 'Branch 2 Apartment'
    );

    $response = $this->actingAs($user)
        ->get(route('properties.index'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('properties/index')
        ->where('canCreate', true)
        ->has('properties', 2)
        ->where('properties.0.id', $propertyOne->getKey())
        ->where('properties.0.branch_id', $branchOne->getKey())
        ->where('properties.1.id', $propertyTwo->getKey())
        ->where('properties.1.branch_id', $branchTwo->getKey())
    );
});

test('employee can only see their assigned branch on the property creation page', function () {
    /** @var TestCase $this */
    $branch = Branch::where('name', 'Branch 2')->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($user)
        ->get(route('properties.create'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('properties/create')
        ->has('branches', 1)
        ->where('branches.0.id', $branch->getKey())
        ->where('branches.0.name', 'Branch 2')
    );
});

test('admin can see all branches on the property creation page', function () {
    /** @var TestCase $this */
    $role = Role::where('name', 'Admin')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => null,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $branches = Branch::query()
        ->orderBy('name')
        ->get(['id', 'name'])
        ->toArray();

    $response = $this->actingAs($user)
        ->get(route('properties.create'));

    $response->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('properties/create')
        ->has('branches', 4)
        ->where('branches', $branches)
    );
});

test('employee can create a property and is redirected to the property list', function () {
    /** @var TestCase $this */
    $branch = Branch::where('name', 'Branch 1')->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Modern Apartment in Erbil',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Dream City, Erbil',
        'area' => 150,
        'price' => 900000,
        'description' => 'Modern apartment with three bedrooms.',
    ];

    $response = $this->actingAs($user)
        ->withHeader('X-Inertia', 'true')
        ->post(route('properties.store'), $data);

    $response->assertSessionHasNoErrors();

    $response->assertRedirect(route('properties.index'));

    $this->assertDatabaseHas('properties', [
        'title' => 'Modern Apartment in Erbil',
        'branch_id' => $branch->getKey(),
        'status' => 'available',
    ]);

    $this->assertDatabaseCount('properties', 1);
});

test('employee cannot submit a property form with invalid data', function () {
    /** @var TestCase $this */
    $branch = Branch::where('name', 'Branch 1')->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => '',
        'type' => 'car',
        'purpose' => 'exchange',
        'address' => '',
        'area' => 0,
        'price' => -100,
    ];

    $response = $this->actingAs($user)
        ->from(route('properties.create'))
        ->withHeader('X-Inertia', 'true')
        ->post(route('properties.store'), $data);

    $response->assertRedirect(route('properties.create'));

    $response->assertSessionHasErrors([
        'title',
        'type',
        'purpose',
        'address',
        'area',
        'price',
    ]);

    $this->assertDatabaseCount('properties', 0);
});
