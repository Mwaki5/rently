<?php

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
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
