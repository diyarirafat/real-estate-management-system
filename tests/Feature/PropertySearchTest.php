<?php

use App\Models\Branch;
use App\Models\Property;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed();

    $employee = User::where('email', 'employee@example.com')
        ->firstOrFail();

    $this->actingAs($employee);

    // Property in the employee's branch

    $property = new Property;

    $property->branch_id = $employee->branch_id;
    $property->title = 'Cedar Residence';
    $property->address = '17 Orchard Road';
    $property->type = 'house';
    $property->purpose = 'sale';
    $property->status = 'available';
    $property->area = 175;
    $property->price = 250000;
    $property->description = 'Garden and garage';

    $property->save();

    // Property in another branch

    $other = new Property;

    $other->branch_id = Branch::where('name', 'Branch 2')
        ->firstOrFail()->id;

    $other->title = 'Private listing';
    $other->address = 'Cedar House, Orchard Road';
    $other->type = 'house';
    $other->purpose = 'sale';
    $other->status = 'available';
    $other->area = 200;
    $other->price = 300000;

    $other->save();
});

// 1. Search by title and address

test('property search respects branch access for both fields', function (string $term) {
    /** @var TestCase $this */
    $this->get(route('properties.index', [
        'search' => $term,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('properties/index')
            ->where('filters.search', $term)
            ->has('properties', 1)
            ->where('properties.0.title', 'Cedar Residence'));

})->with(['Cedar', 'Orchard']);

// 2. Combined filters

test('property filters combine with the search term', function () {
    /** @var TestCase $this */
    $filters = [
        'search' => 'Cedar',
        'type' => 'house',
        'purpose' => 'sale',
        'status' => 'available',
    ];

    $this->getJson(route('properties.index', $filters))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.title', 'Cedar Residence');

    $filters['type'] = 'land';

    $this->getJson(route('properties.index', $filters))
        ->assertOk()
        ->assertExactJson([]);

    $filters['type'] = 'house';
    $filters['purpose'] = 'rent';

    $this->getJson(route('properties.index', $filters))
        ->assertOk()
        ->assertExactJson([]);

    $filters['purpose'] = 'sale';
    $filters['status'] = 'sold';

    $this->getJson(route('properties.index', $filters))
        ->assertOk()
        ->assertExactJson([]);
});

// 3. Search without results

test('a search with no matches shows an empty list', function () {
    /** @var TestCase $this */
    $this->get(route('properties.index', [
        'search' => 'NoSuchListing987',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('properties/index')
            ->has('properties', 0));
});

// 4. Property details

test('property details display complete information', function () {
    /** @var TestCase $this */
    $property = Property::where('title', 'Cedar Residence')
        ->firstOrFail();

    $this->get(route('properties.show', $property))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('properties/show')
            ->where('property.title', 'Cedar Residence')
            ->where('property.address', '17 Orchard Road')
            ->where('property.description', 'Garden and garage')
            ->where('property.type', 'house')
            ->where('property.purpose', 'sale')
            ->where('property.status', 'available')
            ->where('branchName', 'Branch 1'));
});

// 5. Preserve previous JSON response

test('property details preserve the existing JSON response', function () {
    /** @var TestCase $this */
    $property = Property::where('title', 'Cedar Residence')
        ->firstOrFail();

    $this->getJson(route('properties.show', $property))
        ->assertOk()
        ->assertExactJson([
            'id' => $property->id,
            'title' => $property->title,
            'branch_id' => $property->branch_id,
        ]);
});

// 6. Prevent access to another branch

test('employee cannot open property details from another branch', function () {
    /** @var TestCase $this */
    $property = Property::where('title', 'Private listing')
        ->firstOrFail();

    $this->get(route('properties.show', $property))
        ->assertForbidden();
});
