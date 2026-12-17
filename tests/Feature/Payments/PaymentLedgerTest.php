<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\InvoiceLedger;
use App\Support\Tenancy;
use Illuminate\Validation\ValidationException;

/**
 * @return array{0: User, 1: Account, 2: Lease, 3: Invoice}
 */
function paymentLedgerContext(): array
{
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unit = Unit::factory()->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Occupied,
        'monthly_rent' => 30000,
    ]);
    $tenant = Tenant::factory()->for($account)->create([
        'unit_id' => $unit->id,
        'status' => TenantStatus::Active,
    ]);
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create([
        'monthly_rent' => 30000,
    ]);
    $invoice = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'total_amount' => 30000,
    ]);

    return [$user, $account, $lease, $invoice];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paymentLedgerAttributes(array $overrides = []): array
{
    return [
        'amount' => 30000,
        'paid_on' => today()->toDateString(),
        'method' => PaymentMethod::Mpesa->value,
        ...$overrides,
    ];
}

test('a manually recorded payment is settled immediately and shows the manual channel', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $this->actingAs($user)
        ->post(route('invoices.payments.store', $invoice), paymentLedgerAttributes([
            'reference' => 'MPESA-QWE123',
        ]))
        ->assertRedirect(route('invoices.show', $invoice));

    $payment = Payment::query()->firstOrFail();

    expect($payment->status)->toBe(PaymentStatus::Settled)
        ->and($payment->channel)->toBe(PaymentChannel::Manual)
        ->and($payment->confirmed_at)->not->toBeNull()
        ->and($payment->number)->toBe('RCT-0001/'.today()->format('y'))
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->balance())->toBe(0.0);

    $this->actingAs($user)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertSee('RCT-0001/'.today()->format('y'))
        ->assertSee($lease->tenant->name)
        ->assertSee('Recorded manually');
});

test('an owner can search payments by receipt number', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();
    Payment::factory()->for($account)->forInvoice($invoice)->create([
        'number' => 'RCT-SEARCH-0042',
    ]);

    $this->actingAs($user)
        ->get(route('payments.index', ['q' => 'rct-search-0042']))
        ->assertOk()
        ->assertSee('RCT-SEARCH-0042');
});

test('a pending provider collection only touches the invoice once it settles', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $ledger = app(InvoiceLedger::class);

    $pending = app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        paymentLedgerAttributes(),
        PaymentChannel::Mpesa,
        'daraja',
        'ws_CO_123456',
    ));

    expect($pending->status)->toBe(PaymentStatus::Pending)
        ->and($pending->channel)->toBe(PaymentChannel::Mpesa)
        ->and($pending->provider)->toBe('daraja')
        ->and($pending->confirmed_at)->toBeNull()
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Issued)
        ->and($invoice->amount_paid)->toBe('0.00')
        ->and($invoice->balance())->toBe(30000.0);

    $this->actingAs($user)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertSee('ws_CO_123456')
        ->assertSee('Awaiting confirmation');

    app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->settle($pending, 'ws_CO_123456'));

    expect($pending->refresh()->status)->toBe(PaymentStatus::Settled)
        ->and($pending->confirmed_at)->not->toBeNull()
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->amount_paid)->toBe('30000.00');
});

test('a failed collection leaves the invoice untouched and cannot be voided', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $ledger = app(InvoiceLedger::class);

    $pending = app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        paymentLedgerAttributes(['amount' => 10000]),
        PaymentChannel::Mpesa,
        'daraja',
        'ws_CO_999999',
    ));

    app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->fail($pending, 'Insufficient funds.'));

    expect($pending->refresh()->status)->toBe(PaymentStatus::Failed)
        ->and($pending->failure_reason)->toBe('Insufficient funds.')
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Issued)
        ->and($invoice->amount_paid)->toBe('0.00');

    expect(fn () => app(Tenancy::class)->runFor($account, fn () => $ledger->voidPayment($pending)))
        ->toThrow(ValidationException::class);
});

