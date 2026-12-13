<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $this->get('/login')->assertStatus(200);
});

test('users can authenticate with their email address', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'login' => strtoupper($user->email),
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can authenticate with their phone number', function () {
    $user = User::factory()->create([
        'phone' => '+254712345678',
    ]);

    $response = $this->post('/login', [
        'login' => '+254 (712) 345-678',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with an invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'login' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can not authenticate with an unknown login identifier', function () {
    $this->post('/login', [
        'login' => 'unknown@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('login requires an identifier and password', function () {
    $this->post('/login', [
        'login' => '',
        'password' => '',
    ])->assertSessionHasErrors(['login', 'password']);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
