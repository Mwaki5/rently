<?php

use App\Enums\TenantStatus;
use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * @return array{0: User, 1: Account, 2: Property, 3: Unit}
 */
function tenantTestContext(): array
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

test('guests are redirected to login when managing tenants', function () {
    $this->get(route('tenants.index'))->assertRedirect(route('login'));
    $this->get(route('tenants.create'))->assertRedirect(route('login'));
});

test('the tenants index only lists renters in the authenticated account', function () {
    [$user, $account] = tenantTestContext();

    $tenant = Tenant::factory()->forAccount($account)->create(['name' => 'Grace Mwangi']);
    Tenant::factory()->create(['name' => 'Other Renter']);

    $this->actingAs($user)
        ->get(route('tenants.index'))
        ->assertOk()
        ->assertSee('Grace Mwangi')
        ->assertSee('tenant-create', false)
        ->assertSee('tenant-edit-'.$tenant->id, false)
        ->assertDontSee('Other Renter');
});

test('an owner can search tenants by name or phone', function () {
    [$user, $account] = tenantTestContext();

    Tenant::factory()->forAccount($account)->create([
        'name' => 'Morgan Searchable',
        'phone' => '+254700001234',
    ]);
    Tenant::factory()->forAccount($account)->create(['name' => 'Alex Other']);

    $this->actingAs($user)
        ->get(route('tenants.index', ['q' => 'morgan searchable']))
        ->assertOk()
        ->assertSee('Morgan Searchable')
        ->assertDontSee('Alex Other');

    $this->actingAs($user)
        ->get(route('tenants.index', ['q' => '+254700001234']))
        ->assertOk()
        ->assertSee('Morgan Searchable')
        ->assertDontSee('Alex Other');
});

test('an owner can add a tenant and occupy a vacant unit', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $response = $this->actingAs($user)->post(route('tenants.store'), [
        'name' => '  Grace Mwangi  ',
        'phone' => '+254 (712) 345-678',
        'email' => 'GRACE@Example.COM',
        'id_number' => ' 28374651 ',
        'next_of_kin_name' => '  Mary Mwangi  ',
        'next_of_kin_phone' => '+254 (733) 555-666',
        'unit_id' => $unit->id,
        'move_in_date' => '2026-01-15',
        'monthly_rent' => 48000,
        'notes' => '  Pays by M-Pesa.  ',
    ]);

    $tenant = Tenant::sole();
    $lease = Lease::sole();

    $response->assertRedirect(route('tenants.index'));

    expect($tenant->account_id)->toBe($account->id)
        ->and($tenant->name)->toBe('Grace Mwangi')
        ->and($tenant->phone)->toBe('+254712345678')
        ->and($tenant->email)->toBe('grace@example.com')
        ->and($tenant->id_number)->toBe('28374651')
        ->and($tenant->next_of_kin_name)->toBe('Mary Mwangi')
        ->and($tenant->next_of_kin_phone)->toBe('+254733555666')
        ->and($tenant->unit_id)->toBe($unit->id)
        ->and($tenant->status)->toBe(TenantStatus::Active)
        ->and($lease->monthly_rent)->toBe('30000.00')
        ->and($tenant->notes)->toBe('Pays by M-Pesa.')
        ->and($unit->refresh()->status)->toBe(UnitStatus::Occupied);

    expect(Schema::hasColumn('tenants', 'monthly_rent'))->toBeFalse();
});

test('a tenant lease uses the assigned unit type rent when no override is provided', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $this->actingAs($user)->post(route('tenants.store'), [
        'name' => 'Grace Mwangi',
        'phone' => '0712345678',
        'unit_id' => $unit->id,
        'move_in_date' => '2026-01-15',
    ])->assertSessionHasNoErrors();

    expect(Lease::sole()->monthly_rent)->toBe('30000.00');
});

test('a tenant lease falls back to the stored unit rent when the unit has no type', function () {
    [$user, $account, $property, $unit] = tenantTestContext();
    $unit->update([
        'unit_type_id' => null,
        'monthly_rent' => 27000,
    ]);

    $this->actingAs($user)->post(route('tenants.store'), [
        'name' => 'Amina Hassan',
        'phone' => '0712345678',
        'unit_id' => $unit->id,
        'move_in_date' => '2026-01-15',
    ])->assertSessionHasNoErrors();

    expect(Lease::sole()->monthly_rent)->toBe('27000.00');
});