test('an invoice cannot be voided while a collection is pending', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $ledger = app(InvoiceLedger::class);

    app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        paymentLedgerAttributes(['amount' => 10000]),
        PaymentChannel::Bank,
        'equity',
        'BNK-778',
    ));

    expect(fn () => app(Tenancy::class)->runFor($account, fn () => $ledger->voidInvoice($invoice)))
        ->toThrow(ValidationException::class);

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Issued);
});

test('a pending collection can only settle once', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $ledger = app(InvoiceLedger::class);

    $pending = app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        paymentLedgerAttributes(),
        PaymentChannel::Mpesa,
        'daraja',
        'ws_CO_555555',
    ));

    app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->settle($pending));

    expect(fn () => app(Tenancy::class)->runFor($account, fn () => $ledger->settle($pending->refresh())))
        ->toThrow(ValidationException::class);

    expect($invoice->refresh()->amount_paid)->toBe('30000.00');
});

test('pending payments have no receipt yet', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $pending = Payment::factory()->for($account)->for($invoice)->pending()->create([
        'amount' => 10000,
    ]);

    $this->actingAs($user)
        ->get(route('payments.receipt', $pending))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk()
        ->assertSee('Pending');
});

test('pending collections reserve part of the balance from manual payments', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $ledger = app(InvoiceLedger::class);

    app(Tenancy::class)->runFor($account, fn (): Payment => $ledger->createPending(
        $invoice,
        paymentLedgerAttributes(['amount' => 10000]),
        PaymentChannel::Mpesa,
        'daraja',
        'ws_CO_424242',
    ));

    $this->actingAs($user)
        ->post(route('invoices.payments.store', $invoice), paymentLedgerAttributes(['amount' => 25000]))
        ->assertSessionHasErrors('amount');

    $this->actingAs($user)
        ->post(route('invoices.payments.store', $invoice), paymentLedgerAttributes(['amount' => 20000]))
        ->assertSessionHasNoErrors();

    expect($invoice->refresh()->status)->toBe(InvoiceStatus::Partial)
        ->and($invoice->amount_paid)->toBe('20000.00')
        ->and($invoice->balance())->toBe(10000.0);
});

test('a tenant payment clears the oldest open invoices first', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $invoice->update([
        'issued_on' => '2026-01-01',
        'due_on' => '2026-01-15',
        'period_start' => '2026-01-01',
        'period_end' => '2026-01-31',
    ]);

    $second = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'total_amount' => 30000,
        'issued_on' => '2026-02-01',
        'due_on' => '2026-02-15',
        'period_start' => '2026-02-01',
        'period_end' => '2026-02-28',
    ]);

    $this->actingAs($user)
        ->post(route('payments.store'), [
            'tenant_id' => $lease->tenant_id,
            'amount' => 45000,
            'paid_on' => '2026-02-15',
            'method' => PaymentMethod::Mpesa->value,
            'reference' => 'MPESA-TENANT',
        ])
        ->assertRedirect(route('payments.index'))
        ->assertSessionHas('success', 'Payment recorded and applied to '.$invoice->number.', '.$second->number.'.');

    $payments = Payment::query()->orderBy('id')->get();

    expect($payments)->toHaveCount(2)
        ->and((float) $payments[0]->amount)->toBe(30000.0)
        ->and($payments[0]->invoice_id)->toBe($invoice->id)
        ->and((float) $payments[1]->amount)->toBe(15000.0)
        ->and($payments[1]->invoice_id)->toBe($second->id)
        ->and($payments[0]->status)->toBe(PaymentStatus::Settled)
        ->and($payments[0]->channel)->toBe(PaymentChannel::Manual)
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->amount_paid)->toBe('30000.00')
        ->and($second->refresh()->status)->toBe(InvoiceStatus::Partial)
        ->and($second->amount_paid)->toBe('15000.00');
});

