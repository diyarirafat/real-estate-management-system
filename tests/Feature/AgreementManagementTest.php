<?php

use App\Models\Agreement;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Prepare the test database

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed();
});

// Get a test user

function agreementStaff(string $account = 'employee'): User
{
    return User::where('email', $account.'@example.com')
        ->firstOrFail();
}

// Create a test property

function agreementProperty(
    string $purpose = 'rent',
    string $branchName = 'Branch 1'
): Property {
    $branch = Branch::where('name', $branchName)
        ->firstOrFail();

    $property = new Property;

    $property->branch_id = $branch->id;
    $property->title = 'Test Agreement Property';
    $property->type = 'house';
    $property->purpose = $purpose;
    $property->address = 'Erbil';
    $property->area = 250;
    $property->price = 900000;
    $property->status = 'available';

    $property->save();

    return $property;
}

// Prepare agreement information

/** @return array<string, mixed> */
function agreementForm(Property $property): array
{
    $customer = Customer::firstOrFail();

    $data = [
        'property_id' => $property->id,
        'customer_id' => $customer->id,
        'type' => $property->purpose,
        'amount' => 900000,
        'agreement_date' => '2026-12-28',
        'notes' => 'Test agreement',
    ];

    if ($property->purpose === 'rent') {
        $data['start_date'] = '2027-01-01';
        $data['end_date'] = '2027-12-31';
    }

    return $data;
}

// Create an active rental agreement for testing

function activeRentalAgreement(Property $property): Agreement
{
    $customer = Customer::firstOrFail();

    $user = agreementStaff();

    $agreement = new Agreement;

    $agreement->property_id = $property->id;
    $agreement->customer_id = $customer->id;
    $agreement->user_id = $user->id;
    $agreement->type = 'rent';
    $agreement->amount = 900000;
    $agreement->agreement_date = '2026-12-28';
    $agreement->start_date = '2027-01-01';
    $agreement->end_date = '2027-12-31';
    $agreement->status = 'active';
    $agreement->notes = 'Test rental agreement';

    $agreement->save();

    $property->status = 'rented';
    $property->save();

    return $agreement;
}

// Prepare information for editing an agreement

/** @return array<string, mixed> */
function agreementUpdateForm(): array
{
    $customer = Customer::firstOrFail();

    return [
        'customer_id' => $customer->id,
        'amount' => 950000,
        'agreement_date' => '2026-12-28',
        'start_date' => '2027-01-01',
        'end_date' => '2027-12-31',
        'notes' => 'Updated agreement',
    ];
}

// 1. Guest access

test('guests cannot access agreements', function () {
    /** @var TestCase $this */
    $this->get('/agreements')
        ->assertRedirect(route('login'));
});

// 2. Authorized users can access agreement pages

test('authorized users can access agreement pages', function (string $account) {
    /** @var TestCase $this */
    $this->actingAs(agreementStaff($account));

    $this->get('/agreements')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agreements/index')
            ->has('agreements')
            ->where('canCreate', true)
            ->where('canManage', $account !== 'employee'));

    $this->get('/agreements/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agreements/create')
            ->has('properties')
            ->has('customers'));

})->with(['owner', 'admin', 'manager', 'employee']);

// 3. Create a rental agreement

test('employee can create a rental agreement', function () {
    /** @var TestCase $this */
    $user = agreementStaff();

    $property = agreementProperty();

    $data = agreementForm($property);

    $this->actingAs($user);

    $this->post('/agreements', $data)
        ->assertRedirect(route('agreements.index'));

    $this->assertDatabaseHas('agreements', [
        'property_id' => $property->id,
        'customer_id' => $data['customer_id'],
        'user_id' => $user->id,
        'type' => 'rent',
        'amount' => 900000,
        'status' => 'active',
    ]);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'rented',
    ]);
});

// 4. Create a sale agreement

test('employee can create a sale agreement', function () {
    /** @var TestCase $this */
    $user = agreementStaff();

    $property = agreementProperty('sale');

    $data = agreementForm($property);

    $this->actingAs($user);

    $this->post('/agreements', $data)
        ->assertRedirect(route('agreements.index'));

    $this->assertDatabaseHas('agreements', [
        'property_id' => $property->id,
        'customer_id' => $data['customer_id'],
        'user_id' => $user->id,
        'type' => 'sale',
        'status' => 'completed',
        'start_date' => null,
        'end_date' => null,
    ]);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'sold',
    ]);
});

// 5. Prevent double renting

test('a rented property cannot be rented twice', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    activeRentalAgreement($property);

    $this->actingAs(agreementStaff());

    $this->post('/agreements', agreementForm($property))
        ->assertSessionHasErrors('property_id');

    $count = Agreement::where('property_id', $property->id)
        ->count();

    expect($count)->toBe(1);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'rented',
    ]);
});

