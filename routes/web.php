<?php

use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('properties', PropertyController::class)
        ->only(['index', 'show'])
        ->middleware('permission:properties.view');

    Route::inertia('dashboard', 'dashboard')
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/admin/check', function (): string {
        return 'Welcome! You have permission to manage users.';
    })->middleware('permission:users.manage')->name('admin.check');
});

require __DIR__.'/settings.php';
