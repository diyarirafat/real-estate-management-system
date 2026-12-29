<?php

use App\Http\Controllers\AgreementController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    // Branch Management

    Route::resource('branches', BranchController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('permission:branches.manage');

    // Customer Management

    Route::resource('customers', CustomerController::class)
        ->middleware('permission:customers.manage');

    // User Management

    Route::resource('users', UserController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('permission:users.manage');

    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
        ->middleware('permission:users.manage')
        ->name('users.status');

    // Role and Permission Management

    Route::resource('roles', RoleController::class)
        ->only(['index', 'update'])
        ->middleware('permission:roles.manage');

    // Property Management

    Route::resource('properties', PropertyController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->middlewareFor(['index', 'show'], 'permission:properties.view')
        ->middlewareFor(['create', 'store'], 'permission:properties.create')
        ->middlewareFor(['edit', 'update'], 'permission:properties.edit')
        ->middlewareFor('destroy', 'permission:properties.delete');

    // Agreement Management

    Route::resource('agreements', AgreementController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update'])
        ->middlewareFor(['index', 'show', 'create', 'store'], 'permission:agreements.create')
        ->middlewareFor(['edit', 'update'], 'permission:agreements.manage');

    // Cancel Agreement

    Route::patch('agreements/{agreement}/cancel', [AgreementController::class, 'cancel'])
        ->middleware('permission:agreements.manage')
        ->name('agreements.cancel');

    // Complete Agreement

    Route::patch('agreements/{agreement}/complete', [AgreementController::class, 'complete'])
        ->middleware('permission:agreements.manage')
        ->name('agreements.complete');

    // Financial Management

    Route::resource('transactions', TransactionController::class)
        ->only(['index', 'create', 'store'])
        ->middlewareFor('index', 'permission:finance.view')
        ->middlewareFor(['create', 'store'], 'permission:finance.manage');

    // Dashboard

    Route::get('dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Admin Permission Check

    Route::get('/admin/check', function (): string {
        return 'Welcome! You have permission to manage users.';
    })->middleware('permission:users.manage')->name('admin.check');
});

require __DIR__.'/settings.php';