// 6. Prevent double selling

test('a sold property cannot be sold twice', function () {
    /** @var TestCase $this */
    $property = agreementProperty('sale');

    $data = agreementForm($property);

    $this->actingAs(agreementStaff());

    $this->post('/agreements', $data)
        ->assertRedirect(route('agreements.index'));

    $this->post('/agreements', $data)
        ->assertSessionHasErrors('property_id');

    $count = Agreement::where('property_id', $property->id)
        ->count();

    expect($count)->toBe(1);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'sold',
    ]);
});

// 7. Prevent agreements in another branch

test('employee cannot create an agreement in another branch', function () {
    /** @var TestCase $this */
    $property = agreementProperty('rent', 'Branch 2');

    $this->actingAs(agreementStaff());

    $this->post('/agreements', agreementForm($property))
        ->assertSessionHasErrors('property_id');

    $this->assertDatabaseMissing('agreements', [
        'property_id' => $property->id,
    ]);
});

// 8. Employee can view agreement details

test('employee can view agreement details in their branch', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff());

    $this->get(route('agreements.show', $agreement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agreements/show')
            ->where('agreement.id', $agreement->id)
            ->where('agreement.status', 'active')
            ->where('agreement.property.title', $property->title)
            ->has('agreement.customer.name')
            ->has('agreement.user.name')
            ->where('canManage', false));
});

// 9. Prevent viewing agreements from another branch

test('employee cannot view agreements from another branch', function () {
    /** @var TestCase $this */
    $property = agreementProperty('rent', 'Branch 2');

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff());

    $this->get(route('agreements.show', $agreement))
        ->assertForbidden();
});

// 10. Employee cannot edit agreements

test('employee cannot edit an agreement', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff());

    $this->get(route('agreements.edit', $agreement))
        ->assertForbidden();

    $this->put(
        route('agreements.update', $agreement),
        agreementUpdateForm()
    )->assertForbidden();

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'amount' => 900000,
    ]);
});

// 11. Employee cannot cancel agreements

test('employee cannot cancel an agreement', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff());

    $this->patch(route('agreements.cancel', $agreement))
        ->assertForbidden();

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'status' => 'active',
    ]);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'rented',
    ]);
});

// 12. Employee cannot complete agreements

test('employee cannot complete an agreement', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff());

    $this->patch(route('agreements.complete', $agreement))
        ->assertForbidden();

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'status' => 'active',
    ]);
});

// 13. Authorized users can edit agreements

test('authorized users can edit active agreements', function (string $account) {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff($account));

    $this->get(route('agreements.edit', $agreement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agreements/edit')
            ->where('agreement.id', $agreement->id)
            ->has('customers'));

    $this->put(
        route('agreements.update', $agreement),
        agreementUpdateForm()
    )->assertRedirect(route('agreements.index'));

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'amount' => 950000,
        'notes' => 'Updated agreement',
        'status' => 'active',
        'user_id' => $agreement->user_id,
    ]);

})->with(['owner', 'admin', 'manager']);

// 14. Authorized users can cancel rental agreements

test('authorized users can cancel active rentals', function (string $account) {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff($account));

    $this->patch(route('agreements.cancel', $agreement))
        ->assertRedirect(route('agreements.index'));

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'status' => 'cancelled',
    ]);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'available',
    ]);

})->with(['owner', 'admin', 'manager']);

// 15. Authorized users can complete rental agreements

test('authorized users can complete active rentals', function (string $account) {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff($account));

    $this->patch(route('agreements.complete', $agreement))
        ->assertRedirect(route('agreements.index'));

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'available',
    ]);

})->with(['owner', 'admin', 'manager']);

// 16. Branch manager restrictions

test('branch manager cannot manage agreements in another branch', function () {
    /** @var TestCase $this */
    $property = agreementProperty('rent', 'Branch 2');

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff('manager'));

    $this->get(route('agreements.edit', $agreement))
        ->assertForbidden();

    $this->put(
        route('agreements.update', $agreement),
        agreementUpdateForm()
    )->assertForbidden();

    $this->patch(route('agreements.cancel', $agreement))
        ->assertForbidden();

    $this->patch(route('agreements.complete', $agreement))
        ->assertForbidden();

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'status' => 'active',
    ]);
});

// 17. Invalid agreement information

