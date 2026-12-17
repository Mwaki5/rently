<?php

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;

test('guests are redirected from the invoice list', function () {
    $this->get(route('invoices.index'))->assertRedirect(route('login'));
});

test('owners can search invoices by number or tenant without seeing another account invoices', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create();
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->create();
    $tenant = Tenant::factory()->forUnit($unit)->create(['name' => 'Morgan Searchable']);
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create();
    $invoice = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'tenant_id' => $tenant->id,
        'number' => 'INV-SEARCH-0042',
    ]);

    $otherAccount = Account::factory()->create();
    $otherProperty = Property::factory()->for($otherAccount)->create();
    $otherUnitType = UnitType::factory()->forAccount($otherAccount)->create();
    $otherUnit = Unit::factory()->forProperty($otherProperty)->ofType($otherUnitType)->create();
    $otherTenant = Tenant::factory()->forUnit($otherUnit)->create();
    $otherLease = Lease::factory()->forTenant($otherTenant)->forUnit($otherUnit)->create();
    Invoice::factory()->forLease($otherLease)->create([
        'account_id' => $otherAccount->id,
        'tenant_id' => $otherTenant->id,
        'number' => 'INV-FOREIGN-0042',
    ]);

    $this->actingAs($user)
        ->get(route('invoices.index', ['q' => 'INV-SEARCH-0042']))
        ->assertOk()
        ->assertSee($invoice->number)
        ->assertDontSee('INV-FOREIGN-0042');

    $this->actingAs($user)
        ->get(route('invoices.index', ['q' => 'morgan searchable']))
        ->assertOk()
        ->assertSee($invoice->number)
        ->assertDontSee('INV-FOREIGN-0042');
});

test('invoice and receipt download links skip the page loading overlay', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create();
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->create();
    $tenant = Tenant::factory()->forUnit($unit)->create();
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create();
    $invoice = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'tenant_id' => $tenant->id,
    ]);
    $payment = Payment::factory()->forInvoice($invoice)->create();

    $invoiceUrl = e(route('invoices.pdf', $invoice));
    $receiptUrl = e(route('payments.receipt', $payment));

    $invoiceHtml = $this->actingAs($user)
        ->get(route('invoices.show', $invoice))
        ->assertOk()
        ->getContent();

    expect($invoiceHtml)
        ->toMatch('/<a\b(?=[^>]*href="'.preg_quote($invoiceUrl, '/').'")(?=[^>]*data-no-page-loading)[^>]*>/s')
        ->toMatch('/<a\b(?=[^>]*href="'.preg_quote($receiptUrl, '/').'")(?=[^>]*data-no-page-loading)[^>]*>/s');

    $paymentsHtml = $this->actingAs($user)
        ->get(route('payments.index'))
        ->assertOk()
        ->getContent();

    expect($paymentsHtml)
        ->toMatch('/<a\b(?=[^>]*href="'.preg_quote($receiptUrl, '/').'")(?=[^>]*data-no-page-loading)[^>]*>/s');
});

test('the invoice list filters by issue date range', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create();
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->create();
    $tenant = Tenant::factory()->forUnit($unit)->create();
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create();

    $januaryInvoice = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'tenant_id' => $tenant->id,
        'number' => 'INV-JAN-0001',
        'issued_on' => '2026-01-10',
    ]);
    $februaryInvoice = Invoice::factory()->forLease($lease)->create([
        'account_id' => $account->id,
        'tenant_id' => $tenant->id,
        'number' => 'INV-FEB-0002',
        'issued_on' => '2026-02-10',
    ]);

    $this->actingAs($user)
        ->get(route('invoices.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee($februaryInvoice->number)
        ->assertDontSee($januaryInvoice->number);

    $this->actingAs($user)
        ->get(route('invoices.index', ['to' => '2026-01-31']))
        ->assertOk()
        ->assertSee($januaryInvoice->number)
        ->assertDontSee($februaryInvoice->number);

    $this->actingAs($user)
        ->get(route('invoices.index', ['from' => '2026-01-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee('value="2026-01-01"', false)
        ->assertSee('value="2026-02-28"', false);

    $this->actingAs($user)
        ->get(route('invoices.index', ['from' => 'bogus', 'to' => '2026-02-30']))
        ->assertOk()
        ->assertSee($januaryInvoice->number)
        ->assertSee($februaryInvoice->number);
});
