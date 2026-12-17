<?php

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\LeaseStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\TenantStatus;
use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use App\Support\InvoiceLedger;
use App\Support\Tenancy;

/**
 * @return array{0: User, 1: Account, 2: Property, 3: Unit}
 */
function leaseBillingContext(): array
{
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create([
        'monthly_rent' => 30000,
    ]);
    $unit = Unit::factory()->ofType($unitType)->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Vacant,
    ]);

    return [$user, $account, $property, $unit];
}

/**
 * Lease a vacant unit through the tenant form and return the created lease.
 *
 * @param  array<string, mixed>  $overrides
 */
function leaseUnit(User $user, Unit $unit, array $overrides = []): Lease
{
    test()->actingAs($user)->post(route('tenants.store'), [
        'name' => 'Grace Mwangi',
        'phone' => '0712345678',
        'unit_id' => $unit->id,
        'move_in_date' => '2026-01-15',
        ...$overrides,
    ])->assertSessionHasNoErrors();

    return Lease::query()->latest('id')->firstOrFail();
}

test('leasing a unit issues a deposit invoice and a first month rent invoice', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);

    $invoices = $lease->invoices()->orderBy('id')->get();

    expect($lease->status)->toBe(LeaseStatus::Active)
        ->and($lease->unit_id)->toBe($unit->id)
        ->and($invoices)->toHaveCount(2)
        ->and($invoices[0]->type)->toBe(InvoiceType::Deposit)
        ->and($invoices[0]->number)->toBe('INV-0001/26')
        ->and((float) $invoices[0]->total_amount)->toBe(50000.0)
        ->and($invoices[0]->issued_on->toDateString())->toBe('2026-01-15')
        ->and($invoices[1]->type)->toBe(InvoiceType::Rent)
        ->and($invoices[1]->number)->toBe('INV-0002/26')
        ->and((float) $invoices[1]->total_amount)->toBe(30000.0)
        ->and($invoices[1]->period_start->toDateString())->toBe('2026-01-01')
        ->and($invoices[1]->period_end->toDateString())->toBe('2026-01-31')
        ->and($invoices[1]->lines()->count())->toBe(1);
});

test('an owner can search leases by tenant name or invoice number', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();
    $lease = leaseUnit($user, $unit, ['name' => 'Morgan Searchable']);
    $invoice = $lease->invoices()->firstOrFail();

    $this->actingAs($user)
        ->get(route('leases.index', ['q' => 'morgan searchable']))
        ->assertOk()
        ->assertSee('Morgan Searchable');

    $this->actingAs($user)
        ->get(route('leases.index', ['q' => $invoice->number]))
        ->assertOk()
        ->assertSee('Morgan Searchable');
});

