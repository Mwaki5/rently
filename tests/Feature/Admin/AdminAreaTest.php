<?php

use App\Enums\AccountStatus;
use App\Http\Middleware\PreventImpersonationWrites;
use App\Models\Account;
use App\Models\Impersonation;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Support\Tenancy;

/**
 * @return array{0: User, 1: Account}
 */
function adminTestContext(): array
{
    $admin = User::factory()->superAdmin()->create();

    return [$admin, Account::factory()->organisation()->create()];
}

test('guests are redirected to login from the admin area', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('admin.approvals.index'))->assertRedirect(route('login'));
    $this->get(route('admin.accounts.index'))->assertRedirect(route('login'));
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
});

test('owners and tenants cannot enter the admin area', function () {
    $owner = User::factory()->owner()->create();
    $tenant = User::factory()->for($owner->account)->tenant()->create();

    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($owner)
        ->get(route('admin.approvals.index'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($tenant)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($tenant)
        ->get(route('admin.approvals.index'))
        ->assertRedirect(route('profile.edit'));
});

test('a super admin sees platform totals across every account', function () {
    [$admin, $account] = adminTestContext();

    $property = Property::factory()->for($account)->create();
    $unit = Unit::factory()->forProperty($property)->create();

    Tenant::factory()->forUnit($unit)->create();
    Tenant::factory()->forUnit($unit)->ended()->create();

    Account::factory()->pending()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Platform overview')
        ->assertSee($account->name)
        ->assertViewHas('stats', fn (array $stats): bool => $stats['accounts'] === 2
            && $stats['pending_accounts'] === 1
            && $stats['active_tenants'] === 1
            && $stats['properties'] === 1
            && $stats['units'] === 1);
});

test('a super admin can list every account and inspect another portfolio', function () {
    [$admin, $account] = adminTestContext();

    $other = Account::factory()->organisation()->create(['name' => 'Other Portfolio']);

    $property = Property::factory()->for($other)->create(['name' => 'Riverside Court']);

    app(Tenancy::class)->runFor($other, function () use ($property): void {
        $unit = Unit::factory()->forProperty($property)->create();

        Tenant::factory()->forUnit($unit)->create(['name' => 'Alice Njoroge']);
    });

    $this->actingAs($admin)
        ->get(route('admin.accounts.index'))
        ->assertOk()
        ->assertSee($account->name)
        ->assertSee('Other Portfolio');

    $this->actingAs($admin)
        ->get(route('admin.accounts.show', $other))
        ->assertOk()
        ->assertSee('Other Portfolio')
        ->assertSee('Riverside Court')
        ->assertSee('Alice Njoroge');
});

test('account detail paginates users with navigation links', function () {
    [$admin, $account] = adminTestContext();

    User::factory()->for($account)->count(11)->sequence(
        fn ($sequence): array => [
            'name' => 'Account User '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
            'email' => 'account-user-'.($sequence->index + 1).'@example.test',
        ],
    )->create();

    $this->actingAs($admin)
        ->get(route('admin.accounts.show', $account))
        ->assertOk()
        ->assertSee('users_page=2')
        ->assertViewHas('users', fn ($users): bool => $users->count() === 10 && $users->total() === 11)
        ->assertViewHas('usersCount', 11);
});

test('the approvals page lists only pending owners with their contact details', function () {
    [$admin, $activeAccount] = adminTestContext();

    User::factory()->for($activeAccount)->owner()->create(['name' => 'Active Owner']);

    $suspendedAccount = Account::factory()->suspended()->create(['name' => 'Suspended Portfolio']);
    User::factory()->for($suspendedAccount)->owner()->create(['name' => 'Suspended Owner']);

    $pendingAccount = Account::factory()->pending()->create(['name' => 'Waiting Portfolio']);
    User::factory()->for($pendingAccount)->owner()->create([
        'name' => 'Pending Owner',
        'email' => 'pending@example.test',
        'phone' => '+254712000111',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.approvals.index'))
        ->assertOk()
        ->assertSee('Pending approvals')
        ->assertSee('Waiting Portfolio')
        ->assertSee('Pending Owner')
        ->assertSee('pending@example.test')
        ->assertSee('+254712000111')
        ->assertDontSee('Active Owner')
        ->assertDontSee('Suspended Owner')
        ->assertViewHas('accounts', fn ($accounts): bool => $accounts->total() === 1);
});

test('a super admin can approve a pending owner who can then sign in', function () {
    $admin = User::factory()->superAdmin()->create();
    $account = Account::factory()->pending()->create(['name' => 'Waiting Portfolio']);
    $owner = User::factory()->for($account)->owner()->create([
        'email' => 'new-owner@example.test',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.approvals.index'))
        ->assertOk()
        ->assertSee('Waiting Portfolio')
        ->assertSee('new-owner@example.test');

    $this->actingAs($admin)
        ->patch(route('admin.accounts.approve', $account))
        ->assertRedirect(route('admin.accounts.show', $account))
        ->assertSessionHas('success', 'Account approved.');

    expect($account->refresh()->status)->toBe(AccountStatus::Active)
        ->and($account->approved_at)->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.approvals.index'))
        ->assertOk()
        ->assertDontSee('Waiting Portfolio');

    $this->post('/logout');

    $this->post('/login', [
        'login' => 'new-owner@example.test',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($owner);
    $this->get(route('dashboard'))->assertOk();
});

test('a super admin can approve, suspend and reactivate an account', function () {
    [$admin, $account] = adminTestContext();

    $account->update(['status' => AccountStatus::Pending, 'approved_at' => null]);

    $this->actingAs($admin)
        ->patch(route('admin.accounts.approve', $account))
        ->assertRedirect(route('admin.accounts.show', $account));

    expect($account->refresh()->status)->toBe(AccountStatus::Active)
        ->and($account->approved_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('admin.accounts.suspend', $account))
        ->assertRedirect(route('admin.accounts.show', $account));

    expect($account->refresh()->status)->toBe(AccountStatus::Suspended);

    $this->actingAs($admin)
        ->patch(route('admin.accounts.reactivate', $account))
        ->assertRedirect(route('admin.accounts.show', $account));

    expect($account->refresh()->status)->toBe(AccountStatus::Active);
});

test('a super admin can screen every user on the platform', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create(['name' => 'Demo Owner']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($admin->name)
        ->assertSee('Demo Owner')
        ->assertSee('Platform')
        ->assertSee($account->name);
});

test('a super admin can search users by name, email, phone or account', function () {
    [$admin, $account] = adminTestContext();
    $account->update(['name' => 'Searchable Holdings']);

    $owner = User::factory()->for($account)->owner()->create([
        'name' => 'Morgan Searchable',
        'email' => 'morgan@example.test',
        'phone' => '+254700001234',
    ]);

    $otherAccount = Account::factory()->create(['name' => 'Quiet Portfolio']);
    $other = User::factory()->for($otherAccount)->tenant()->create(['name' => 'Alex Other']);

    foreach (['morgan searchable', 'MORGAN@EXAMPLE.TEST', '+254700001234', 'searchable holdings'] as $term) {
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => $term]))
            ->assertOk()
            ->assertSee($owner->name)
            ->assertDontSee($other->name)
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1
                && $users->pluck('id')->all() === [$owner->id]);
    }

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['q' => 'no such user']))
        ->assertOk()
        ->assertSee('No users match your search')
        ->assertDontSee($owner->name)
        ->assertDontSee($other->name)
        ->assertViewHas('users', fn ($users): bool => $users->total() === 0);
});

test('a super admin can impersonate an owner and return to admin', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.impersonate', $owner))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($owner);

    $impersonation = Impersonation::sole();

    expect($impersonation->admin_id)->toBe($admin->id)
        ->and($impersonation->target_user_id)->toBe($owner->id)
        ->and($impersonation->ended_at)->toBeNull();

    $this->actingAs($owner)
        ->withSession([
            'impersonator_id' => $admin->id,
            'impersonation_id' => $impersonation->id,
        ])
        ->delete(route('impersonation.destroy'))
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);

    expect($impersonation->refresh()->ended_at)->not->toBeNull();
});

