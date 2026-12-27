<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed();
});

// Find an existing test user

function customerStaff(string $account = 'employee'): User
{
    return User::where('email', $account.'@example.com')
        ->firstOrFail();
}

// 1. Guest access

test('guests cannot access customers', function () {
    /** @var TestCase $this */
    $this->get('/customers')
        ->assertRedirect(route('login'));
});

// 2. All authorized roles can access customer pages

test('authorized users can access customer pages', function (string $account) {
    /** @var TestCase $this */
    $customer = Customer::where('phone', '00000000001')
        ->firstOrFail();

    $this->actingAs(customerStaff($account));

    $this->get('/customers')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/index')
            ->has('customers', 3)
            ->where('canDelete', $account !== 'employee'));

    $this->get('/customers/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/create'));

    $this->get(route('customers.show', $customer))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/show')
            ->where('agreementCount', 1));

    $this->get(route('customers.edit', $customer))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/edit')
            ->where('customer.phone', '00000000001'));

})->with(['owner', 'admin', 'manager', 'employee']);

// 3. Users without permission cannot access customer routes

test('customer permission protects all seven routes', function () {
    /** @var TestCase $this */
    $user = customerStaff();

    $user->role()->firstOrFail()->permissions()->detach();

    $this->actingAs($user);

    $customer = Customer::firstOrFail();

    $this->get('/customers')->assertForbidden();

    $this->get('/customers/create')->assertForbidden();

    $this->post('/customers')->assertForbidden();

    $this->get(route('customers.show', $customer))
        ->assertForbidden();

    $this->get(route('customers.edit', $customer))
        ->assertForbidden();

    $this->put(route('customers.update', $customer))
        ->assertForbidden();

    $this->delete(route('customers.destroy', $customer))
        ->assertForbidden();
});

// 4. Create a customer

test('employee can create a customer', function () {
    /** @var TestCase $this */
    $this->actingAs(customerStaff());

    $this->post('/customers', [
        'name' => 'Test Customer',
        'phone' => '00000000099',
        'address' => 'Erbil',
    ])->assertRedirect(route('customers.index'));

    $this->assertDatabaseHas('customers', [
        'name' => 'Test Customer',
        'phone' => '00000000099',
        'address' => 'Erbil',
    ]);
});

// 5. Update a customer

test('employee can update a customer', function () {
    /** @var TestCase $this */
    $this->actingAs(customerStaff());

    $customer = Customer::firstOrFail();

    $this->put(route('customers.update', $customer), [
        'name' => 'Updated Customer',
        'phone' => '00000000088',
        'address' => 'Duhok',
    ])->assertRedirect(route('customers.index'));

    $this->assertDatabaseHas('customers', [
        'id' => $customer->id,
        'name' => 'Updated Customer',
        'phone' => '00000000088',
        'address' => 'Duhok',
    ]);
});

// 6. Optional address

test('customer can be created without an address', function () {
    /** @var TestCase $this */
    $this->actingAs(customerStaff());

    $this->post('/customers', [
        'name' => 'Example Customer',
        'phone' => '00000000077',
    ])->assertRedirect(route('customers.index'));

    $this->assertDatabaseHas('customers', [
        'name' => 'Example Customer',
        'phone' => '00000000077',
        'address' => null,
    ]);
});

// 7. Invalid customer information

test('invalid customer information is rejected', function () {
    /** @var TestCase $this */
    $this->actingAs(customerStaff());

    $invalid = [
        'name' => '',
        'phone' => 'abc',
        'address' => str_repeat('x', 256),
    ];

    $this->post('/customers', $invalid)
        ->assertSessionHasErrors([
            'name',
            'phone',
            'address',
        ]);

    $customer = Customer::firstOrFail();

    $this->put(route('customers.update', $customer), $invalid)
        ->assertSessionHasErrors([
            'name',
            'phone',
            'address',
        ]);

    $this->assertDatabaseCount('customers', 3);
});

// 8. Search customers

test('customers can be searched by name phone or address', function (string $term) {
    /** @var TestCase $this */
    $this->actingAs(customerStaff());

    $this->get(route('customers.index', [
        'search' => $term,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/index')
            ->has('customers', 1)
            ->where('customers.0.name', 'Sara Hassan'));

})->with(['Sara', '00000000002', 'Duhok']);

// 9. Shared customer visibility across branches

test('employees from different branches can see the same customers', function () {
    /** @var TestCase $this */
    $employee = customerStaff();

    $this->actingAs($employee);

    $this->post('/customers', [
        'name' => 'Shared Customer',
        'phone' => '00000000066',
    ])->assertRedirect(route('customers.index'));

    $branch = Branch::where('name', 'Branch 2')
        ->firstOrFail();

    $otherEmployee = User::factory()->create([
        'role_id' => $employee->role_id,
        'branch_id' => $branch->id,
        'is_active' => true,
    ]);

    $this->actingAs($otherEmployee);

    $this->get('/customers?search=Shared')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/index')
            ->where('customers.0.name', 'Shared Customer'));
});

// 10. Employee cannot delete customers

test('employee cannot delete a customer', function () {
    /** @var TestCase $this */
    $this->actingAs(customerStaff());

    $customer = Customer::where('phone', '00000000002')
        ->firstOrFail();

    $this->delete(route('customers.destroy', $customer))
        ->assertForbidden();

    $this->assertModelExists($customer);
});

// 11. Authorized users can delete customers

test('authorized users can delete customers without agreements', function (string $account) {
    /** @var TestCase $this */
    $this->actingAs(customerStaff($account));

    $customer = Customer::where('phone', '00000000002')
        ->firstOrFail();

    $this->from('/customers')
        ->delete(route('customers.destroy', $customer))
        ->assertRedirect('/customers');

    $this->assertModelMissing($customer);

})->with(['owner', 'admin', 'manager']);

// 12. Customers with agreements cannot be deleted

test('customers with agreements cannot be deleted', function (string $account) {
    /** @var TestCase $this */
    $this->actingAs(customerStaff($account));

    $customer = Customer::where('phone', '00000000001')
        ->firstOrFail();

    $this->from('/customers')
        ->delete(route('customers.destroy', $customer))
        ->assertSessionHasErrors('customer');

    $this->assertModelExists($customer);

})->with(['owner', 'admin', 'manager']);
