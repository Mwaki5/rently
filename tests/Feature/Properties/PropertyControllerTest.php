<?php

use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;

test('guests are redirected to login from the property pages', function () {
    $this->get(route('properties.index'))->assertRedirect(route('login'));
    $this->get(route('properties.create'))->assertRedirect(route('login'));
});

test('the index only lists properties that belong to the authenticated account', function () {
    $user = User::factory()->create();
    $account = Account::findOrFail($user->account_id);

    $property = Property::factory()->for($account)->create(['name' => 'Mine Apartments']);

    $otherProperty = Property::factory()->create(['name' => 'Someone Else Apartments']);

    $this->actingAs($user)
        ->get(route('properties.index'))
        ->assertOk()
        ->assertSee('Mine Apartments')
        ->assertSee('property-create', false)
        ->assertSee('property-edit-'.$property->id, false)
        ->assertDontSee($otherProperty->name);
});

test('an owner can search properties by name or location', function () {
    $user = User::factory()->create();
    $account = Account::findOrFail($user->account_id);

    $property = Property::factory()->for($account)->create([
        'name' => 'Cedar Court',
        'city' => 'Nairobi',
    ]);
    Property::factory()->for($account)->create(['name' => 'Lakeside House']);

    $this->actingAs($user)
        ->get(route('properties.index', ['q' => 'NAIROBI']))
        ->assertOk()
        ->assertSee($property->name)
        ->assertDontSee('Lakeside House');
});

test('an owner can create a property for their account', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('properties.store'), [
        'name' => '  Riverside Court  ',
        'address_line' => '  12 River Road  ',
        'city' => 'Nairobi',
        'description' => 'A quiet block near the river.',
    ]);

    $property = Property::sole();

    $response->assertRedirect(route('properties.show', $property));

    expect($property->account_id)->toBe($user->account_id)
        ->and($property->name)->toBe('Riverside Court')
        ->and($property->address_line)->toBe('12 River Road');
});

test('creating a property requires a name', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('properties.create'))
        ->post(route('properties.store'), [
            'name' => '',
        ])
        ->assertRedirect(route('properties.create'))
        ->assertSessionHasErrors(['name']);

    expect(Property::withoutGlobalScopes()->count())->toBe(0);
});

test('an owner can view their own property with its units', function () {
    $user = User::factory()->create();
    $account = Account::findOrFail($user->account_id);

    $property = Property::factory()->for($account)->create();
    $unit = Unit::factory()->forProperty($property)->create(['name' => 'A1']);

    $this->actingAs($user)
        ->get(route('properties.show', $property))
        ->assertOk()
        ->assertSee($property->name)
        ->assertSee('A1')
        ->assertSee('unit-create', false)
        ->assertSee('unit-edit-'.$unit->id, false)
        ->assertSee('unit-delete-'.$unit->id, false);
});

test('a property unit list is paginated with navigation links', function () {
    $user = User::factory()->create();
    $property = Property::factory()->for($user->account)->create();

    Unit::factory()->forProperty($property)->count(16)->sequence(
        fn ($sequence): array => ['name' => 'Unit '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT)],
    )->create();

    $this->actingAs($user)
        ->get(route('properties.show', $property))
        ->assertOk()
        ->assertSee('units_page=2')
        ->assertViewHas('units', fn ($units): bool => $units->count() === 15 && $units->total() === 16);
});

test('a property from another account is not found', function () {
    $user = User::factory()->create();

    $otherProperty = Property::factory()->create();

    $this->actingAs($user)
        ->get(route('properties.show', $otherProperty))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('properties.edit', $otherProperty))
        ->assertNotFound();
});

test('an owner can update their own property', function () {
    $user = User::factory()->create();
    $account = Account::findOrFail($user->account_id);

    $property = Property::factory()->for($account)->create(['name' => 'Old Name']);

    $this->actingAs($user)
        ->patch(route('properties.update', $property), [
            'name' => 'New Name',
            'address_line' => $property->address_line,
            'city' => $property->city,
        ])
        ->assertRedirect(route('properties.show', $property));

    expect($property->refresh()->name)->toBe('New Name');
});

test('an owner can not update a property from another account', function () {
    $user = User::factory()->create();

    $otherProperty = Property::factory()->create(['name' => 'Untouched']);

    $this->actingAs($user)
        ->patch(route('properties.update', $otherProperty), [
            'name' => 'Changed',
            'address_line' => $otherProperty->address_line,
        ])
        ->assertNotFound();

    expect($otherProperty->refresh()->name)->toBe('Untouched');
});

test('deleting a property soft deletes it and its units', function () {
    $user = User::factory()->create();
    $account = Account::findOrFail($user->account_id);

    $property = Property::factory()->for($account)->create();
    $unit = Unit::factory()->forProperty($property)->create();

    $this->actingAs($user)
        ->delete(route('properties.destroy', $property))
        ->assertRedirect(route('properties.index'));

    $this->assertSoftDeleted($property);

    expect(Unit::withTrashed()->find($unit->id)->trashed())->toBeTrue();
});
