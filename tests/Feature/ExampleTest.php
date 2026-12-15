<?php

use App\Models\User;

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

it('shows the guest call to action on the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Every unit, every invoice,')
        ->assertSee('Create an account')
        ->assertSee(route('register'), false)
        ->assertSee(route('login'), false);
});

it('points signed in users at their dashboard instead of registration', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Open your dashboard')
        ->assertSee(route('dashboard'), false)
        ->assertDontSee('Create an account');
});
