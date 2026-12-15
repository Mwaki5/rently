<?php

use App\Enums\UnitStatus;
use App\Enums\UnitType;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;

/**
 * @return array{0: User, 1: Account, 2: Property}
 */
function unitTestContext(): array
{
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();
    $property = Property::factory()->for($account)->create();

    return [$user, $account, $property];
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

test('an owner can add a unit to their property', function () {
    [$user, $account, $property] = unitTestContext();

    $response = $this->actingAs($user)->post(route('properties.units.store', $property), [
        'name' => '  A1  ',
        'unit_type' => UnitType::TwoBDR->value,
        'monthly_rent' => 45000,
        'description' => 'Corner unit.',
    ]);

    $unit = Unit::sole();

    $response->assertRedirect(route('properties.show', $property));

    expect($unit->account_id)->toBe($account->id)
        ->and($unit->property_id)->toBe($property->id)
        ->and($unit->name)->toBe('A1')
        ->and($unit->unit_type)->toBe(UnitType::TwoBDR)
        ->and($unit->status)->toBe(UnitStatus::Vacant)
        ->and($unit->monthly_rent)->toBe('45000.00');
});

test('unit names must be unique within a property', function () {
    [$user, $account, $property] = unitTestContext();

    Unit::factory()->forProperty($property)->create(['name' => 'A1']);

    $this->actingAs($user)
        ->from(route('properties.units.create', $property))
        ->post(route('properties.units.store', $property), [
            'name' => 'A1',
            'unit_type' => UnitType::Single->value,
            'monthly_rent' => 30000,
        ])
        ->assertRedirect(route('properties.units.create', $property))
        ->assertSessionHasErrors('name');

    expect(Unit::count())->toBe(1);
});

test('the same unit name can be used in a different property', function () {
    [$user, $account, $firstProperty] = unitTestContext();
    $secondProperty = Property::factory()->for($account)->create();

    Unit::factory()->forProperty($firstProperty)->create(['name' => 'A1']);

    $this->actingAs($user)
        ->post(route('properties.units.store', $secondProperty), [
            'name' => 'A1',
            'unit_type' => UnitType::Single->value,
            'monthly_rent' => 30000,
        ])
        ->assertSessionHasNoErrors();

    expect(Unit::where('property_id', $secondProperty->id)->count())->toBe(1);
});

test('adding a unit requires a name, rent and unit type', function () {
    [$user, $account, $property] = unitTestContext();

    $this->actingAs($user)
        ->from(route('properties.units.create', $property))
        ->post(route('properties.units.store', $property), [
            'name' => '',
            'monthly_rent' => '',
            'unit_type' => 'unknown',
        ])
        ->assertSessionHasErrors(['name', 'monthly_rent', 'unit_type']);

    expect(Unit::count())->toBe(0);
});

test('an owner can update a unit', function () {
    [$user, $account, $property] = unitTestContext();

    $unit = Unit::factory()->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Vacant,
    ]);

    $this->actingAs($user)
        ->patch(route('properties.units.update', [$property, $unit]), [
            'name' => 'A1',
            'unit_type' => UnitType::OneBDR->value,
            'monthly_rent' => 52000,
            'status' => UnitStatus::Occupied->value,
        ])
        ->assertRedirect(route('properties.show', $property));

    expect($unit->refresh()->status)->toBe(UnitStatus::Occupied)
        ->and($unit->monthly_rent)->toBe('52000.00');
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
    $user = User::factory()->create();

    $otherProperty = Property::factory()->create();

    $this->actingAs($user)
        ->post(route('properties.units.store', $otherProperty), [
            'name' => 'A1',
            'unit_type' => UnitType::Single->value,
            'monthly_rent' => 30000,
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
