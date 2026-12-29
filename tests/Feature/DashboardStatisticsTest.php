<?php

use App\Models\Agreement;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Property;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    /** @var TestCase $this */
    $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class, BranchSeeder::class]);
});

function dashboardStatsUser(string $role, ?int $branchId = null): User
{
    return User::factory()->create([
        'role_id' => Role::where('name', $role)->firstOrFail()->id,
        'branch_id' => $branchId,
        'email_verified_at' => now(),
        'is_active' => true,
    ]);
}

test('dashboard scopes records by branch and shares customers', function (
    string $role, bool $assigned, int $total, int $available, int $agreements, ?float $income
) {
    /** @var TestCase $this */
    $branches = Branch::query()->orderBy('id')->limit(2)->get();
    expect($branches)->toHaveCount(2);
    $user = dashboardStatsUser($role, $assigned ? $branches->firstOrFail()->id : null);
    $creator = dashboardStatsUser('Owner');

    foreach ($branches as $i => $branch) {
        $customer = Customer::query()->forceCreate([
            'name' => 'Customer '.$i,
            'phone' => '0750000000'.$i,
            'address' => 'Erbil',
        ]);
        $property = Property::query()->forceCreate([
            'branch_id' => $branch->id,
            'title' => 'Office property '.$i,
            'type' => 'apartment',
            'purpose' => 'sale',
            'address' => 'Erbil',
            'area' => 100,
            'price' => 50000,
            'status' => $i === 0 ? 'available' : 'sold',
        ]);

        if ($i === 1) {
            Agreement::query()->forceCreate([
                'property_id' => $property->id,
                'customer_id' => $customer->id,
                'user_id' => $creator->id,
                'type' => 'sale',
                'amount' => 50000,
                'agreement_date' => '2026-12-01',
                'status' => 'completed',
            ]);
        }

        foreach (['income' => $i === 0 ? '10.25' : '100.00', 'expense' => '20.50'] as $type => $amount) {
            Transaction::query()->forceCreate([
                'branch_id' => $branch->id,
                'type' => $type,
                'amount' => $amount,
                'description' => 'Dashboard test',
                'transaction_date' => '2026-12-01',
            ]);
        }
    }

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->where('stats.properties', $total)
        ->where('stats.available', $available)
        ->where('stats.agreements', $agreements)
        ->where('stats.customers', 2)
    );

    if ($income === null) {
        $response->assertInertia(fn (Assert $page) => $page
            ->missing('stats.income')->missing('stats.expenses')->missing('stats.profit')
        );

        return;
    }

    $expenses = $total * 20.50;
    $response->assertInertia(fn (Assert $page) => $page
        ->has('stats.income')->has('stats.expenses')->has('stats.profit')
    );
    expect((float) $response->inertiaProps('stats.income'))->toBe($income)
        ->and((float) $response->inertiaProps('stats.expenses'))->toBe($expenses)
        ->and((float) $response->inertiaProps('stats.profit'))->toBe($income - $expenses);
})->with([
    'owner' => ['Owner', false, 2, 1, 1, 110.25],
    'admin' => ['Admin', false, 2, 1, 1, 110.25],
    'manager with a loss' => ['Branch Manager', true, 1, 1, 0, 10.25],
    'unassigned manager' => ['Branch Manager', false, 0, 0, 0, 0.0],
    'employee' => ['Employee', true, 1, 1, 0, null],
    'unassigned employee' => ['Employee', false, 0, 0, 0, null],
]);

test('dashboard omits statistics without their permissions', function () {
    /** @var TestCase $this */
    $user = dashboardStatsUser('Admin');
    $user->role()->firstOrFail()->permissions()->sync([
        Permission::where('name', 'dashboard.view')->firstOrFail()->id,
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('stats', []));
});

test('dashboard agreement visibility matches the agreement index', function (string $permission, bool $visible) {
    /** @var TestCase $this */
    $user = dashboardStatsUser('Admin');
    $user->role()->firstOrFail()->permissions()->sync(
        Permission::whereIn('name', ['dashboard.view', $permission])->pluck('id')->all()
    );

    if (! $visible) {
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->missing('stats.agreements'));

        return;
    }

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.agreements', 0)
            ->missing('stats.properties')
        );
})->with([['agreements.manage', false], ['agreements.create', true]]);

test('dashboard requires dashboard view permission', function () {
    /** @var TestCase $this */
    $user = dashboardStatsUser('Employee');
    $user->role()->firstOrFail()->permissions()->detach();

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});