test('invalid agreement information is rejected', function () {
    /** @var TestCase $this */
    $this->actingAs(agreementStaff());

    $this->post('/agreements', [
        'property_id' => '',
        'customer_id' => '',
        'type' => 'invalid',
        'amount' => -100,
        'agreement_date' => 'invalid-date',
    ])->assertSessionHasErrors([
        'property_id',
        'customer_id',
        'type',
        'amount',
        'agreement_date',
    ]);
});

// 18. Rental agreements require dates

test('rental agreements require start and end dates', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $data = agreementForm($property);

    unset($data['start_date']);
    unset($data['end_date']);

    $this->actingAs(agreementStaff());

    $this->post('/agreements', $data)
        ->assertSessionHasErrors([
            'start_date',
            'end_date',
        ]);
});

// 19. Validate rental end date

test('rental end date must be after start date', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $data = agreementForm($property);

    $data['start_date'] = '2027-12-31';
    $data['end_date'] = '2027-01-01';

    $this->actingAs(agreementStaff());

    $this->post('/agreements', $data)
        ->assertSessionHasErrors('end_date');
});

// 20. Property purpose must match agreement type

test('agreement type must match property purpose', function () {
    /** @var TestCase $this */
    $property = agreementProperty('sale');

    $data = agreementForm($property);

    $data['type'] = 'rent';
    $data['start_date'] = '2027-01-01';
    $data['end_date'] = '2027-12-31';

    $this->actingAs(agreementStaff());

    $this->post('/agreements', $data)
        ->assertSessionHasErrors('property_id');
});

// 21. Prevent manual status and employee assignment

test('users cannot manually assign agreement status or employee', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $data = agreementForm($property);

    $data['status'] = 'completed';

    $data['user_id'] = agreementStaff('owner')->id;

    $this->actingAs(agreementStaff());

    $this->post('/agreements', $data)
        ->assertSessionHasErrors([
            'status',
            'user_id',
        ]);

    $this->assertDatabaseMissing('agreements', [
        'property_id' => $property->id,
    ]);
});

// 22. Prevent modifying protected agreement fields

test('managers cannot modify protected agreement fields', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $data = agreementUpdateForm();

    $data['property_id'] = $property->id;
    $data['type'] = 'sale';
    $data['status'] = 'completed';
    $data['user_id'] = agreementStaff('owner')->id;

    $this->actingAs(agreementStaff('manager'));

    $this->put(route('agreements.update', $agreement), $data)
        ->assertSessionHasErrors([
            'property_id',
            'type',
            'status',
            'user_id',
        ]);
});

// 23. A completed agreement cannot be edited

test('completed agreements cannot be edited', function () {
    /** @var TestCase $this */
    $agreement = Agreement::where('status', 'completed')
        ->firstOrFail();

    $this->actingAs(agreementStaff('admin'));

    $this->get(route('agreements.edit', $agreement))
        ->assertForbidden();

    $this->put(
        route('agreements.update', $agreement),
        agreementUpdateForm()
    )->assertForbidden();
});

// 24. Prevent cancelling completed sales

test('completed sales cannot be cancelled', function () {
    /** @var TestCase $this */
    $property = agreementProperty('sale');

    $this->actingAs(agreementStaff('admin'));

    $this->post('/agreements', agreementForm($property))
        ->assertRedirect(route('agreements.index'));

    $agreement = Agreement::where('property_id', $property->id)
        ->firstOrFail();

    $this->patch(route('agreements.cancel', $agreement))
        ->assertSessionHasErrors('agreement');

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'sold',
    ]);

    $this->assertDatabaseHas('agreements', [
        'id' => $agreement->id,
        'status' => 'completed',
    ]);
});

// 25. Prevent completing the same agreement twice

test('a rental agreement cannot be completed twice', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff('admin'));

    $this->patch(route('agreements.complete', $agreement))
        ->assertRedirect(route('agreements.index'));

    $this->patch(route('agreements.complete', $agreement))
        ->assertSessionHasErrors('agreement');

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'available',
    ]);
});

// 26. Property can be rented again after completion

test('property can be rented again after completing a rental', function () {
    /** @var TestCase $this */
    $property = agreementProperty();

    $agreement = activeRentalAgreement($property);

    $this->actingAs(agreementStaff('manager'));

    $this->patch(route('agreements.complete', $agreement))
        ->assertRedirect(route('agreements.index'));

    $data = agreementForm($property);

    $data['agreement_date'] = '2028-01-01';
    $data['start_date'] = '2028-01-01';
    $data['end_date'] = '2028-12-31';

    $this->post('/agreements', $data)
        ->assertRedirect(route('agreements.index'));

    $count = Agreement::where('property_id', $property->id)
        ->count();

    expect($count)->toBe(2);

    $this->assertDatabaseHas('properties', [
        'id' => $property->id,
        'status' => 'rented',
    ]);
});
