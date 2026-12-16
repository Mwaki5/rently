<?php

use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;

/**
 * @return array{0: User, 1: Account}
 */
function unitTypeTestContext(): array
{
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();

    return [$user, $account];
}

test('guests are redirected to login when managing unit types', function () {
    $this->get(route('unit-types.index'))->assertRedirect(route('login'));
    $this->post(route('unit-types.store'))->assertRedirect(route('login'));
});

test('the unit types index only lists types in the authenticated account', function () {
    [$user, $account] = unitTypeTestContext();

    $type = UnitType::factory()->forAccount($account)->create(['name' => 'Bedsitter']);

    UnitType::factory()->create(['name' => 'Other Shop']);

    $this->actingAs($user)
        ->get(route('unit-types.index'))
        ->assertOk()
        ->assertSee('Bedsitter')
        ->assertSee('unit-type-edit-'.$type->id, false)
        ->assertSee('unit-type-delete-'.$type->id, false)
        ->assertDontSee('Other Shop');
});

test('the unit types index paginates the account unit types with navigation links', function () {
    [$user, $account] = unitTypeTestContext();

    UnitType::factory()->forAccount($account)->count(16)->sequence(
        fn ($sequence): array => ['name' => 'Unit type '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT)],
    )->create();

    $this->actingAs($user)
        ->get(route('unit-types.index'))
        ->assertOk()
        ->assertSee('page=2')
        ->assertViewHas('types', fn ($types): bool => $types->count() === 15 && $types->total() === 16);
});

test('an owner can add a unit type with rent and an optional deposit', function () {
    [$user, $account] = unitTypeTestContext();

    $this->actingAs($user)
        ->post(route('unit-types.store'), [
            'name' => '  Bedsitter  ',
            'monthly_rent' => 25000,
            'deposit_amount' => '',
            'description' => '  One room with a kitchenette.  ',
        ])
        ->assertRedirect(route('unit-types.index'))
        ->assertSessionHasNoErrors();

    $type = UnitType::sole();

    expect($type->account_id)->toBe($account->id)
        ->and($type->name)->toBe('Bedsitter')
        ->and($type->monthly_rent)->toBe('25000.00')
        ->and($type->deposit_amount)->toBe('0.00')
        ->and($type->description)->toBe('One room with a kitchenette.');
});

test('unit type names must be unique within an account but can repeat across accounts', function () {
    [$user, $account] = unitTypeTestContext();

    UnitType::factory()->forAccount($account)->create(['name' => 'Shop']);
    UnitType::factory()->create(['name' => 'Shop']);

    $this->actingAs($user)
        ->from(route('unit-types.index'))
        ->post(route('unit-types.store'), [
            'name' => 'Shop',
            'monthly_rent' => 30000,
        ])
        ->assertRedirect(route('unit-types.index'))
        ->assertSessionHasErrors('name');

    expect(UnitType::withoutGlobalScopes()->where('name', 'Shop')->count())->toBe(2);
});

test('adding a unit type requires a name and a monthly rent', function () {
    [$user] = unitTypeTestContext();

    $this->actingAs($user)
        ->from(route('unit-types.index'))
        ->post(route('unit-types.store'), [
            'name' => '',
            'monthly_rent' => '',
        ])
        ->assertSessionHasErrors(['name', 'monthly_rent']);

    expect(UnitType::count())->toBe(0);
});

test('updating a unit type reprices its vacant units but not occupied ones', function () {
    [$user, $account] = unitTypeTestContext();

    $property = Property::factory()->for($account)->create();

    $type = UnitType::factory()->forAccount($account)->create([
        'name' => 'One Bedroom',
        'monthly_rent' => 30000,
        'deposit_amount' => 30000,
    ]);

    $vacant = Unit::factory()->ofType($type)->forProperty($property)->create([
        'name' => 'A1',
        'status' => UnitStatus::Vacant,
    ]);

    $occupied = Unit::factory()->ofType($type)->forProperty($property)->create([
        'name' => 'A2',
        'status' => UnitStatus::Occupied,
    ]);

    $this->actingAs($user)
        ->patch(route('unit-types.update', $type), [
            'name' => 'One Bedroom',
            'monthly_rent' => 35000,
            'deposit_amount' => 35000,
        ])
        ->assertRedirect(route('unit-types.index'));

    expect($type->refresh()->monthly_rent)->toBe('35000.00')
        ->and($vacant->refresh()->monthly_rent)->toBe('35000.00')
        ->and($occupied->refresh()->monthly_rent)->toBe('30000.00');
});

test('a unit type used by a unit can not be deleted', function () {
    [$user, $account] = unitTypeTestContext();

    $property = Property::factory()->for($account)->create();
    $type = UnitType::factory()->forAccount($account)->create(['name' => 'Shop']);

    Unit::factory()->ofType($type)->forProperty($property)->create(['name' => 'S1']);

    $this->actingAs($user)
        ->delete(route('unit-types.destroy', $type))
        ->assertRedirect(route('unit-types.index'))
        ->assertSessionHas('error');

    expect(UnitType::whereKey($type->id)->exists())->toBeTrue();
});

test('an unused unit type can be deleted', function () {
    [$user, $account] = unitTypeTestContext();

    $type = UnitType::factory()->forAccount($account)->create(['name' => 'Shop']);

    $this->actingAs($user)
        ->delete(route('unit-types.destroy', $type))
        ->assertRedirect(route('unit-types.index'))
        ->assertSessionHas('success');

    expect(UnitType::whereKey($type->id)->exists())->toBeFalse();
});

test('unit types from another account are not found', function () {
    [$user] = unitTypeTestContext();

    $otherType = UnitType::factory()->create(['name' => 'Foreign Type']);

    $this->actingAs($user)->patch(route('unit-types.update', $otherType), [
        'name' => 'Changed',
        'monthly_rent' => 1000,
    ])->assertNotFound();

    $this->actingAs($user)->delete(route('unit-types.destroy', $otherType))->assertNotFound();

    expect($otherType->refresh()->name)->toBe('Foreign Type');
});
