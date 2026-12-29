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

function branchManagementUser(string $role): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->id,
        'branch_id' => in_array($role, ['Employee', 'Branch Manager'], true)
            ? Branch::orderBy('id')->firstOrFail()->id
            : null,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

test('guests must sign in to access branches', function () {
    /** @var TestCase $this */
    $this->get(route('branches.index'))
        ->assertRedirect(route('login'));
});

test('authorized users can access branch pages', function (string $role) {
    /** @var TestCase $this */
    $user = branchManagementUser($role);
    $branch = Branch::orderBy('id')->firstOrFail();

    $this->actingAs($user)
        ->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/index')
            ->has('branches', Branch::count())
        );

    $this->get(route('branches.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/create')
        );

    $this->get(route('branches.edit', $branch))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/edit')
            ->where('branch.id', $branch->id)
            ->where('branch.name', $branch->name)
            ->where('branch.address', $branch->address)
            ->where('branch.phone', $branch->phone)
        );
})->with(['Owner', 'Admin']);

test('unauthorized staff cannot access branch management', function (string $role) {
    /** @var TestCase $this */
    $user = branchManagementUser($role);
    $branch = Branch::orderBy('id')->firstOrFail();

    $data = [
        'name' => 'Unauthorized Branch',
        'address' => 'Erbil',
        'phone' => '07500000000',
    ];

    $this->actingAs($user)
        ->get(route('branches.index'))
        ->assertForbidden();

    $this->get(route('branches.create'))
        ->assertForbidden();

    $this->post(route('branches.store'), $data)
        ->assertForbidden();

    $this->get(route('branches.edit', $branch))
        ->assertForbidden();

    $this->put(route('branches.update', $branch), $data)
        ->assertForbidden();

    $this->assertDatabaseMissing('branches', [
        'name' => 'Unauthorized Branch',
    ]);
})->with(['Employee', 'Branch Manager']);

test('authorized users can create a branch', function (string $role) {
    /** @var TestCase $this */
    $user = branchManagementUser($role);

    $data = [
        'name' => 'New Erbil Branch',
        'address' => 'Erbil, Kurdistan',
        'phone' => '+964 750 123 4567',
    ];

    $this->actingAs($user)
        ->post(route('branches.store'), $data)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', $data);
})->with(['Owner', 'Admin']);

test('branch creation allows an empty phone number', function () {
    /** @var TestCase $this */
    $user = branchManagementUser('Owner');

    $this->actingAs($user)
        ->post(route('branches.store'), [
            'name' => 'Branch Without Phone',
            'address' => 'Erbil',
            'phone' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', [
        'name' => 'Branch Without Phone',
        'phone' => null,
    ]);
});

test('duplicate branch names are rejected', function () {
    /** @var TestCase $this */
    $user = branchManagementUser('Owner');
    $branch = Branch::orderBy('id')->firstOrFail();
    $count = Branch::count();

    $this->actingAs($user)
        ->post(route('branches.store'), [
            'name' => $branch->name,
            'address' => 'Erbil',
            'phone' => null,
        ])
        ->assertSessionHasErrors('name');

    expect(Branch::count())->toBe($count);
});

test('branch forms reject invalid information', function (
    string $field,
    string $value
) {
    /** @var TestCase $this */
    $user = branchManagementUser('Admin');
    $branch = Branch::orderBy('id')->firstOrFail();

    $data = [
        'name' => 'Validation Branch',
        'address' => 'Erbil',
        'phone' => '07500000000',
    ];

    $data[$field] = $value;

    $this->actingAs($user)
        ->post(route('branches.store'), $data)
        ->assertSessionHasErrors($field);

    $this->put(route('branches.update', $branch), $data)
        ->assertSessionHasErrors($field);

    $this->assertDatabaseHas('branches', [
        'id' => $branch->id,
        'name' => $branch->name,
        'address' => $branch->address,
        'phone' => $branch->phone,
    ]);
})->with([
    'empty name' => ['name', ''],
    'long name' => ['name', str_repeat('A', 151)],
    'empty address' => ['address', ''],
    'long address' => ['address', str_repeat('A', 256)],
    'invalid phone' => ['phone', 'ABC123'],
    'phone without digits' => ['phone', '(---)'],
    'long phone' => ['phone', str_repeat('1', 31)],
]);

test('authorized users can update a branch', function (string $role) {
    /** @var TestCase $this */
    $user = branchManagementUser($role);
    $branch = Branch::orderBy('id')->firstOrFail();

    $data = [
        'name' => 'Updated Branch',
        'address' => 'Dream City, Erbil',
        'phone' => '07501234567',
    ];

    $this->actingAs($user)
        ->put(route('branches.update', $branch), $data)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', [
        'id' => $branch->id,
        ...$data,
    ]);
})->with(['Owner', 'Admin']);

test('branch can keep its existing name during update', function () {
    /** @var TestCase $this */
    $user = branchManagementUser('Admin');
    $branch = Branch::orderBy('id')->firstOrFail();

    $this->actingAs($user)
        ->put(route('branches.update', $branch), [
            'name' => $branch->name,
            'address' => 'Updated Address',
            'phone' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.index'));

    $this->assertDatabaseHas('branches', [
        'id' => $branch->id,
        'name' => $branch->name,
        'address' => 'Updated Address',
        'phone' => null,
    ]);
});

test('branch cannot use another branch name during update', function () {
    /** @var TestCase $this */
    $user = branchManagementUser('Owner');

    $first = Branch::orderBy('id')->firstOrFail();
    $second = Branch::orderByDesc('id')->firstOrFail();

    $this->actingAs($user)
        ->put(route('branches.update', $first), [
            'name' => $second->name,
            'address' => 'Erbil',
            'phone' => null,
        ])
        ->assertSessionHasErrors('name');

    $this->assertDatabaseHas('branches', [
        'id' => $first->id,
        'name' => $first->name,
    ]);
});

test('branch list displays correct user and property counts', function () {
    /** @var TestCase $this */
    $owner = branchManagementUser('Owner');

    $branch = Branch::orderBy('name')->firstOrFail();

    User::factory()->create([
        'branch_id' => $branch->id,
        'is_active' => true,
    ]);

    Property::query()->forceCreate([
        'branch_id' => $branch->id,
        'title' => 'Branch Test Property',
        'type' => 'apartment',
        'purpose' => 'rent',
        'address' => 'Erbil',
        'area' => 100,
        'price' => 800,
        'status' => 'available',
    ]);

    $this->actingAs($owner)
        ->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/index')
            ->where('branches.0.id', $branch->id)
            ->where('branches.0.users_count', $branch->users()->count())
            ->where('branches.0.properties_count', $branch->properties()->count())
        );
});