test('an impersonated user cannot use the admin tools', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();

    $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id])
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id])
        ->post(route('admin.users.impersonate', $owner))
        ->assertRedirect(route('dashboard'));
});

test('super admins cannot be impersonated', function () {
    [$admin, $account] = adminTestContext();

    $otherAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.impersonate', $otherAdmin))
        ->assertForbidden();

    expect(Impersonation::count())->toBe(0);
});

test('an owner cannot impersonate another user', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();
    $victim = User::factory()->for($account)->tenant()->create();

    $this->actingAs($owner)
        ->post(route('admin.users.impersonate', $victim))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($owner);
    expect(Impersonation::count())->toBe(0);
});

test('an impersonated user cannot perform write requests', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();
    $property = Property::factory()->for($account)->create(['name' => 'Existing Court']);

    $asImpersonatedOwner = fn () => $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id]);

    $asImpersonatedOwner()
        ->from(route('dashboard'))
        ->post(route('properties.store'), ['name' => 'Should Not Exist'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE)
        ->assertSessionDoesntHaveErrors();

    $asImpersonatedOwner()
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Changed Name',
            'email' => $owner->email,
            'phone' => $owner->phone,
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE)
        ->assertSessionDoesntHaveErrors();

    $asImpersonatedOwner()
        ->from(route('properties.show', $property))
        ->delete(route('properties.destroy', $property))
        ->assertRedirect(route('properties.show', $property))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    expect(Property::withoutGlobalScopes()->where('name', 'Should Not Exist')->exists())->toBeFalse()
        ->and(Property::withoutGlobalScopes()->whereKey($property->id)->exists())->toBeTrue()
        ->and($owner->refresh()->name)->not->toBe('Changed Name');
});

