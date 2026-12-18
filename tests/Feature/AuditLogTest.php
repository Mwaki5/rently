<?php

use App\Enums\AuditAction;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\InvoiceLedger;
use App\Support\Tenancy;

/**
 * @return array{0: User, 1: Account}
 */
function auditOwnerContext(): array
{
    $account = Account::factory()->create();
    $owner = User::factory()->for($account)->owner()->create();

    return [$owner, $account];
}

/**
 * @return array{0: User, 1: Account, 2: Property, 3: Unit}
 */
function auditLeaseSetup(): array
{
    [$owner, $account] = auditOwnerContext();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create([
        'monthly_rent' => 30000,
    ]);
    $unit = Unit::factory()->ofType($unitType)->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Vacant,
    ]);

    return [$owner, $account, $property, $unit];
}

/**
 * @return array{0: User, 1: Account, 2: Lease, 3: Invoice}
 */
function auditBillingContext(): array
{
    [$owner, $account] = auditOwnerContext();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create([
        'monthly_rent' => 30000,
    ]);
    $unit = Unit::factory()->ofType($unitType)->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Occupied,
    ]);
    $tenant = Tenant::factory()->forUnit($unit)->create(['name' => 'Grace Mwangi']);
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create([
        'monthly_rent' => 30000,
        'deposit_amount' => 0,
    ]);
    $invoice = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'total_amount' => 30000,
    ]);

    return [$owner, $account, $lease, $invoice];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function auditPaymentAttributes(array $overrides = []): array
{
    return [
        'amount' => 30000,
        'paid_on' => today()->toDateString(),
        'method' => PaymentMethod::Mpesa->value,
        'reference' => 'MPESA-AUDIT',
        ...$overrides,
    ];
}

test('guests and tenants are kept out and owners see an empty read-only audit page', function () {
    $this->get(route('audit-logs.index'))->assertRedirect(route('login'));

    $tenant = User::factory()->tenant()->create();

    $this->actingAs($tenant)
        ->get(route('audit-logs.index'))
        ->assertRedirect(route('profile.edit'));

    [$owner] = auditOwnerContext();

    $this->actingAs($owner)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('Audit log')
        ->assertSee('No activity yet');

    $this->actingAs($owner)
        ->post(route('audit-logs.index'))
        ->assertStatus(405);

    expect(Activity::count())->toBe(0);
});