test('a tenant can be recorded without optional identity fields', function () {
    [$user] = tenantTestContext();

    $this->actingAs($user)->post(route('tenants.store'), [
        'name' => 'Grace Mwangi',
        'phone' => '0712345678',
        'id_number' => '   ',
        'next_of_kin_name' => '',
        'next_of_kin_phone' => '  ',
        'unit_id' => '',
        'move_in_date' => '2026-01-15',
    ])->assertSessionHasNoErrors();

    $tenant = Tenant::sole();

    expect($tenant->unit_id)->toBeNull()
        ->and($tenant->id_number)->toBeNull()
        ->and($tenant->next_of_kin_name)->toBeNull()
        ->and($tenant->next_of_kin_phone)->toBeNull();
});

test('an invalid next of kin phone number is rejected', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $this->actingAs($user)
        ->from(route('tenants.index'))
        ->post(route('tenants.store'), [
            'name' => 'Grace Mwangi',
            'phone' => '0712345678',
            'next_of_kin_phone' => '123',
            'unit_id' => $unit->id,
            'move_in_date' => '2026-01-15',
        ])
        ->assertRedirect(route('tenants.index'))
        ->assertSessionHasErrors('next_of_kin_phone');

    expect(Tenant::count())->toBe(0);
});

test('a tenant cannot be assigned to an occupied unit', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $unit->update(['status' => UnitStatus::Occupied]);

    $this->actingAs($user)
        ->from(route('tenants.index'))
        ->post(route('tenants.store'), [
            'name' => 'Grace Mwangi',
            'phone' => '0712345678',
            'unit_id' => $unit->id,
            'move_in_date' => '2026-01-15',
        ])
        ->assertRedirect(route('tenants.index'))
        ->assertSessionHasErrors('unit_id');

    expect(Tenant::count())->toBe(0);
});

test('a unit can only have one active tenant', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    Tenant::factory()->forUnit($unit)->create(['name' => 'Existing Renter']);

    $this->actingAs($user)
        ->from(route('tenants.index'))
        ->post(route('tenants.store'), [
            'name' => 'Grace Mwangi',
            'phone' => '0712345678',
            'unit_id' => $unit->id,
            'move_in_date' => '2026-01-15',
        ])
        ->assertRedirect(route('tenants.index'))
        ->assertSessionHasErrors('unit_id');

    expect(Tenant::count())->toBe(1);
});

test('an owner can update a tenant and move them to another unit', function () {
    [$user, $account, $property, $firstUnit] = tenantTestContext();

    $secondUnitType = UnitType::factory()->forAccount($account)->create([
        'monthly_rent' => 40000,
    ]);
    $secondUnit = Unit::factory()->ofType($secondUnitType)->forProperty($property)->create([
        'name' => 'A2',
        'status' => UnitStatus::Vacant,
    ]);

    $tenant = Tenant::factory()->forUnit($firstUnit)->create(['name' => 'Grace Mwangi']);
    $firstUnit->update(['status' => UnitStatus::Occupied]);

    $this->actingAs($user)
        ->patch(route('tenants.update', $tenant), [
            'name' => 'Grace Wanjiku',
            'phone' => '0712345678',
            'email' => 'grace@example.com',
            'id_number' => ' 99887766 ',
            'next_of_kin_name' => '  Mary Wambui ',
            'next_of_kin_phone' => '00254 733 111 222',
            'unit_id' => $secondUnit->id,
            'move_in_date' => '2026-01-15',
            'monthly_rent' => 42000,
        ])
        ->assertRedirect(route('tenants.index'));

    expect($tenant->refresh()->name)->toBe('Grace Wanjiku')
        ->and($tenant->id_number)->toBe('99887766')
        ->and($tenant->next_of_kin_name)->toBe('Mary Wambui')
        ->and($tenant->next_of_kin_phone)->toBe('+254733111222')
        ->and($tenant->unit_id)->toBe($secondUnit->id)
        ->and($tenant->activeLease->monthly_rent)->toBe('40000.00')
        ->and($firstUnit->refresh()->status)->toBe(UnitStatus::Vacant)
        ->and($secondUnit->refresh()->status)->toBe(UnitStatus::Occupied);
});

