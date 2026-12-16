<?php

use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;

/**
 * @return array{0: User, 1: Account, 2: Property, 3: UnitType}
 */
function unitTestContext(): array
{
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();
    $unitType = UnitType::factory()->forAccount($account)->create([
        'name' => 'Two Bedroom',
        'monthly_rent' => 45000,
        'deposit_amount' => 45000,
    ]);

    return [$user, $account, $property, $unitType];
}

test('guests are redirected to login when managing units', function () {
    $property = Property::factory()->create();

    $this->get(route('units.index'))->assertRedirect(route('login'));
    $this->get(route('properties.units.create', $property))->assertRedirect(route('login'));
});

test('the units index lists only units in the authenticated account', function () {
    [$user, $account, $property] = unitTestContext();

    $unit = Unit::factory()->forProperty($property)->create(['name' => 'Mine Unit']);

    $otherProperty = Property::factory()->create();
    Unit::factory()->forProperty($otherProperty)->create(['name' => 'Other Unit']);

    $this->actingAs($user)
        ->get(route('units.index'))
        ->assertOk()
        ->assertSee('Mine Unit')
        ->assertSee('unit-edit-'.$unit->id, false)
        ->assertSee('unit-delete-'.$unit->id, false)
        ->assertDontSee('Other Unit');
});

test('an owner can search units by unit or property name', function () {
    [$user, $account, $property] = unitTestContext();
    $property->update(['name' => 'Cedar Court']);
    Unit::factory()->forProperty($property)->create(['name' => 'A1']);
    Unit::factory()->forProperty($property)->create(['name' => 'B2']);

    $this->actingAs($user)
        ->get(route('units.index', ['q' => 'cedar']))
        ->assertOk()
        ->assertSee('A1')
        ->assertSee('B2');

    $this->actingAs($user)
        ->get(route('units.index', ['q' => 'a1']))
        ->assertOk()
        ->assertSee('A1')
        ->assertDontSee('B2');
});

test('an owner can add a unit and its rent comes from the selected unit type', function () {
    [$user, $account, $property, $unitType] = unitTestContext();

    $response = $this->actingAs($user)->post(route('properties.units.store', $property), [
        'name' => '  A1  ',
        'unit_type_id' => $unitType->id,
        'monthly_rent' => 9999,
        'description' => 'Corner unit.',
    ]);

    $unit = Unit::sole();

    $response->assertRedirect(route('properties.show', $property));

    expect($unit->account_id)->toBe($account->id)
        ->and($unit->property_id)->toBe($property->id)
        ->and($unit->name)->toBe('A1')
        ->and($unit->unit_type_id)->toBe($unitType->id)
        ->and($unit->status)->toBe(UnitStatus::Vacant)
        ->and($unit->monthly_rent)->toBe('45000.00');
});

test('a unit type from another account can not be used', function () {
    [$user, $account, $property] = unitTestContext();

    $foreignType = UnitType::factory()->create();

    $this->actingAs($user)
        ->from(route('properties.units.create', $property))
        ->post(route('properties.units.store', $property), [
            'name' => 'A1',
            'unit_type_id' => $foreignType->id,
        ])
        ->assertRedirect(route('properties.units.create', $property))
        ->assertSessionHasErrors('unit_type_id');

    expect(Unit::count())->toBe(0);
});

test('unit names must be unique within a property', function () {
    [$user, $account, $property, $unitType] = unitTestContext();

    Unit::factory()->forProperty($property)->create(['name' => 'A1']);

    $this->actingAs($user)
        ->from(route('properties.units.create', $property))
        ->post(route('properties.units.store', $property), [
            'name' => 'A1',
            'unit_type_id' => $unitType->id,
        ])
        ->assertRedirect(route('properties.units.create', $property))
        ->assertSessionHasErrors('name');

    expect(Unit::count())->toBe(1);
});

test('the same unit name can be used in a different property', function () {
    [$user, $account, $firstProperty, $unitType] = unitTestContext();
    $secondProperty = Property::factory()->for($account)->create();

    Unit::factory()->forProperty($firstProperty)->create(['name' => 'A1']);

    $this->actingAs($user)
        ->post(route('properties.units.store', $secondProperty), [
            'name' => 'A1',
            'unit_type_id' => $unitType->id,
        ])
        ->assertSessionHasNoErrors();

    expect(Unit::where('property_id', $secondProperty->id)->count())->toBe(1);
});

test('adding a unit requires a name and a unit type', function () {
    [$user, $account, $property] = unitTestContext();

    $this->actingAs($user)
        ->from(route('properties.units.create', $property))
        ->post(route('properties.units.store', $property), [
            'name' => '',
            'unit_type_id' => '',
        ])
        ->assertSessionHasErrors(['name', 'unit_type_id']);

    expect(Unit::count())->toBe(0);
});

test('an owner can update a unit and switching its type reprices it', function () {
    [$user, $account, $property] = unitTestContext();

    $unit = Unit::factory()->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Vacant,
        'monthly_rent' => 30000,
    ]);

    $newType = UnitType::factory()->forAccount($account)->create([
        'name' => 'One Bedroom',
        'monthly_rent' => 52000,
    ]);

    $this->actingAs($user)
        ->patch(route('properties.units.update', [$property, $unit]), [
            'name' => 'A1',
            'unit_type_id' => $newType->id,
            'status' => UnitStatus::Occupied->value,
        ])
        ->assertRedirect(route('properties.show', $property));

    expect($unit->refresh()->status)->toBe(UnitStatus::Occupied)
        ->and($unit->unit_type_id)->toBe($newType->id)
        ->and($unit->monthly_rent)->toBe('52000.00');
});

test('keeping the same type does not overwrite a unit rent changed by hand', function () {
    [$user, $account, $property, $unitType] = unitTestContext();

    $unit = Unit::factory()->ofType($unitType)->forProperty($property)->create([
        'name' => 'A1',
        'monthly_rent' => 47000,
    ]);

    $this->actingAs($user)
        ->patch(route('properties.units.update', [$property, $unit]), [
            'name' => 'A1',
            'unit_type_id' => $unitType->id,
            'status' => UnitStatus::Vacant->value,
        ])
        ->assertRedirect(route('properties.show', $property));

    expect($unit->refresh()->monthly_rent)->toBe('47000.00');
});

test('a unit from another property can not be edited through a property', function () {
    [$user, $account, $property] = unitTestContext();

    $otherAccount = Account::factory()->create();
    $otherProperty = Property::factory()->for($otherAccount)->create();
    $otherUnit = Unit::factory()->forProperty($otherProperty)->create();

    $this->actingAs($user)
        ->get(route('properties.units.edit', [$property, $otherUnit]))
        ->assertNotFound();
});

test('a property from another account is not found when managing units', function () {
    [$user, $account] = unitTestContext();

    $otherProperty = Property::factory()->create();
    $unitType = UnitType::factory()->forAccount($account)->create();

    $this->actingAs($user)
        ->post(route('properties.units.store', $otherProperty), [
            'name' => 'A1',
            'unit_type_id' => $unitType->id,
        ])
        ->assertNotFound();

    expect(Unit::withoutGlobalScopes()->count())->toBe(0);
});

test('deleting a unit soft deletes it', function () {
    [$user, $account, $property] = unitTestContext();

    $unit = Unit::factory()->forProperty($property)->create();

    $this->actingAs($user)
        ->delete(route('properties.units.destroy', [$property, $unit]))
        ->assertRedirect(route('properties.show', $property));

    $this->assertSoftDeleted($unit);
});