test('impersonated sessions cannot open create or edit pages', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();

    $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id])
        ->get(route('properties.create'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Impersonation is read-only')
        ->assertDontSee('Update Password')
        ->assertDontSee('Delete Account');
});

test('impersonated pages hide write controls while still showing data', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();
    $property = Property::factory()->for($account)->create(['name' => 'Existing Court']);
    $unit = Unit::factory()->forProperty($property)->create(['name' => 'Unit A1']);

    $asImpersonatedOwner = fn () => $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id]);

    $asImpersonatedOwner()
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Impersonation is read-only')
        ->assertDontSee('Add property')
        ->assertDontSee('property-create');

    $asImpersonatedOwner()
        ->get(route('properties.index'))
        ->assertOk()
        ->assertSee($property->name)
        ->assertDontSee('Add property')
        ->assertDontSee('property-create')
        ->assertDontSee('property-edit-'.$property->id)
        ->assertDontSee('property-delete-'.$property->id);

    $asImpersonatedOwner()
        ->get(route('properties.show', $property))
        ->assertOk()
        ->assertSee($unit->name)
        ->assertDontSee('Add unit')
        ->assertDontSee('unit-edit-'.$unit->id)
        ->assertDontSee('unit-delete-'.$unit->id);
});

test('impersonated billing pages hide write controls while still showing data', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();
    $property = Property::factory()->for($account)->create(['name' => 'Existing Court']);
    $unitType = UnitType::factory()->forAccount($account)->create(['name' => 'One Bedroom']);
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->create(['name' => 'Unit B2']);
    $tenant = Tenant::factory()->forUnit($unit)->create(['name' => 'Readonly Tenant']);
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create();
    $invoice = Invoice::factory()->forLease($lease)->create(['number' => 'INV-READONLY-1']);
    $payment = Payment::factory()->forInvoice($invoice)->create(['number' => 'RCT-READONLY-1']);

    $asImpersonatedOwner = fn () => $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id]);

    $asImpersonatedOwner()
        ->get(route('unit-types.index'))
        ->assertOk()
        ->assertSee($unitType->name)
        ->assertDontSee('Add unit type')
        ->assertDontSee('unit-type-edit-'.$unitType->id)
        ->assertDontSee('unit-type-delete-'.$unitType->id);

    $asImpersonatedOwner()
        ->get(route('units.index'))
        ->assertOk()
        ->assertSee($unit->name)
        ->assertDontSee('Add unit')
        ->assertDontSee('unit-edit-'.$unit->id)
        ->assertDontSee('unit-delete-'.$unit->id);

    $asImpersonatedOwner()
        ->get(route('tenants.index'))
        ->assertOk()
        ->assertSee($tenant->name)
        ->assertDontSee('Add tenant')
        ->assertDontSee('tenant-edit-'.$tenant->id)
        ->assertDontSee('tenant-end-'.$tenant->id)
        ->assertDontSee('tenant-delete-'.$tenant->id);

    $asImpersonatedOwner()
        ->get(route('leases.index'))
        ->assertOk()
        ->assertSee($tenant->name)
        ->assertDontSee('Lease a unit');

    $asImpersonatedOwner()
        ->get(route('leases.show', $lease))
        ->assertOk()
        ->assertSee($tenant->name)
        ->assertDontSee('Edit terms')
        ->assertDontSee('Issue rent invoice')
        ->assertDontSee('End lease')
        ->assertDontSee('lease-terms')
        ->assertDontSee('lease-end');

    $asImpersonatedOwner()
        ->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee($invoice->number)
        ->assertDontSee('Record payment')
        ->assertDontSee('invoice-payment')
        ->assertDontSee('invoice-void')
        ->assertDontSee('payment-void-'.$payment->id);

    $asImpersonatedOwner()
        ->get(route('payments.index'))
        ->assertOk()
        ->assertSee($payment->number)
        ->assertDontSee('Record payment')
        ->assertDontSee('payment-create');
});

test('an impersonated user can still return to admin and log out', function () {
    [$admin, $account] = adminTestContext();

    $owner = User::factory()->for($account)->owner()->create();

    $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id])
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});