test('ending a tenancy releases the unit', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $tenant = Tenant::factory()->forUnit($unit)->create();
    $unit->update(['status' => UnitStatus::Occupied]);

    $this->actingAs($user)
        ->patch(route('tenants.end', $tenant), [
            'move_out_date' => now()->toDateString(),
        ])
        ->assertRedirect(route('tenants.index'));

    expect($tenant->refresh()->status)->toBe(TenantStatus::Ended)
        ->and($tenant->move_out_date?->toDateString())->toBe(now()->toDateString())
        ->and($unit->refresh()->status)->toBe(UnitStatus::Vacant);
});

test('deleting an active tenant releases the unit and soft deletes the tenant', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $tenant = Tenant::factory()->forUnit($unit)->create();
    $unit->update(['status' => UnitStatus::Occupied]);

    $this->actingAs($user)
        ->delete(route('tenants.destroy', $tenant))
        ->assertRedirect(route('tenants.index'));

    $this->assertSoftDeleted($tenant);
    expect($unit->refresh()->status)->toBe(UnitStatus::Vacant);
});

test('tenants from another account are not found', function () {
    [$user] = tenantTestContext();

    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)->get(route('tenants.edit', $otherTenant))->assertNotFound();
    $this->actingAs($user)->patch(route('tenants.update', $otherTenant), [
        'name' => 'Changed',
        'phone' => '0712345678',
        'move_in_date' => '2026-01-15',
    ])->assertNotFound();
    $this->actingAs($user)->delete(route('tenants.destroy', $otherTenant))->assertNotFound();
});

test('a property with an active tenancy cannot be deleted', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    Tenant::factory()->forUnit($unit)->create();

    $this->actingAs($user)
        ->delete(route('properties.destroy', $property))
        ->assertSessionHas('error');

    $this->assertNotSoftDeleted($property);
    $this->assertNotSoftDeleted($unit);
});

test('a unit with an active tenancy cannot be deleted', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    Tenant::factory()->forUnit($unit)->create();

    $this->actingAs($user)
        ->delete(route('properties.units.destroy', [$property, $unit]))
        ->assertSessionHas('error');

    $this->assertNotSoftDeleted($unit);
});

test('the tenants index only offers vacant units to new tenants', function () {
    [$user, $account, $property, $vacantUnit] = tenantTestContext();

    $occupiedUnit = Unit::factory()->forProperty($property)->create([
        'name' => 'A2',
        'status' => UnitStatus::Occupied,
    ]);

    $tenant = Tenant::factory()->forUnit($occupiedUnit)->create();

    $this->actingAs($user)
        ->get(route('tenants.index'))
        ->assertOk()
        ->assertViewHas('units', fn ($units): bool => $units->pluck('id')->all() === [$vacantUnit->id])
        ->assertViewHas('unitChoices', fn ($choices): bool => $choices[$tenant->id]
            ->pluck('id')
            ->all() === [$vacantUnit->id, $occupiedUnit->id]);
});

test('the tenant create and edit pages render the shared form', function () {
    [$user, $account, $property, $unit] = tenantTestContext();

    $tenant = Tenant::factory()->forUnit($unit)->create(['name' => 'Grace Mwangi']);

    $this->actingAs($user)
        ->get(route('tenants.create'))
        ->assertOk()
        ->assertSee('Add tenant')
        ->assertSee($unit->name)
        ->assertSee('data-rent="'.$unit->unitType->monthly_rent.'"', false)
        ->assertSee('x-ref="monthlyRent"', false)
        ->assertSee('readonly', false)
        ->assertDontSee('name="monthly_rent"', false);

    $this->actingAs($user)
        ->get(route('tenants.edit', $tenant))
        ->assertOk()
        ->assertSee('Edit tenant')
        ->assertSee('Grace Mwangi')
        ->assertSee('data-rent="'.$unit->unitType->monthly_rent.'"', false);
});

test('a tenant user cannot manage tenants', function () {
    [, $account] = tenantTestContext();

    $tenantUser = User::factory()->for($account)->tenant()->create();

    $this->actingAs($tenantUser)
        ->get(route('tenants.index'))
        ->assertRedirect(route('profile.edit'));
});