test('the lease list filters by start date range', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create();
    $unitA = Unit::factory()->forProperty($property)->ofType($unitType)->create(['name' => 'A1']);
    $unitB = Unit::factory()->forProperty($property)->ofType($unitType)->create(['name' => 'B2']);
    $januaryTenant = Tenant::factory()->forUnit($unitA)->create(['name' => 'January Lease Tenant']);
    $februaryTenant = Tenant::factory()->forUnit($unitB)->create(['name' => 'February Lease Tenant']);
    Lease::factory()->forTenant($januaryTenant)->forUnit($unitA)->create(['starts_on' => '2026-01-10']);
    Lease::factory()->forTenant($februaryTenant)->forUnit($unitB)->create(['starts_on' => '2026-02-10']);

    $this->actingAs($user)
        ->get(route('leases.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee('February Lease Tenant')
        ->assertDontSee('January Lease Tenant');

    $this->actingAs($user)
        ->get(route('leases.index', ['to' => '2026-01-31']))
        ->assertOk()
        ->assertSee('January Lease Tenant')
        ->assertDontSee('February Lease Tenant');

    $this->actingAs($user)
        ->get(route('leases.index', ['from' => '2026-01-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee('value="2026-01-01"', false)
        ->assertSee('value="2026-02-28"', false);

    $this->actingAs($user)
        ->get(route('leases.index', ['from' => 'bogus', 'to' => '2026-13-40']))
        ->assertOk()
        ->assertSee('January Lease Tenant')
        ->assertSee('February Lease Tenant');
});

test('a lease without a deposit only issues the rent invoice', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);

    expect($lease->invoices()->count())->toBe(1)
        ->and($lease->depositInvoice()->exists())->toBe(false);
});

test('recording payments tracks partial and paid invoice states', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)
        ->post(route('invoices.payments.store', $depositInvoice), [
            'amount' => 20000,
            'paid_on' => '2026-01-15',
            'method' => PaymentMethod::Mpesa->value,
            'reference' => 'MPESA-001',
        ])
        ->assertRedirect(route('invoices.show', $depositInvoice));

    $depositInvoice->refresh();

    expect($depositInvoice->status)->toBe(InvoiceStatus::Partial)
        ->and((float) $depositInvoice->amount_paid)->toBe(20000.0)
        ->and($depositInvoice->balance())->toBe(30000.0)
        ->and($depositInvoice->payments()->sole()->number)->toBe('RCT-0001/26');

    $this->actingAs($user)
        ->post(route('invoices.payments.store', $depositInvoice), [
            'amount' => 30000,
            'paid_on' => '2026-01-16',
            'method' => PaymentMethod::Cash->value,
        ])
        ->assertSessionHasNoErrors();

    expect($depositInvoice->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($depositInvoice->balance())->toBe(0.0)
        ->and($depositInvoice->payments()->orderByDesc('id')->first()->number)->toBe('RCT-0002/26');
});

test('a payment cannot exceed the invoice balance', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);
    $rentInvoice = $lease->rentInvoices()->firstOrFail();

    $this->actingAs($user)
        ->from(route('invoices.show', $rentInvoice))
        ->post(route('invoices.payments.store', $rentInvoice), [
            'amount' => 30000.01,
            'paid_on' => '2026-01-15',
            'method' => PaymentMethod::Cash->value,
        ])
        ->assertSessionHasErrors('amount');

    expect(Payment::count())->toBe(0)
        ->and((float) $rentInvoice->refresh()->amount_paid)->toBe(0.0);
});

test('voiding a payment reopens the invoice balance', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);
    $rentInvoice = $lease->rentInvoices()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $rentInvoice), [
        'amount' => 30000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Cash->value,
    ]);

    $payment = $rentInvoice->payments()->sole();

    $this->actingAs($user)
        ->patch(route('payments.void', $payment), ['reason' => 'Bounced'])
        ->assertRedirect(route('invoices.show', $rentInvoice));

    expect($payment->refresh()->isVoided())->toBeTrue()
        ->and($rentInvoice->refresh()->status)->toBe(InvoiceStatus::Issued)
        ->and((float) $rentInvoice->amount_paid)->toBe(0.0);
});

test('a paid invoice cannot be voided but an unpaid one can', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);
    $rentInvoice = $lease->rentInvoices()->firstOrFail();

    $this->actingAs($user)
        ->patch(route('invoices.void', $rentInvoice), ['reason' => 'Wrong unit'])
        ->assertRedirect(route('invoices.show', $rentInvoice));

    expect($rentInvoice->refresh()->status)->toBe(InvoiceStatus::Void);

    $depositLease = leaseUnit($user, Unit::factory()->forProperty($property)->create([
        'status' => UnitStatus::Vacant,
        'monthly_rent' => 20000,
    ]), ['deposit_amount' => 20000, 'name' => 'Peter Otieno', 'phone' => '0722334455']);

    $depositInvoice = $depositLease->depositInvoice()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $depositInvoice), [
        'amount' => 20000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Cash->value,
    ]);

    $this->actingAs($user)
        ->patch(route('invoices.void', $depositInvoice))
        ->assertForbidden();

    expect($depositInvoice->refresh()->status)->toBe(InvoiceStatus::Paid);
});

