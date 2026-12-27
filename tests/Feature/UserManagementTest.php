<?php

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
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

    Notification::fake();
});

function managementAccount(string $role, bool $active = true): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->getKey(),
        'branch_id' => in_array($role, ['Employee', 'Branch Manager'], true)
            ? Branch::orderBy('id')->firstOrFail()->getKey()
            : null,
        'is_active' => $active,
    ]);
}

/** @return array<string, mixed> */
function managementForm(string $role = 'Employee'): array
{
    return [
        'name' => 'Example Staff',
        'email' => 'new.staff@example.test',
        'phone' => '07500000000',
        'role_id' => Role::where('name', $role)->firstOrFail()->getKey(),
        'branch_id' => Branch::orderBy('id')->firstOrFail()->getKey(),
    ];
}

/** @return array<string, mixed> */
function managementCreateForm(): array
{
    return managementForm() + [
        'password' => 'Example!Staff427',
        'password_confirmation' => 'Example!Staff427',
    ];
}

test('guests must sign in to see users', function () {
    /** @var TestCase $this */
    $this->get(route('users.index'))->assertRedirect(route('login'));
});

test('authorized users can open the list and both forms', function (string $role) {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $this->actingAs(managementAccount($role));

    $this->get(route('users.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->where('users', fn ($users) => collect($users)->contains('id', $staff->id))
            ->missing('users.0.password'));

    $this->get(route('users.create'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/create')
            ->has('roles', 2)
            ->has('branches'));

    $this->get(route('users.edit', $staff))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/edit')
            ->where('user.id', $staff->id)
            ->missing('user.password'));
})->with(['Owner', 'Admin']);

test('staff without management permission cannot use any user route', function (string $role) {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $this->actingAs(managementAccount($role));

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('users.create'))->assertForbidden();
    $this->post(route('users.store'), managementCreateForm())->assertForbidden();
    $this->get(route('users.edit', $staff))->assertForbidden();
    $this->put(route('users.update', $staff), managementForm())->assertForbidden();
    $this->patch(route('users.status', $staff), ['is_active' => false])->assertForbidden();
    expect($staff->refresh()->is_active)->toBeTrue();
})->with(['Employee', 'Branch Manager']);

test('owner can create active staff with a hashed password', function (string $role) {
    /** @var TestCase $this */
    $form = managementForm($role) + managementCreateForm();
    $this->actingAs(managementAccount('Owner'))
        ->post(route('users.store'), $form)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.index'));

    $staff = User::where('email', $form['email'])->firstOrFail();
    $this->assertDatabaseHas('users', managementForm($role) + ['is_active' => true]);
    expect(Hash::check($form['password'], $staff->password))->toBeTrue();
    Notification::assertSentTo($staff, VerifyEmail::class);
})->with(['Employee', 'Branch Manager']);

test('creation rejects duplicate email and mismatched passwords', function () {
    /** @var TestCase $this */
    $owner = managementAccount('Owner');
    $form = managementCreateForm();
    $form['email'] = $owner->email;
    $form['password_confirmation'] = 'different';
    $count = User::count();

    $this->actingAs($owner)->post(route('users.store'), $form)
        ->assertSessionHasErrors(['email', 'password']);
    $this->assertDatabaseCount('users', $count);
});

test('admin can update staff while keeping the same verified email', function () {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $form = managementForm('Branch Manager');
    $form['email'] = $staff->email;
    $form['branch_id'] = Branch::orderByDesc('id')->firstOrFail()->getKey();
    $form['phone'] = null;

    $this->actingAs(managementAccount('Admin'))
        ->put(route('users.update', $staff), $form)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.index'));

    $this->assertDatabaseHas('users', ['id' => $staff->id] + $form);
    expect($staff->refresh()->hasVerifiedEmail())->toBeTrue();
    Notification::assertNotSentTo($staff, VerifyEmail::class);
});

test('changing email resets verification and sends a new link', function () {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $form = managementForm();
    $this->actingAs(managementAccount('Owner'))
        ->put(route('users.update', $staff), $form)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.index'));

    expect($staff->refresh()->email)->toBe($form['email']);
    expect($staff->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($staff, VerifyEmail::class);
});

test('updates reject another account email', function () {
    /** @var TestCase $this */
    $owner = managementAccount('Owner');
    $staff = managementAccount('Employee');
    $original = $staff->email;
    $form = managementForm();
    $form['email'] = $owner->email;

    $this->actingAs($owner)->put(route('users.update', $staff), $form)
        ->assertSessionHasErrors('email');
    expect($staff->refresh()->email)->toBe($original);
});

test('protected accounts cannot be edited or deactivated', function (string $role) {
    /** @var TestCase $this */
    $target = managementAccount($role);
    $original = $target->email;
    $this->actingAs(managementAccount('Owner'));

    $this->get(route('users.edit', $target))->assertForbidden();
    $this->put(route('users.update', $target), managementForm())->assertForbidden();
    $this->patch(route('users.status', $target), ['is_active' => false])->assertForbidden();
    expect($target->refresh()->email)->toBe($original);
    expect($target->is_active)->toBeTrue();
})->with(['Owner', 'Admin']);

test('protected roles cannot be assigned through either form', function (string $role) {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $form = managementForm($role);
    $this->actingAs(managementAccount('Admin'));

    $this->post(route('users.store'), $form + managementCreateForm())
        ->assertSessionHasErrors('role_id');
    $this->assertDatabaseMissing('users', ['email' => $form['email']]);
    $this->put(route('users.update', $staff), $form)->assertSessionHasErrors('role_id');
    expect($staff->refresh()->role->name)->toBe('Employee');
})->with(['Owner', 'Admin']);

test('both forms reject an unknown branch', function () {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $original = $staff->branch_id;
    $form = managementForm();
    $form['branch_id'] = Branch::max('id') + 1;
    $this->actingAs(managementAccount('Owner'));

    $this->post(route('users.store'), $form + managementCreateForm())
        ->assertSessionHasErrors('branch_id');
    $this->put(route('users.update', $staff), $form)->assertSessionHasErrors('branch_id');
    expect($staff->refresh()->branch_id)->toBe($original);
});

test('admin can deactivate and reactivate staff', function (string $role) {
    /** @var TestCase $this */
    $staff = managementAccount($role);
    $this->actingAs(managementAccount('Admin'));

    foreach ([false, true] as $active) {
        $this->patch(route('users.status', $staff), ['is_active' => $active])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));
        expect($staff->refresh()->is_active)->toBe($active);
    }
})->with(['Employee', 'Branch Manager']);

test('invalid status leaves the account active', function () {
    /** @var TestCase $this */
    $staff = managementAccount('Employee');
    $this->actingAs(managementAccount('Owner'))
        ->patch(route('users.status', $staff), ['is_active' => 'invalid'])
        ->assertSessionHasErrors('is_active');
    expect($staff->refresh()->is_active)->toBeTrue();
});

test('inactive staff cannot log in with the correct factory password', function () {
    /** @var TestCase $this */
    $staff = managementAccount('Employee', false);
    expect(Hash::check('password', $staff->password))->toBeTrue();

    $this->post(route('login'), [
        'email' => $staff->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
