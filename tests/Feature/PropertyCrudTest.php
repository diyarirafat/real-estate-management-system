<?php

use App\Models\Agreement;
use App\Models\Branch;
use App\Models\Customer;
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
});

test('employee can create a property in their own branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Apartment in Erbil',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ];

    $response = $this->actingAs($user)
        ->postJson(route('properties.store'), $data);

    $response->assertCreated();

    $response->assertJsonPath('status', 'available');

    $this->assertDatabaseHas('properties', [
        'title' => 'Apartment in Erbil',
        'branch_id' => $branch->getKey(),
        'status' => 'available',
    ]);
});

test('employee cannot create a property in another branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $otherBranch = Branch::where('id', '!=', $branch->getKey())
        ->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $otherBranch->getKey(),
        'title' => 'Unauthorized Property',
        'type' => 'house',
        'purpose' => 'sale',
        'address' => 'Example Street',
        'area' => 200,
        'price' => 150000000,
        'description' => 'Example house for sale',
    ];

    $response = $this->actingAs($user)
        ->postJson(route('properties.store'), $data);

    $response->assertUnprocessable();

    $response->assertJsonValidationErrors(['branch_id']);

    $this->assertDatabaseMissing('properties', [
        'title' => 'Unauthorized Property',
    ]);
});

test('employee can update a property in their own branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Original Apartment',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ];

    $property = new Property($data);

    $property->setAttribute('status', 'rented');

    $property->save();

    $data['title'] = 'Updated Apartment';

    $response = $this->actingAs($user)
        ->putJson(route('properties.update', $property), $data);

    $response->assertOk();

    $response->assertJsonPath('title', 'Updated Apartment');

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
        'title' => 'Updated Apartment',
        'branch_id' => $branch->getKey(),
        'status' => 'rented',
    ]);
});

test('employee cannot update a property in another branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $otherBranch = Branch::where('id', '!=', $branch->getKey())
        ->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $otherBranch->getKey(),
        'title' => 'Original Apartment',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ];

    $property = new Property($data);

    $property->setAttribute('status', 'available');

    $property->save();

    $data['title'] = 'Unauthorized Update';
    $data['branch_id'] = $branch->getKey();

    $response = $this->actingAs($user)
        ->putJson(route('properties.update', $property), $data);

    $response->assertForbidden();

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
        'title' => 'Original Apartment',
        'branch_id' => $otherBranch->getKey(),
        'status' => 'available',
    ]);
});

test('employee cannot move a property to another branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $otherBranch = Branch::where('id', '!=', $branch->getKey())
        ->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Original Apartment',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ];

    $property = new Property($data);

    $property->setAttribute('status', 'available');

    $property->save();

    $data['branch_id'] = $otherBranch->getKey();

    $response = $this->actingAs($user)
        ->putJson(route('properties.update', $property), $data);

    $response->assertUnprocessable();

    $response->assertJsonValidationErrors(['branch_id']);

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
        'branch_id' => $branch->getKey(),
    ]);
});

test('employee cannot delete a property in their own branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $property = new Property([
        'branch_id' => $branch->getKey(),
        'title' => 'Apartment in Erbil',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ]);

    $property->setAttribute('status', 'available');

    $property->save();

    $response = $this->actingAs($user)
        ->deleteJson(route('properties.destroy', $property));

    $response->assertForbidden();

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
        'branch_id' => $branch->getKey(),
    ]);
});

test('branch manager can delete a property in their own branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Branch Manager')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $property = new Property([
        'branch_id' => $branch->getKey(),
        'title' => 'Apartment in Erbil',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ]);

    $property->setAttribute('status', 'available');

    $property->save();

    $response = $this->actingAs($user)
        ->deleteJson(route('properties.destroy', $property));

    $response->assertOk();

    $this->assertDatabaseMissing('properties', [
        'id' => $property->getKey(),
    ]);
});

test('branch manager cannot delete a property in another branch', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $otherBranch = Branch::where('id', '!=', $branch->getKey())
        ->firstOrFail();

    $role = Role::where('name', 'Branch Manager')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $property = new Property([
        'branch_id' => $otherBranch->getKey(),
        'title' => 'Apartment in Erbil',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
        'description' => 'Example apartment for rent',
    ]);

    $property->setAttribute('status', 'available');

    $property->save();

    $response = $this->actingAs($user)
        ->deleteJson(route('properties.destroy', $property));

    $response->assertForbidden();

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
        'branch_id' => $otherBranch->getKey(),
    ]);
});

test('property with an existing agreement cannot be deleted', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Branch Manager')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $property = new Property([
        'branch_id' => $branch->getKey(),
        'title' => 'Apartment in Erbil',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
    ]);

    $property->setAttribute('status', 'rented');

    $property->save();

    $customer = Customer::query()->forceCreate([
        'name' => 'Example Customer',
        'phone' => '00000000001',
        'address' => 'Erbil',
    ]);

    $agreement = Agreement::query()->forceCreate([
        'property_id' => $property->getKey(),
        'customer_id' => $customer->getKey(),
        'user_id' => $user->getKey(),
        'type' => 'rent',
        'amount' => 800000,
        'agreement_date' => today(),
        'start_date' => today(),
        'end_date' => today()->addYear(),
        'status' => 'active',
    ]);

    $response = $this->actingAs($user)
        ->deleteJson(route('properties.destroy', $property));

    $response->assertConflict();

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
    ]);

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->getKey(),
        'property_id' => $property->getKey(),
    ]);
});

test('employee cannot manually set property status', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Example House',
        'type' => 'house',
        'purpose' => 'sale',
        'address' => 'Example Street',
        'area' => 200,
        'price' => 150000000,
        'status' => 'sold',
    ];

    $response = $this->actingAs($user)
        ->postJson(route('properties.store'), $data);

    $response->assertUnprocessable();

    $response->assertJsonValidationErrors(['status']);

    $this->assertDatabaseMissing('properties', [
        'title' => 'Example House',
    ]);
});

test('employee cannot manually update property status', function () {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Original Apartment',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
    ];

    $property = new Property($data);

    $property->setAttribute('status', 'rented');

    $property->save();

    $data['status'] = 'available';

    $response = $this->actingAs($user)
        ->putJson(route('properties.update', $property), $data);

    $response->assertUnprocessable();

    $response->assertJsonValidationErrors(['status']);

    $this->assertDatabaseHas('properties', [
        'id' => $property->getKey(),
        'status' => 'rented',
    ]);
});

test('employee cannot create a property with invalid data', function (
    string $field,
    string|int $value
) {
    /** @var TestCase $this */
    $branch = Branch::query()->firstOrFail();

    $role = Role::where('name', 'Employee')->firstOrFail();

    $user = User::factory()->create([
        'role_id' => $role->getKey(),
        'branch_id' => $branch->getKey(),
        'is_active' => true,
        'email_verified_at' => now(),
    ]);

    $data = [
        'branch_id' => $branch->getKey(),
        'title' => 'Example Apartment',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Example Street',
        'area' => 120,
        'price' => 800000,
    ];

    $data[$field] = $value;

    $response = $this->actingAs($user)
        ->postJson(route('properties.store'), $data);

    $response->assertUnprocessable();

    $response->assertJsonValidationErrors([$field]);

    $this->assertDatabaseCount('properties', 0);
})->with([
    ['title', ''],
    ['type', 'car'],
    ['purpose', 'exchange'],
    ['address', ''],
    ['area', 0],
    ['price', -100],
]);