test('portfolio changes are logged for the owning account with the acting owner', function () {
    [$owner, $account] = auditOwnerContext();

    $this->actingAs($owner)
        ->post(route('properties.store'), ['name' => 'Mine Tower'])
        ->assertRedirect();

    $property = $account->properties()->where('name', 'Mine Tower')->sole();

    $this->actingAs($owner)
        ->patch(route('properties.update', $property), [
            'name' => 'Renamed Tower',
            'address_line' => $property->address_line,
            'city' => $property->city,
        ])
        ->assertRedirect(route('properties.show', $property));

    $this->actingAs($owner)
        ->post(route('unit-types.store'), [
            'name' => 'Bedsitter',
            'monthly_rent' => 25000,
            'deposit_amount' => '',
        ])
        ->assertRedirect(route('unit-types.index'));

    $unitType = $account->unitTypes()->where('name', 'Bedsitter')->sole();

    $this->actingAs($owner)
        ->patch(route('unit-types.update', $unitType), [
            'name' => 'Bedsitter Plus',
            'monthly_rent' => 27500,
            'deposit_amount' => 0,
        ])
        ->assertRedirect(route('unit-types.index'));

    $this->actingAs($owner)
        ->post(route('properties.units.store', $property), [
            'name' => 'A1',
            'unit_type_id' => $unitType->id,
        ])
        ->assertRedirect(route('properties.show', $property));

    $unit = $property->units()->where('name', 'A1')->sole();

    $this->actingAs($owner)
        ->patch(route('properties.units.update', [$property, $unit]), [
            'name' => 'A1',
            'unit_type_id' => $unitType->id,
            'status' => UnitStatus::Occupied->value,
        ])
        ->assertRedirect(route('properties.show', $property));

    $this->actingAs($owner)
        ->delete(route('properties.units.destroy', [$property, $unit]))
        ->assertRedirect(route('properties.show', $property));

    $unusedType = UnitType::factory()->forAccount($account)->create(['name' => 'Unused Type']);

    $this->actingAs($owner)
        ->delete(route('unit-types.destroy', $unusedType))
        ->assertRedirect(route('unit-types.index'));

    $this->actingAs($owner)
        ->delete(route('properties.destroy', $property))
        ->assertRedirect(route('properties.index'));

    $activities = Activity::query()->orderBy('id')->get();

    expect($activities->pluck('event')->all())->toBe([
        AuditAction::PropertyCreated->value,
        AuditAction::PropertyUpdated->value,
        AuditAction::UnitTypeCreated->value,
        AuditAction::UnitTypeUpdated->value,
        AuditAction::UnitCreated->value,
        AuditAction::UnitUpdated->value,
        AuditAction::UnitDeleted->value,
        AuditAction::UnitTypeDeleted->value,
        AuditAction::PropertyDeleted->value,
    ])
        ->and($activities->every(fn (Activity $activity): bool => $activity->account_id === $account->id
            && $activity->log_name === 'account'
            && $activity->causer_id === $owner->id
            && $activity->getProperty('actor_name') === $owner->name
            && $activity->getProperty('actor_role') === 'Owner'))->toBeTrue();

    $this->actingAs($owner)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('Created property Mine Tower')
        ->assertSee('Deleted property Renamed Tower');
});

