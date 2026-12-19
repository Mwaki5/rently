<?php

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Enums\TenantStatus;
use App\Models\Account;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;

/**
 * @return array{0: User, 1: Account, 2: Property, 3: Unit, 4: Tenant, 5: Lease}
 */
function tenantDetailContext(): array
{
    $account = Account::factory()->create();
    $owner = User::factory()->for($account)->owner()->create();
    $property = Property::factory()->for($account)->create([
        'name' => 'Riverside Court',
    ]);
    $unitType = UnitType::factory()->forAccount($account)->create([
        'name' => 'Two Bedroom',
        'monthly_rent' => 30000,
    ]);
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->occupied()->create([
        'name' => 'A1',
    ]);
    $tenant = Tenant::factory()->forUnit($unit)->create([
        'name' => 'Grace Wanjiku',
        'email' => 'grace@example.test',
        'phone' => '+254712345678',
        'id_number' => '28374651',
        'next_of_kin_name' => 'Mary Wanjiku',
        'next_of_kin_phone' => '+254733555666',
        'notes' => 'Prefers M-Pesa payments.',
        'status' => TenantStatus::Active,
        'move_in_date' => '2026-01-15',
        'move_out_date' => null,
    ]);
    $activeLease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create([
        'starts_on' => '2026-01-15',
        'monthly_rent' => 30000,
        'deposit_amount' => 30000,
    ]);

    return [$owner, $account, $property, $unit, $tenant, $activeLease];
}

test('guests and non-owners cannot view an owner tenant detail page', function () {
    [$owner, $account, , , $tenant] = tenantDetailContext();
    $tenantUser = User::factory()->for($account)->tenant()->create();

    $this->get(route('tenants.show', $tenant))->assertRedirect(route('login'));

    $this->actingAs($tenantUser)
        ->get(route('tenants.show', $tenant))
        ->assertRedirect(route('profile.edit'));

    $otherOwner = User::factory()->owner()->create();

    $this->actingAs($otherOwner)
        ->get(route('tenants.show', $tenant))
        ->assertNotFound();
});

test('the tenant detail shows profile, unit, lease history and maintenance requests', function () {
    [$owner, $account, $property, $unit, $tenant, $activeLease] = tenantDetailContext();

    $endedLease = Lease::factory()->forTenant($tenant)->forUnit($unit)->ended()->create([
        'starts_on' => '2024-01-01',
        'ended_on' => '2024-12-31',
        'monthly_rent' => 25000,
        'deposit_amount' => 25000,
    ]);

    MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create([
        'title' => 'Leaking kitchen tap',
        'priority' => MaintenancePriority::High,
        'status' => MaintenanceStatus::Open,
    ]);

    $otherTenant = Tenant::factory()->forAccount($account)->create(['name' => 'Other Tenant']);
    MaintenanceRequest::factory()->forUnit($unit)->forTenant($otherTenant)->create([
        'title' => 'Private issue for another tenant',
    ]);

    $this->actingAs($owner)
        ->get(route('tenants.show', $tenant))
        ->assertOk()
        ->assertSee('Grace Wanjiku')
        ->assertSee('+254712345678')
        ->assertSee('grace@example.test')
        ->assertSee('28374651')
        ->assertSee('Prefers M-Pesa payments.')
        ->assertSee('Mary Wanjiku')
        ->assertSee('+254733555666')
        ->assertSee('A1')
        ->assertSee('Riverside Court')
        ->assertSee('Two Bedroom')
        ->assertSee('Ksh 30,000')
        ->assertSee('Ksh 25,000')
        ->assertSee('Moved in 15 Jan 2026')
        ->assertSee('Started 15 Jan 2026')
        ->assertSee('Started 1 Jan 2024')
        ->assertSee('Ended 31 Dec 2024')
        ->assertSee(route('leases.show', $activeLease), false)
        ->assertSee(route('leases.agreement', $activeLease), false)
        ->assertSee('Open active lease')
        ->assertSee('Download agreement')
        ->assertSee('Lease & occupancy history')
        ->assertSee('Leaking kitchen tap')
        ->assertSee('High')
        ->assertSee('Open')
        ->assertDontSee('Private issue for another tenant')
        ->assertDontSee('Other Tenant')
        ->assertViewHas('leases', fn ($leases): bool => $leases->count() === 2
            && $leases->pluck('id')->contains($endedLease->id)
            && $leases->pluck('id')->contains($activeLease->id));
});

test('a tenant without a unit or lease still has a readable detail page', function () {
    $account = Account::factory()->create();
    $owner = User::factory()->for($account)->owner()->create();
    $tenant = Tenant::factory()->forAccount($account)->create([
        'name' => 'Unassigned Tenant',
        'unit_id' => null,
        'status' => TenantStatus::Ended,
        'move_out_date' => '2025-06-30',
    ]);

    $this->actingAs($owner)
        ->get(route('tenants.show', $tenant))
        ->assertOk()
        ->assertSee('Unassigned Tenant')
        ->assertSee('Moved out 30 Jun 2025')
        ->assertSee('No unit assigned.')
        ->assertSee('No leases have been recorded for this tenant.');
});

test('an impersonated admin can read the tenant detail without seeing edit controls', function () {
    [$owner, , , , $tenant, $activeLease] = tenantDetailContext();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id])
        ->get(route('tenants.show', $tenant))
        ->assertOk()
        ->assertSee('Grace Wanjiku')
        ->assertSee('Download agreement')
        ->assertSee(route('leases.agreement', $activeLease), false)
        ->assertDontSee('Edit tenant')
        ->assertDontSee(route('tenants.edit', $tenant), false);
});
