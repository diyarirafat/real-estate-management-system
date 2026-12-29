<?php

use App\Models\Branch;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Prepare the test database

beforeEach(function () {
    $this->seed([
        RoleSeeder::class,
        PermissionSeeder::class,
        BranchSeeder::class,
        RolePermissionSeeder::class,
        UserSeeder::class,
    ]);
});

// 1. Guest access

test('guests cannot access financial management', function () {
    $this->get('/transactions')
        ->assertRedirect('/login');

    $this->get('/transactions/create')
        ->assertRedirect('/login');

    $this->post('/transactions', [])
        ->assertRedirect('/login');
});

// 2. Authorized users can access financial pages

test('authorized users can access financial pages', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();

    $this->actingAs($user)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/index')
            ->has('transactions')
            ->has('totalIncome')
            ->has('totalExpenses')
            ->has('profit')
            ->where('canCreate', true)
        );

    $this->actingAs($user)
        ->get('/transactions/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/create')
            ->has('branches')
        );
})->with([
    'owner@example.com',
    'admin@example.com',
    'manager@example.com',
]);

// 3. Employee restrictions

test('employees cannot access financial management', function () {
    $employee = User::where('email', 'employee@example.com')
        ->firstOrFail();

    $this->actingAs($employee)
        ->get('/transactions')
        ->assertForbidden();

    $this->actingAs($employee)
        ->get('/transactions/create')
        ->assertForbidden();

    $this->actingAs($employee)
        ->post('/transactions', [
            'branch_id' => $employee->branch_id,
            'type' => 'income',
            'amount' => 1000,
            'description' => 'Unauthorized transaction',
            'transaction_date' => '2026-12-29',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('transactions', 0);
});

// 4. Record income

test('branch manager can record income', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $this->actingAs($manager)
        ->post('/transactions', [
            'branch_id' => $manager->branch_id,
            'type' => 'income',
            'amount' => 1500,
            'description' => 'Property sale commission',
            'transaction_date' => '2026-12-29',
        ])
        ->assertRedirect(route('transactions.index'));

    $this->assertDatabaseHas('transactions', [
        'branch_id' => $manager->branch_id,
        'type' => 'income',
        'amount' => 1500,
        'description' => 'Property sale commission',
    ]);
});

// 5. Record expenses

test('branch manager can record expenses', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $this->actingAs($manager)
        ->post('/transactions', [
            'branch_id' => $manager->branch_id,
            'type' => 'expense',
            'amount' => 500,
            'description' => 'Office rent',
            'transaction_date' => '2026-12-29',
        ])
        ->assertRedirect(route('transactions.index'));

    $this->assertDatabaseHas('transactions', [
        'branch_id' => $manager->branch_id,
        'type' => 'expense',
        'amount' => 500,
        'description' => 'Office rent',
    ]);
});

// 6. Branch restrictions

test('branch manager cannot record transactions in another branch', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $otherBranch = Branch::where('name', 'Branch 2')
        ->firstOrFail();

    $this->actingAs($manager)
        ->post('/transactions', [
            'branch_id' => $otherBranch->id,
            'type' => 'income',
            'amount' => 2000,
            'description' => 'Other branch income',
            'transaction_date' => '2026-12-29',
        ])
        ->assertSessionHasErrors('branch_id');

    $this->assertDatabaseCount('transactions', 0);
});

// 7. Branch manager can only select their own branch

test('branch manager only sees their assigned branch', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $this->actingAs($manager)
        ->get('/transactions/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/create')
            ->has('branches', 1)
            ->where('branches.0.id', $manager->branch_id)
        );
});

// 8. Owner and Admin can record transactions in any branch

test('owner and admin can record transactions in another branch', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();

    $branch = Branch::where('name', 'Branch 2')
        ->firstOrFail();

    $this->actingAs($user)
        ->post('/transactions', [
            'branch_id' => $branch->id,
            'type' => 'income',
            'amount' => 3000,
            'description' => 'Branch commission',
            'transaction_date' => '2026-12-29',
        ])
        ->assertRedirect(route('transactions.index'));

    $this->assertDatabaseHas('transactions', [
        'branch_id' => $branch->id,
        'type' => 'income',
        'amount' => 3000,
    ]);
})->with([
    'owner@example.com',
    'admin@example.com',
]);

// 9. Financial calculations