test('adding a tenant logs the tenant and each issued invoice while ending logs one event', function () {
    [$owner, $account, $property, $unit] = auditLeaseSetup();

    $this->actingAs($owner)
        ->post(route('tenants.store'), [
            'name' => 'Grace Mwangi',
            'phone' => '0712345678',
            'unit_id' => $unit->id,
            'move_in_date' => '2026-01-15',
            'deposit_amount' => 50000,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tenants.index'));

    $tenant = $account->tenants()->sole();
    $lease = $account->leases()->sole();
    $invoices = $lease->invoices()->orderBy('id')->get();

    $activities = Activity::query()->orderBy('id')->get();

    expect($activities->pluck('event')->all())->toBe([
        AuditAction::InvoiceIssued->value,
        AuditAction::InvoiceIssued->value,
        AuditAction::TenantCreated->value,
    ])
        ->and($activities[0]->description)->toContain($invoices[0]->number)
        ->and($activities[1]->description)->toContain($invoices[1]->number)
        ->and($activities->every(fn (Activity $activity): bool => $activity->account_id === $account->id))->toBeTrue();

    $this->actingAs($owner)
        ->patch(route('tenants.update', $tenant), [
            'name' => 'Grace Wanjiku',
            'phone' => '0712345678',
            'unit_id' => $unit->id,
            'move_in_date' => '2026-01-15',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tenants.index'));

    expect(Activity::query()->latest('id')->firstOrFail()->event)->toBe(AuditAction::TenantUpdated->value)
        ->and(Activity::count())->toBe(4);

    $this->actingAs($owner)
        ->patch(route('tenants.end', $tenant), [
            'move_out_date' => '2026-02-15',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('tenants.index'));

    $ended = Activity::query()->latest('id')->firstOrFail();

    expect(Activity::count())->toBe(5)
        ->and($ended->event)->toBe(AuditAction::TenancyEnded->value)
        ->and($ended->getProperty('move_out_date'))->toBe('2026-02-15');

    $this->actingAs($owner)
        ->post(route('tenants.store'), [
            'name' => 'No Unit Tenant',
            'phone' => '0722334455',
            'move_in_date' => '2026-02-01',
        ])
        ->assertRedirect(route('tenants.index'));

    $noUnitTenant = $account->tenants()->where('name', 'No Unit Tenant')->sole();

    $this->actingAs($owner)
        ->delete(route('tenants.destroy', $noUnitTenant))
        ->assertRedirect(route('tenants.index'));

    expect(Activity::query()->orderByDesc('id')->firstOrFail()->event)->toBe(AuditAction::TenantDeleted->value);
});

test('billing actions are logged without internal recalculation entries or payment references', function () {
    [$owner, $account, $lease, $invoice] = auditBillingContext();

    $this->actingAs($owner)
        ->patch(route('leases.update', $lease), [
            'monthly_rent' => 32000,
            'deposit_amount' => 0,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('leases.show', $lease));

    expect(Activity::sole()->event)->toBe(AuditAction::LeaseUpdated->value);

    $this->actingAs($owner)
        ->post(route('invoices.payments.store', $invoice), [
            'amount' => 10000,
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Mpesa->value,
            'reference' => 'SECRET-REF-123',
        ])
        ->assertRedirect(route('invoices.show', $invoice));

    $payment = $invoice->payments()->sole();

    $this->actingAs($owner)
        ->patch(route('payments.void', $payment), ['reason' => 'Incorrect entry'])
        ->assertRedirect(route('invoices.show', $invoice));

    $this->actingAs($owner)
        ->patch(route('invoices.void', $invoice), ['reason' => 'Wrong unit'])
        ->assertRedirect(route('invoices.show', $invoice));

    $activities = Activity::query()->orderBy('id')->get();

    expect($activities->pluck('event')->all())->toBe([
        AuditAction::LeaseUpdated->value,
        AuditAction::PaymentRecorded->value,
        AuditAction::PaymentVoided->value,
        AuditAction::InvoiceVoided->value,
    ])
        ->and($activities->every(fn (Activity $activity): bool => $activity->account_id === $account->id))->toBeTrue();

    $recorded = $activities->firstWhere('event', AuditAction::PaymentRecorded->value);

    expect(json_encode($recorded->properties))->not->toContain('SECRET-REF-123')
        ->and($recorded->getProperty('payment'))->toBe($payment->number)
        ->and($recorded->getProperty('invoice'))->toBe($invoice->number);
});

test('settled and failed collections are logged without provider payloads', function () {
    [$owner, $account, $lease, $invoice] = auditBillingContext();
    $this->actingAs($owner);

    $ledger = app(InvoiceLedger::class);
    $tenancy = app(Tenancy::class);

    $failed = $tenancy->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        auditPaymentAttributes(['amount' => 10000]),
        PaymentChannel::Mpesa,
        'daraja',
        'ws_CO_FAIL_123',
        ['provider_secret' => 'SECRET-PAYLOAD'],
    ));

    expect(Activity::count())->toBe(0);

    $tenancy->runFor($account, fn (): Payment => $ledger->fail($failed, 'Insufficient funds.', [
        'provider_secret' => 'SECRET-PAYLOAD',
    ]));

    $settled = $tenancy->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        auditPaymentAttributes(),
        PaymentChannel::Mpesa,
        'daraja',
        'ws_CO_OK_456',
        ['provider_secret' => 'SECRET-PAYLOAD'],
    ));

    expect(Activity::count())->toBe(1);

    $tenancy->runFor($account, fn (): Payment => $ledger->settle($settled, 'ws_CO_OK_456', [
        'provider_secret' => 'SECRET-PAYLOAD',
    ]));

    $activities = Activity::query()->orderBy('id')->get();

    expect($activities->pluck('event')->all())->toBe([
        AuditAction::PaymentFailed->value,
        AuditAction::PaymentSettled->value,
    ])
        ->and(json_encode($activities->pluck('properties')->all()))->not->toContain('SECRET-PAYLOAD')
        ->and($activities->every(fn (Activity $activity): bool => $activity->account_id === $account->id
            && $activity->getProperty('actor_name') === $owner->name))->toBeTrue();

    expect($activities[0]->getProperty('reason'))->toBe('Insufficient funds.');
});

test('lease term updates and deposit refunds are logged as single account events', function () {
    [$owner, $account, $property, $unit] = auditLeaseSetup();

    $this->actingAs($owner)
        ->post(route('tenants.store'), [
            'name' => 'Grace Mwangi',
            'phone' => '0712345678',
            'unit_id' => $unit->id,
            'move_in_date' => '2026-01-15',
            'deposit_amount' => 50000,
        ])
        ->assertSessionHasNoErrors();

    $lease = $account->leases()->sole();
    $initialCount = Activity::count();

    $this->actingAs($owner)
        ->patch(route('leases.update', $lease), [
            'monthly_rent' => 32000,
            'deposit_amount' => 50000,
        ])
        ->assertSessionHasNoErrors();

    expect(Activity::count())->toBe($initialCount + 1);

    $updated = Activity::query()->latest('id')->firstOrFail();

    expect($updated->event)->toBe(AuditAction::LeaseUpdated->value)
        ->and((float) $updated->getProperty('monthly_rent'))->toBe(32000.0)
        ->and((float) $updated->getProperty('deposit_amount'))->toBe(50000.0);

    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($owner)
        ->post(route('invoices.payments.store', $depositInvoice), [
            'amount' => 50000,
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Mpesa->value,
        ])
        ->assertRedirect(route('invoices.show', $depositInvoice));

    $this->actingAs($owner)
        ->patch(route('leases.end', $lease), [
            'move_out_date' => today()->toDateString(),
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)
        ->patch(route('leases.refund', $lease), [
            'refunded_on' => today()->toDateString(),
            'refund_method' => PaymentMethod::BankTransfer->value,
            'refund_reference' => 'BANK-SECRET-REF',
        ])
        ->assertRedirect(route('leases.show', $lease));

    $events = Activity::query()->orderBy('id')->get()->slice($initialCount)->pluck('event')->values()->all();

    expect($events)->toBe([
        AuditAction::LeaseUpdated->value,
        AuditAction::PaymentRecorded->value,
        AuditAction::TenancyEnded->value,
        AuditAction::DepositRefundRecorded->value,
    ]);

    $refund = Activity::query()->where('event', AuditAction::DepositRefundRecorded->value)->sole();

    expect((float) $refund->getProperty('refund_amount'))->toBe(50000.0)
        ->and($refund->getProperty('method'))->toBe('Bank transfer')
        ->and(json_encode($refund->properties))->not->toContain('BANK-SECRET-REF');
});

test('registration and account status changes are logged without credentials', function () {
    $this->post('/register', [
        'account_type' => 'individual',
        'name' => 'Amina Wanjiku',
        'email' => 'amina@example.com',
        'phone' => '0712345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('login'));

    $account = Account::sole();
    $owner = User::sole();
    $registered = Activity::sole();

    expect($registered->event)->toBe(AuditAction::AccountRegistered->value)
        ->and($registered->log_name)->toBe('account')
        ->and($registered->account_id)->toBe($account->id)
        ->and($registered->subject_id)->toBe($account->id)
        ->and($registered->causer_id)->toBe($owner->id)
        ->and($registered->getProperty('actor_name'))->toBe('Amina Wanjiku')
        ->and($registered->getProperty('actor_role'))->toBe('Owner')
        ->and(json_encode($registered->properties))->not->toContain('password123');

    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->patch(route('admin.accounts.approve', $account))->assertRedirect();
    $this->actingAs($admin)->patch(route('admin.accounts.suspend', $account))->assertRedirect();
    $this->actingAs($admin)->patch(route('admin.accounts.reactivate', $account))->assertRedirect();

    $events = Activity::query()->where('account_id', $account->id)->orderBy('id')->pluck('event')->all();

    expect($events)->toBe([
        AuditAction::AccountRegistered->value,
        AuditAction::AccountApproved->value,
        AuditAction::AccountSuspended->value,
        AuditAction::AccountReactivated->value,
    ]);

    $approved = Activity::query()->where('event', AuditAction::AccountApproved->value)->sole();

    expect($approved->getProperty('actor_name'))->toBe($admin->name)
        ->and($approved->getProperty('actor_role'))->toBe('Super admin');
});

test('profile and password changes are logged while unchanged and invalid updates are ignored', function () {
    [$owner, $account] = auditOwnerContext();

    $this->actingAs($owner)
        ->patch(route('profile.update'), [
            'name' => 'Updated Owner',
            'email' => $owner->email,
            'phone' => $owner->phone,
        ])
        ->assertSessionHasNoErrors();

    $owner->refresh();

    $this->actingAs($owner)
        ->patch(route('profile.update'), [
            'name' => $owner->name,
            'email' => $owner->email,
            'phone' => $owner->phone,
        ])
        ->assertSessionHasNoErrors();

    expect(Activity::sole()->event)->toBe(AuditAction::ProfileUpdated->value)
        ->and(Activity::sole()->getProperty('fields'))->toBe(['name']);

    $this->actingAs($owner)
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password123',
            'password_confirmation' => 'new-password123',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'another-password123',
            'password_confirmation' => 'another-password123',
        ])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password');

    $password = Activity::query()->where('event', AuditAction::PasswordChanged->value)->sole();

    expect(json_encode($password->properties))->not->toContain('new-password123')
        ->and(Activity::query()->orderBy('id')->pluck('event')->all())->toBe([
            AuditAction::ProfileUpdated->value,
            AuditAction::PasswordChanged->value,
        ]);

    $this->actingAs($owner)
        ->delete('/profile', ['password' => 'new-password123'])
        ->assertRedirect('/');

    $deleted = Activity::query()->where('event', AuditAction::AccountDeleted->value)->sole();

    expect($deleted->getProperty('actor_name'))->toBe('Updated Owner')
        ->and(json_encode($deleted->properties))->not->toContain('new-password123');
});

test('reads searches reports login logout impersonation and validation failures create no audit entries', function () {
    [$owner, $account] = auditOwnerContext();
    Property::factory()->for($account)->create(['name' => 'Quiet Property']);

    $this->actingAs($owner)->get(route('properties.index', ['q' => 'quiet']))->assertOk();
    $this->actingAs($owner)->get(route('properties.report'))->assertOk();
    $this->actingAs($owner)->get(route('properties.edit', $account->properties()->sole()))->assertOk();

    $this->actingAs($owner)
        ->from(route('properties.create'))
        ->post(route('properties.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    $this->actingAs($owner)->post('/logout');
    $this->post('/login', [
        'login' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->post('/logout');

    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.impersonate', $owner))
        ->assertRedirect(route('dashboard'));

    $this->delete(route('impersonation.destroy'))
        ->assertRedirect(route('admin.dashboard'));

    expect(Activity::count())->toBe(0);
});

test('the audit page only shows the signed-in account and paginates newest first', function () {
    [$owner, $account] = auditOwnerContext();
    [$otherOwner, $otherAccount] = auditOwnerContext();
    $logger = app(AuditLogger::class);

    foreach (range(1, 21) as $number) {
        $logger->log(
            AuditAction::PropertyUpdated,
            $account,
            sprintf('Own entry %02d', $number),
            actor: $owner,
        );
    }

    $logger->log(
        AuditAction::PropertyUpdated,
        $otherAccount,
        'Foreign secret entry',
        actor: $otherOwner,
    );

    $this->actingAs($owner)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('Own entry 21')
        ->assertDontSee('Own entry 01')
        ->assertDontSee('Foreign secret entry')
        ->assertViewHas('activities', fn ($activities): bool => $activities->count() === 20
            && $activities->total() === 21);

    $this->actingAs($owner)
        ->get(route('audit-logs.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Own entry 01')
        ->assertDontSee('Own entry 21')
        ->assertDontSee('Foreign secret entry');
});
