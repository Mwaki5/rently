<?php

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertStatus(200);
});

test('individuals can register and receive their own account', function () {
    $response = $this->post('/register', [
        'account_type' => 'individual',
        'name' => 'Amina Wanjiku',
        'email' => 'Amina@Example.com',
        'phone' => '+254 (712) 345-678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $account = Account::sole();

    expect($account->type)->toBe(AccountType::Individual)
        ->and($account->name)->toBe('Amina Wanjiku')
        ->and($account->currency)->toBe('KES')
        ->and($account->status)->toBe(AccountStatus::Active)
        ->and($account->approved_at)->not->toBeNull();

    $user = User::sole();

    expect($user->account_id)->toBe($account->id)
        ->and($user->name)->toBe('Amina Wanjiku')
        ->and($user->email)->toBe('amina@example.com')
        ->and($user->phone)->toBe('+254712345678')
        ->and($user->role)->toBe(UserRole::Owner);
});

test('organisations can register with an organisation name', function () {
    $this->post('/register', [
        'account_type' => 'organisation',
        'name' => 'Rently Holdings',
        'email' => 'owner@rently.test',
        'phone' => '0712345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $account = Account::sole();

    expect($account->type)->toBe(AccountType::Organisation)
        ->and($account->name)->toBe('Rently Holdings')
        ->and($account->users()->count())->toBe(1);
});

test('registration requires unique email and phone numbers', function () {
    User::factory()->create([
        'email' => 'taken@example.com',
        'phone' => '0712000000',
    ]);

    $response = $this->from('/register')->post('/register', [
        'account_type' => 'individual',
        'name' => 'Another Owner',
        'email' => 'taken@example.com',
        'phone' => '0712000000',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/register')
        ->assertSessionHasErrors(['email', 'phone']);

    expect(Account::count())->toBe(1);
});

test('registration rejects invalid phone numbers and weak passwords', function () {
    $response = $this->from('/register')->post('/register', [
        'account_type' => 'individual',
        'name' => 'Weak Owner',
        'email' => 'weak@example.com',
        'phone' => '123',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect('/register')
        ->assertSessionHasErrors(['phone', 'password']);

    expect(User::count())->toBe(0);
});

test('registration rejects invalid account types', function () {
    $this->from('/register')->post('/register', [
        'account_type' => 'landlord',
        'name' => 'Unknown Type',
        'email' => 'unknown@example.com',
        'phone' => '0712345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('account_type');

    expect(Account::count())->toBe(0);
});