test('the next rent invoice covers the month after the last one', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);
    $firstInvoice = $lease->rentInvoices()->firstOrFail();

    $this->actingAs($user)
        ->post(route('leases.rent-invoices.store', $lease))
        ->assertRedirect();

    $secondInvoice = $lease->rentInvoices()
        ->where('id', '!=', $firstInvoice->id)
        ->sole();

    expect($secondInvoice->period_start->toDateString())->toBe('2026-02-01')
        ->and($secondInvoice->due_on->toDateString())->toBe('2026-02-01')
        ->and($secondInvoice->number)->toBe('INV-0002/26');
});

test('tenant lists show the rent recorded on the lease', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);

    $this->actingAs($user)
        ->patch(route('leases.update', $lease), [
            'monthly_rent' => 36000,
            'deposit_amount' => 0,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('tenants.index'))
        ->assertOk()
        ->assertSee('Ksh 36,000')
        ->assertDontSee('Ksh 30,000');
});

test('rent invoices cannot be issued for an ended lease', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);

    $this->actingAs($user)->patch(route('leases.end', $lease), [
        'move_out_date' => now()->toDateString(),
    ]);

    $this->actingAs($user)
        ->post(route('leases.rent-invoices.store', $lease))
        ->assertForbidden();

    expect($lease->refresh()->rentInvoices()->count())->toBe(1);
});

test('ending a lease deducts damages from the deposit and records the refund', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $depositInvoice), [
        'amount' => 50000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Mpesa->value,
    ]);

    $this->actingAs($user)
        ->patch(route('leases.end', $lease), [
            'move_out_date' => now()->toDateString(),
            'damage_amount' => 20000,
            'damage_notes' => 'Broken window',
            'refund_now' => 1,
            'refunded_on' => now()->toDateString(),
            'refund_method' => PaymentMethod::Cash->value,
            'refund_reference' => 'REF-1',
        ])
        ->assertSessionHasNoErrors();

    $lease->refresh();

    expect($lease->status)->toBe(LeaseStatus::Ended)
        ->and((float) $lease->damage_amount)->toBe(20000.0)
        ->and($lease->damage_notes)->toBe('Broken window')
        ->and((float) $lease->deposit_refund_amount)->toBe(30000.0)
        ->and($lease->deposit_refunded_on?->toDateString())->toBe(now()->toDateString())
        ->and($lease->refund_method)->toBe(PaymentMethod::Cash)
        ->and($lease->settled_at)->not->toBeNull()
        ->and($lease->tenant->refresh()->status)->toBe(TenantStatus::Ended)
        ->and($unit->refresh()->status)->toBe(UnitStatus::Vacant);
});

test('damages above the deposit collected leave nothing to refund', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $depositInvoice), [
        'amount' => 20000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Mpesa->value,
    ]);

    $this->actingAs($user)->patch(route('leases.end', $lease), [
        'move_out_date' => now()->toDateString(),
        'damage_amount' => 35000,
        'damage_notes' => 'Full repaint',
    ])->assertSessionHasNoErrors();

    $lease->refresh();

    expect($lease->depositHeld())->toBe(20000.0)
        ->and($lease->refundDue())->toBe(0.0)
        ->and($lease->uncoveredDamages())->toBe(15000.0)
        ->and($lease->deposit_refund_amount)->toBeNull();
});

test('a deposit refund can only be recorded once', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $depositInvoice), [
        'amount' => 50000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Mpesa->value,
    ]);

    $payment = $depositInvoice->payments()->firstOrFail();

    $this->actingAs($user)->patch(route('leases.end', $lease), [
        'move_out_date' => now()->toDateString(),
    ]);

    $this->actingAs($user)
        ->patch(route('leases.refund', $lease), [
            'refunded_on' => now()->toDateString(),
            'refund_method' => PaymentMethod::BankTransfer->value,
        ])
        ->assertRedirect(route('leases.show', $lease));

    $this->actingAs($user)
        ->from(route('leases.show', $lease))
        ->patch(route('payments.void', $payment), ['reason' => 'Incorrect deposit payment'])
        ->assertSessionHasErrors('payment');

    $this->actingAs($user)
        ->patch(route('leases.refund', $lease), [
            'refunded_on' => now()->toDateString(),
            'refund_method' => PaymentMethod::BankTransfer->value,
        ])
        ->assertForbidden();

    expect((float) $lease->refresh()->deposit_refund_amount)->toBe(50000.0);

    $this->actingAs($user)
        ->get(route('leases.show', $lease))
        ->assertOk()
        ->assertSee('Deposit settlement');

    $this->actingAs($user)
        ->get(route('tenants.index'))
        ->assertOk()
        ->assertSee($lease->tenant->name);
});