test('financial totals and profit are calculated correctly', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $transactions = [
        ['type' => 'income', 'amount' => 1500],
        ['type' => 'income', 'amount' => 400],
        ['type' => 'expense', 'amount' => 500],
        ['type' => 'expense', 'amount' => 100],
    ];

    foreach ($transactions as $data) {
        $transaction = new Transaction;

        $transaction->branch_id = $manager->branch_id;
        $transaction->type = $data['type'];
        $transaction->amount = $data['amount'];
        $transaction->description = 'Financial test';
        $transaction->transaction_date = '2026-12-29';

        $transaction->save();
    }

    $this->actingAs($manager)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/index')
            ->has('transactions', 4)
            ->where('totalIncome', '1900.00')
            ->where('totalExpenses', '600.00')
            ->where('profit', '1300.00')
        );
});

// 10. Negative profit

test('financial management displays negative profit correctly', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $this->actingAs($manager)
        ->post('/transactions', [
            'branch_id' => $manager->branch_id,
            'type' => 'expense',
            'amount' => 500,
            'description' => 'Office expenses',
            'transaction_date' => '2026-12-29',
        ])
        ->assertRedirect(route('transactions.index'));

    $this->actingAs($manager)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('totalIncome', '0.00')
            ->where('totalExpenses', '500.00')
            ->where('profit', '-500.00')
        );
});

// 11. Empty financial summary

test('empty financial management displays zero totals', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $this->actingAs($manager)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('transactions/index')
            ->has('transactions', 0)
            ->where('totalIncome', '0.00')
            ->where('totalExpenses', '0.00')
            ->where('profit', '0.00')
        );
});

// 12. Financial data isolation

test('branch manager cannot see another branch financial data', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $otherBranch = Branch::where('name', 'Branch 2')
        ->firstOrFail();

    $transaction = new Transaction;

    $transaction->branch_id = $otherBranch->id;
    $transaction->type = 'income';
    $transaction->amount = 9000;
    $transaction->description = 'Private branch income';
    $transaction->transaction_date = '2026-12-29';

    $transaction->save();

    $this->actingAs($manager)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 0)
            ->where('totalIncome', '0.00')
            ->where('totalExpenses', '0.00')
            ->where('profit', '0.00')
        );
});

// 13. Owner and Admin financial visibility

test('owner and admin can see financial data from all branches', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();

    $branches = Branch::orderBy('id')->take(2)->get();

    foreach ($branches as $branch) {
        $transaction = new Transaction;

        $transaction->branch_id = $branch->id;
        $transaction->type = 'income';
        $transaction->amount = 1000;
        $transaction->description = 'Branch income';
        $transaction->transaction_date = '2026-12-29';

        $transaction->save();
    }

    $this->actingAs($user)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('totalIncome', '2000.00')
            ->where('totalExpenses', '0.00')
            ->where('profit', '2000.00')
        );
})->with([
    'owner@example.com',
    'admin@example.com',
]);

// 14. Decimal calculations

test('financial calculations preserve decimal amounts', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    foreach (['0.10', '0.20'] as $amount) {
        $this->actingAs($manager)
            ->post('/transactions', [
                'branch_id' => $manager->branch_id,
                'type' => 'income',
                'amount' => $amount,
                'description' => 'Decimal income',
                'transaction_date' => '2026-12-29',
            ])
            ->assertRedirect(route('transactions.index'));
    }

    $this->actingAs($manager)
        ->get('/transactions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('totalIncome', '0.30')
            ->where('profit', '0.30')
        );
});

// 15. Required fields

test('transaction information is required', function () {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $this->actingAs($manager)
        ->post('/transactions', [])
        ->assertSessionHasErrors([
            'branch_id',
            'type',
            'amount',
            'description',
            'transaction_date',
        ]);

    $this->assertDatabaseCount('transactions', 0);
});

// 16. Invalid transaction information

test('invalid transaction information is rejected', function (string $field, mixed $value) {
    $manager = User::where('email', 'manager@example.com')
        ->firstOrFail();

    $data = [
        'branch_id' => $manager->branch_id,
        'type' => 'income',
        'amount' => 1000,
        'description' => 'Valid transaction',
        'transaction_date' => '2026-12-29',
    ];

    $data[$field] = $value;

    $this->actingAs($manager)
        ->post('/transactions', $data)
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('transactions', 0);
})->with([
    'negative amount' => ['amount', -100],
    'zero amount' => ['amount', 0],
    'invalid amount' => ['amount', 'abc'],
    'too many decimal places' => ['amount', '100.123'],
    'amount exceeds database limit' => ['amount', '10000000000000.00'],
    'invalid transaction type' => ['type', 'payment'],
    'invalid branch' => ['branch_id', 999999],
    'invalid date' => ['transaction_date', 'invalid-date'],
    'invalid calendar date' => ['transaction_date', '2026-02-30'],
    'long description' => ['description', str_repeat('A', 256)],
]);
