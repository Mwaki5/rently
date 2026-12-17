<?php

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Models\Account;
use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertStatus(200);
});

test('individuals can register and receive a pending account', function () {
    $response = $this->post('/register', [
        'account_type' => 'individual',
        'name' => 'Amina Wanjiku',
        'email' => 'Amina@Example.com',
        'phone' => '+254 (712) 345-678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your account has been created and is awaiting approval by a platform administrator. You can sign in once it is approved.');

    $this->assertGuest();

    $account = Account::sole();

    expect($account->type)->toBe(AccountType::Individual)
        ->and($account->name)->toBe('Amina Wanjiku')
        ->and($account->currency)->toBe('KES')
        ->and($account->status)->toBe(AccountStatus::Pending)
        ->and($account->approved_at)->toBeNull();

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
    ])->assertRedirect(route('login'));

    $this->assertGuest();

    $account = Account::sole();

    expect($account->type)->toBe(AccountType::Organisation)
        ->and($account->name)->toBe('Rently Holdings')
        ->and($account->status)->toBe(AccountStatus::Pending)
        ->and($account->approved_at)->toBeNull()
        ->and($account->users()->count())->toBe(1);
});

test('pending owners cannot sign in until a super admin approves their account', function () {
    $this->post('/register', [
        'account_type' => 'individual',
        'name' => 'Amina Wanjiku',
        'email' => 'amina@example.com',
        'phone' => '0712345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('login'));

    $user = User::sole();
    $account = Account::sole();

    $this->post('/login', [
        'login' => $user->email,
        'password' => 'password123',
    ])->assertSessionHasErrors([
        'login' => 'Your account is awaiting approval by a platform administrator.',
    ]);

    $this->assertGuest();

    $account->update([
        'status' => AccountStatus::Active,
        'approved_at' => now(),
    ]);

    $this->post('/login', [
        'login' => $user->email,
        'password' => 'password123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('existing sessions for a pending account are ended on the next request', function () {
    $account = Account::factory()->pending()->create();
    $user = User::factory()->for($account)->owner()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'login' => 'Your account is awaiting approval by a platform administrator.',
        ]);

    $this->assertGuest();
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
