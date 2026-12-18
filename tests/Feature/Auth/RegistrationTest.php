<?php

use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('registration screen is not accessible', function () {
    $response = get('/register');

    $response->assertNotFound();
});

test('new users cannot register publicly', function () {
    $response = post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertNotFound();

    assertGuest();

    assertDatabaseMissing('users', [
        'email' => 'test@example.com',
    ]);
});
