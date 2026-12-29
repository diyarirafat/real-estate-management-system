<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('branches', BranchController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('permission:branches.manage');

    Route::resource('customers', CustomerController::class)
        ->middleware('permission:customers.manage');

    Route::resource('users', UserController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->middleware('permission:users.manage');

    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
        ->middleware('permission:users.manage')
        ->name('users.status');

    Route::resource('properties', PropertyController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->middlewareFor(['index', 'show'], 'permission:properties.view')
        ->middlewareFor(['create', 'store'], 'permission:properties.create')
        ->middlewareFor(['edit', 'update'], 'permission:properties.edit')
        ->middlewareFor('destroy', 'permission:properties.delete');

    Route::inertia('dashboard', 'dashboard')
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/admin/check', function (): string {
        return 'Welcome! You have permission to manage users.';
    })->middleware('permission:users.manage')->name('admin.check');
});

require __DIR__.'/settings.php';