test('the deposit cannot change after a payment is recorded', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $depositInvoice), [
        'amount' => 10000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Mpesa->value,
    ]);

    $this->actingAs($user)
        ->from(route('leases.show', $lease))
        ->patch(route('leases.update', $lease), [
            'monthly_rent' => 30000,
            'deposit_amount' => 60000,
        ])
        ->assertSessionHasErrors('deposit_amount');

    expect((float) $lease->refresh()->deposit_amount)->toBe(50000.0);
});

test('moving a tenant to another unit keeps the deposit and its invoice', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $secondUnitType = UnitType::factory()->forAccount($account)->create([
        'monthly_rent' => 40000,
    ]);
    $secondUnit = Unit::factory()->ofType($secondUnitType)->forProperty($property)->create([
        'name' => 'B2',
        'status' => UnitStatus::Vacant,
    ]);

    $this->actingAs($user)
        ->patch(route('tenants.update', $lease->tenant), [
            'name' => 'Grace Mwangi',
            'phone' => '0712345678',
            'unit_id' => $secondUnit->id,
            'move_in_date' => '2026-01-15',
            'monthly_rent' => 99999,
        ])
        ->assertSessionHasNoErrors();

    expect($lease->refresh()->unit_id)->toBe($secondUnit->id)
        ->and((float) $lease->monthly_rent)->toBe(40000.0)
        ->and($lease->invoices()->count())->toBe(2)
        ->and($lease->depositInvoice()->count())->toBe(1)
        ->and((float) $depositInvoice->refresh()->total_amount)->toBe(50000.0)
        ->and($unit->refresh()->status)->toBe(UnitStatus::Vacant)
        ->and($secondUnit->refresh()->status)->toBe(UnitStatus::Occupied);
});

test('removing the deposit before payment voids the deposit invoice', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)
        ->patch(route('leases.update', $lease), [
            'monthly_rent' => 30000,
            'deposit_amount' => 0,
        ])
        ->assertSessionHasNoErrors();

    expect($lease->refresh()->deposit_amount)->toBe('0.00')
        ->and($depositInvoice->refresh()->status)->toBe(InvoiceStatus::Void);
});

test('restoring a removed deposit uses the current non-void invoice', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $oldDepositInvoice = $lease->depositInvoice()->firstOrFail();

    $this->actingAs($user)->patch(route('leases.update', $lease), [
        'monthly_rent' => 30000,
        'deposit_amount' => 0,
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->patch(route('leases.update', $lease), [
        'monthly_rent' => 30000,
        'deposit_amount' => 60000,
    ])->assertSessionHasNoErrors();

    $currentDepositInvoice = $lease->fresh()->depositInvoice;

    expect($oldDepositInvoice->refresh()->status)->toBe(InvoiceStatus::Void)
        ->and($currentDepositInvoice)->not->toBeNull()
        ->and($currentDepositInvoice->id)->not->toBe($oldDepositInvoice->id)
        ->and($currentDepositInvoice->status)->toBe(InvoiceStatus::Issued)
        ->and((float) $currentDepositInvoice->total_amount)->toBe(60000.0)
        ->and($lease->depositInvoice()->count())->toBe(1);
});

test('a deposit cannot change while a collection is pending', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $depositInvoice = $lease->depositInvoice()->firstOrFail();

    app(Tenancy::class)->runFor($account, fn () => app(InvoiceLedger::class)->createPending(
        $depositInvoice,
        [
            'amount' => 10000,
            'paid_on' => '2026-01-15',
            'method' => PaymentMethod::Mpesa->value,
        ],
        PaymentChannel::Mpesa,
        'daraja',
        'DEPOSIT-PENDING-1',
    ));

    $this->actingAs($user)
        ->from(route('leases.show', $lease))
        ->patch(route('leases.update', $lease), [
            'monthly_rent' => 30000,
            'deposit_amount' => 0,
        ])
        ->assertSessionHasErrors('deposit_amount');

    expect($lease->refresh()->deposit_amount)->toBe('50000.00')
        ->and($depositInvoice->refresh()->status)->toBe(InvoiceStatus::Issued)
        ->and($depositInvoice->payments()->pending()->exists())->toBeTrue();
});

