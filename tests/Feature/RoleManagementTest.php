<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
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
    ]);
});

function roleManagementUser(string $role): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->id,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
}

function rolePermissionId(string $name): int
{
    return Permission::where('name', $name)->firstOrFail()->id;
}

test('guests cannot access roles', function () {
    /** @var TestCase $this */
    $this->get(route('roles.index'))
        ->assertRedirect(route('login'));
});

test('authorized users can view roles', function (string $role) {
    /** @var TestCase $this */
    $this->actingAs(roleManagementUser($role))
        ->get(route('roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roles/index')
            ->has('roles', 4)
            ->has('permissions', 13)
        );
})->with(['Owner', 'Admin']);

test('staff cannot access roles', function (string $role) {
    /** @var TestCase $this */
    $this->actingAs(roleManagementUser($role))
        ->get(route('roles.index'))
        ->assertForbidden();
})->with(['Employee', 'Branch Manager']);

test('staff cannot update roles', function (string $role) {
    /** @var TestCase $this */
    $target = Role::where('name', 'Employee')->firstOrFail();

    $this->actingAs(roleManagementUser($role))
        ->put(route('roles.update', $target), [
            'permissions' => [rolePermissionId('dashboard.view')],
        ])
        ->assertForbidden();
})->with(['Employee', 'Branch Manager']);

test('owner permissions are protected', function (string $role) {
    /** @var TestCase $this */
    $owner = Role::where('name', 'Owner')->firstOrFail();
    $before = $owner->permissions()->count();

    $this->actingAs(roleManagementUser($role))
        ->put(route('roles.update', $owner), [
            'permissions' => [rolePermissionId('dashboard.view')],
        ])
        ->assertForbidden();

    expect($owner->permissions()->count())->toBe($before);
})->with(['Owner', 'Admin']);

test('admin cannot modify own role', function () {
    /** @var TestCase $this */
    $admin = Role::where('name', 'Admin')->firstOrFail();

    $this->actingAs(roleManagementUser('Admin'))
        ->put(route('roles.update', $admin), [
            'permissions' => [rolePermissionId('dashboard.view')],
        ])
        ->assertForbidden();
});

test('authorized users can update permitted roles', function (
    string $actor,
    string $target
) {
    /** @var TestCase $this */
    $role = Role::where('name', $target)->firstOrFail();

    $permissions = [
        rolePermissionId('dashboard.view'),
        rolePermissionId('properties.view'),
        rolePermissionId('properties.create'),
    ];

    $this->actingAs(roleManagementUser($actor))
        ->put(route('roles.update', $role), [
            'permissions' => $permissions,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('roles.index'));

    expect($role->permissions()->count())->toBe(3);

    foreach ($permissions as $id) {
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $id,
        ]);
    }

    $this->assertDatabaseMissing('permission_role', [
        'role_id' => $role->id,
        'permission_id' => rolePermissionId('properties.edit'),
    ]);
})->with([
    ['Owner', 'Admin'],
    ['Owner', 'Employee'],
    ['Owner', 'Branch Manager'],
    ['Admin', 'Employee'],
    ['Admin', 'Branch Manager'],
]);

test('staff cannot receive administrative permissions', function (
    string $target,
    string $permission
) {
    /** @var TestCase $this */
    $role = Role::where('name', $target)->firstOrFail();

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [
            'permissions' => [
                rolePermissionId('dashboard.view'),
                rolePermissionId($permission),
            ],
        ])
        ->assertSessionHasErrors('permissions');

    $this->assertDatabaseMissing('permission_role', [
        'role_id' => $role->id,
        'permission_id' => rolePermissionId($permission),
    ]);
})->with([
    ['Employee', 'users.manage'],
    ['Employee', 'roles.manage'],
    ['Employee', 'branches.manage'],
    ['Branch Manager', 'users.manage'],
    ['Branch Manager', 'roles.manage'],
    ['Branch Manager', 'branches.manage'],
]);

test('dashboard access is required', function () {
    /** @var TestCase $this */
    $role = Role::where('name', 'Employee')->firstOrFail();

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [
            'permissions' => [rolePermissionId('properties.view')],
        ])
        ->assertSessionHasErrors('permissions');

    $this->assertDatabaseHas('permission_role', [
        'role_id' => $role->id,
        'permission_id' => rolePermissionId('dashboard.view'),
    ]);
});

test('permission dependencies are enforced', function (string $permission) {
    /** @var TestCase $this */
    $role = Role::where('name', 'Employee')->firstOrFail();

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [
            'permissions' => [
                rolePermissionId('dashboard.view'),
                rolePermissionId($permission),
            ],
        ])
        ->assertSessionHasErrors('permissions');
})->with([
    'properties.create',
    'properties.edit',
    'properties.delete',
    'finance.manage',
]);

test('unknown permissions are rejected', function () {
    /** @var TestCase $this */
    $role = Role::where('name', 'Employee')->firstOrFail();

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [
            'permissions' => [999999],
        ])
        ->assertSessionHasErrors('permissions.0');
});

test('duplicate permissions are rejected', function () {
    /** @var TestCase $this */
    $role = Role::where('name', 'Employee')->firstOrFail();
    $id = rolePermissionId('dashboard.view');

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [
            'permissions' => [$id, $id],
        ])
        ->assertSessionHasErrors('permissions.0');
});

test('missing permissions are rejected', function () {
    /** @var TestCase $this */
    $role = Role::where('name', 'Employee')->firstOrFail();

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [])
        ->assertSessionHasErrors('permissions');
});

test('permission changes affect existing employees', function () {
    /** @var TestCase $this */
    $employee = roleManagementUser('Employee');
    $role = Role::where('name', 'Employee')->firstOrFail();

    expect($employee->hasPermission('properties.delete'))->toBeFalse();

    $this->actingAs(roleManagementUser('Owner'))
        ->put(route('roles.update', $role), [
            'permissions' => [
                rolePermissionId('dashboard.view'),
                rolePermissionId('properties.view'),
                rolePermissionId('properties.delete'),
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('roles.index'));

    expect($employee->hasPermission('properties.delete'))->toBeTrue();
    expect($employee->hasPermission('properties.create'))->toBeFalse();
});

test('inactive users cannot manage roles', function () {
    /** @var TestCase $this */
    $user = roleManagementUser('Admin');
    $user->is_active = false;
    $user->save();

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
test('agreement permissions can be assigned independently', function (
    string $granted,
    string $excluded
) {
    /** @var TestCase $this */
    $owner = roleManagementUser('Owner');
    $role = Role::where('name', 'Employee')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.update', $role), [
            'permissions' => [
                rolePermissionId('dashboard.view'),
                rolePermissionId($granted),
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('roles.index'));

    $this->assertDatabaseHas('permission_role', [
        'role_id' => $role->id,
        'permission_id' => rolePermissionId($granted),
    ]);

    $this->assertDatabaseMissing('permission_role', [
        'role_id' => $role->id,
        'permission_id' => rolePermissionId($excluded),
    ]);
})->with([
    ['agreements.manage', 'agreements.create'],
    ['agreements.create', 'agreements.manage'],
]);
