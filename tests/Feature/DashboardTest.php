<?php

use App\Enums\UnitStatus;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;

test('guests are redirected to login from the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the dashboard summarises the authenticated account', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();

    $firstProperty = Property::factory()->for($account)->create();
    $secondProperty = Property::factory()->for($account)->create();

    Unit::factory()->forProperty($firstProperty)->create([
        'status' => UnitStatus::Vacant,
        'monthly_rent' => 30000,
    ]);

    Unit::factory()->forProperty($firstProperty)->create([
        'status' => UnitStatus::Occupied,
        'monthly_rent' => 48000,
    ]);

    Unit::factory()->forProperty($secondProperty)->create([
        'status' => UnitStatus::Reserved,
        'monthly_rent' => 20000,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('stats', fn (array $stats): bool => $stats['properties'] === 2
            && $stats['units'] === 3
            && $stats['vacant'] === 1
            && $stats['occupied'] === 1
            && $stats['occupancy_rate'] === 33
            && $stats['expected_monthly_rent'] === 48000.0
            && $stats['collected'] === 0.0
            && $stats['collected_progress'] === 0
            && $stats['outstanding'] === 0.0
            && $stats['deposits_held'] === 0.0)
        ->assertSee($firstProperty->name)
        ->assertSee($secondProperty->name);
});

test('the dashboard guides a new owner through rental setup in order', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('New to Rently?')
        ->assertSee('View setup guide')
        ->assertSee('Set up your rental portfolio')
        ->assertSee('Add a property')
        ->assertSee('Create a unit type')
        ->assertSee('Add your units')
        ->assertSee('Start your first lease')
        ->assertSee('Record your first payment')
        ->assertSee('Sunrise Apartments')
        ->assertSee('Jane Wanjiku')
        ->assertDontSee('setup-checklist-heading')
        ->assertViewHas('setupCompleteCount', 0);
});

test('the dashboard does not include properties or units from another account', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();

    $otherProperty = Property::factory()->create(['name' => 'Other Account Property']);
    Unit::factory()->forProperty($otherProperty)->create(['status' => UnitStatus::Occupied]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('stats', fn (array $stats): bool => $stats['properties'] === 0
            && $stats['units'] === 0
            && $stats['occupancy_rate'] === 0
            && $stats['expected_monthly_rent'] === 0.0)
        ->assertDontSee('Other Account Property');
});