test('leases and invoices from another account are not found', function () {
    [$user] = leaseBillingContext();

    $otherLease = Lease::factory()->create();
    $otherInvoice = Invoice::factory()->create();
    $otherPayment = Payment::factory()->create();

    $this->actingAs($user)->get(route('leases.show', $otherLease))->assertNotFound();
    $this->actingAs($user)->get(route('invoices.show', $otherInvoice))->assertNotFound();
    $this->actingAs($user)->get(route('invoices.pdf', $otherInvoice))->assertNotFound();
    $this->actingAs($user)->get(route('payments.receipt', $otherPayment))->assertNotFound();
});

test('tenants with invoices cannot be deleted', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $tenant = $lease->tenant;

    $this->actingAs($user)
        ->delete(route('tenants.destroy', $tenant))
        ->assertRedirect(route('tenants.index'))
        ->assertSessionHas('error');

    expect(Tenant::query()->whereKey($tenant->id)->exists())->toBeTrue();
});

test('the lease page lists invoices and the invoice and receipt download as pdf', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $rentInvoice = $lease->rentInvoices()->firstOrFail();

    $this->actingAs($user)->post(route('invoices.payments.store', $rentInvoice), [
        'amount' => 30000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Mpesa->value,
    ]);

    $payment = $rentInvoice->payments()->sole();

    $this->actingAs($user)
        ->get(route('leases.show', $lease))
        ->assertOk()
        ->assertSee($lease->tenant->name)
        ->assertSee('INV-0002/26');

    $this->actingAs($user)
        ->get(route('leases.index'))
        ->assertOk()
        ->assertSee($lease->tenant->name);

    $this->actingAs($user)
        ->get(route('invoices.show', $rentInvoice))
        ->assertOk()
        ->assertSee('INV-0002/26')
        ->assertSee('RCT-0001/26');

    $this->actingAs($user)
        ->get(route('invoices.pdf', $rentInvoice))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($user)
        ->get(route('payments.receipt', $payment))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('lease invoices and invoice payments are paginated with navigation links', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit);
    $invoice = $lease->rentInvoices()->firstOrFail();

    Invoice::factory()->forLease($lease)->count(15)->create();
    Payment::factory()->forInvoice($invoice)->count(16)->create();

    $this->actingAs($user)
        ->get(route('leases.show', $lease))
        ->assertOk()
        ->assertSee('invoices_page=2')
        ->assertViewHas('invoices', fn ($invoices): bool => $invoices->count() === 15 && $invoices->total() === 16);

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('payments_page=2')
        ->assertViewHas('payments', fn ($payments): bool => $payments->count() === 15 && $payments->total() === 16);
});

test('tenant users cannot manage leases or invoices', function () {
    [$user, $account, $property, $unit] = leaseBillingContext();

    $lease = leaseUnit($user, $unit, ['deposit_amount' => 50000]);
    $invoice = $lease->rentInvoices()->firstOrFail();

    $tenantUser = User::factory()->for($account)->tenant()->create();

    $this->actingAs($tenantUser)
        ->get(route('leases.index'))
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($tenantUser)
        ->get(route('invoices.show', $invoice))
        ->assertRedirect(route('profile.edit'));
});