test('a tenant payment cannot exceed the open balance or target an empty account', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $this->actingAs($user)
        ->post(route('payments.store'), [
            'tenant_id' => $lease->tenant_id,
            'amount' => 30000.01,
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Cash->value,
        ])
        ->assertSessionHasErrors('amount');

    expect(Payment::query()->count())->toBe(0);

    $invoice->update(['status' => InvoiceStatus::Paid, 'amount_paid' => 30000]);

    $this->actingAs($user)
        ->post(route('payments.store'), [
            'tenant_id' => $lease->tenant_id,
            'amount' => 1000,
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Cash->value,
        ])
        ->assertSessionHasErrors('amount');

    expect(Payment::query()->count())->toBe(0);
});

test('a tenant from another account cannot be paid through the ledger', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)
        ->post(route('payments.store'), [
            'tenant_id' => $otherTenant->id,
            'amount' => 1000,
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Cash->value,
        ])
        ->assertSessionHasErrors('tenant_id');

    expect(Payment::query()->count())->toBe(0);
});

test('the payments page shows the tenant picker with open balances', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $this->actingAs($user)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertSee('Record payment')
        ->assertSee($lease->tenant->name)
        ->assertSee('outstanding');
});

test('the tenant payment picker subtracts pending collections from its outstanding balance', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    app(Tenancy::class)->runFor($account, fn (): Payment => app(InvoiceLedger::class)->createPending(
        $invoice,
        paymentLedgerAttributes(['amount' => 10000]),
        PaymentChannel::Mpesa,
        'daraja',
        'PICKER-PENDING-1',
    ));

    $this->actingAs($user)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertSee('Ksh 20,000 outstanding')
        ->assertDontSee('Ksh 30,000 outstanding');
});

test('the payments ledger filters by status and channel', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $settled = Payment::factory()->for($account)->for($invoice)->create([
        'amount' => 10000,
        'paid_on' => today()->toDateString(),
    ]);
    $pending = Payment::factory()->for($account)->for($invoice)->pending()->create([
        'amount' => 5000,
    ]);

    $this->actingAs($user)
        ->get(route('payments.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($pending->number)
        ->assertDontSee($settled->number);

    $this->actingAs($user)
        ->get(route('payments.index', ['channel' => 'manual']))
        ->assertOk()
        ->assertSee($settled->number)
        ->assertDontSee($pending->number);
});

test('the payments ledger filters by date range', function () {
    [$user, $account, $lease, $invoice] = paymentLedgerContext();

    $januaryPayment = Payment::factory()->for($account)->for($invoice)->create([
        'amount' => 10000,
        'paid_on' => '2026-01-15',
    ]);
    $februaryPayment = Payment::factory()->for($account)->for($invoice)->create([
        'amount' => 12000,
        'paid_on' => '2026-02-15',
    ]);

    $this->actingAs($user)
        ->get(route('payments.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee($februaryPayment->number)
        ->assertDontSee($januaryPayment->number);

    $this->actingAs($user)
        ->get(route('payments.index', ['to' => '2026-01-31']))
        ->assertOk()
        ->assertSee($januaryPayment->number)
        ->assertDontSee($februaryPayment->number);

    $this->actingAs($user)
        ->get(route('payments.index', ['from' => '2026-01-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee('value="2026-01-01"', false)
        ->assertSee('value="2026-02-28"', false);

    $this->actingAs($user)
        ->get(route('payments.index', ['from' => 'bogus', 'to' => '2026-13-40']))
        ->assertOk()
        ->assertSee($januaryPayment->number)
        ->assertSee($februaryPayment->number);
});

test('another account receives no payments ledger entries or receipts', function () {
    [$user] = paymentLedgerContext();

    $otherPayment = Payment::factory()->create();

    $this->actingAs($user)
        ->get(route('payments.receipt', $otherPayment))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('payments.index'))
        ->assertOk()
        ->assertDontSee($otherPayment->number);
});

test('tenant users cannot browse the payments ledger', function () {
    [$user, $account] = paymentLedgerContext();

    $tenantUser = User::factory()->for($account)->tenant()->create();

    $this->actingAs($tenantUser)
        ->get(route('payments.index'))
        ->assertRedirect(route('profile.edit'));
});
