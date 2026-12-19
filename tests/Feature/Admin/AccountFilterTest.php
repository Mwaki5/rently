<?php

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Models\Account;
use App\Models\User;

/**
 * @return array{0: User, 1: Account, 2: Account, 3: Account, 4: Account}
 */
function accountFilterContext(): array
{
    $admin = User::factory()->superAdmin()->create();

    $summit = Account::factory()->organisation()->create([
        'name' => 'Summit Holdings',
        'email' => 'summit@holdings.test',
        'phone' => '+254700111222',
        'registration_number' => 'REG-ALPHA',
    ]);
    User::factory()->for($summit)->owner()->create([
        'name' => 'Owner Alpha',
        'email' => 'owner.alpha@example.test',
    ]);

    $pending = Account::factory()->organisation()->pending()->create([
        'name' => 'Pending Estates',
    ]);
    User::factory()->for($pending)->owner()->create([
        'name' => 'Pending Owner',
        'email' => 'pending.owner@example.test',
    ]);

    $suspended = Account::factory()->suspended()->create([
        'name' => 'Solo Landlord',
        'type' => AccountType::Individual,
    ]);
    User::factory()->for($suspended)->owner()->create(['name' => 'Solo Owner']);

    $quiet = Account::factory()->create([
        'name' => 'Quiet Cottage',
        'type' => AccountType::Individual,
    ]);
    User::factory()->for($quiet)->owner()->create(['name' => 'Quiet Owner']);

    return [$admin, $summit, $pending, $suspended, $quiet];
}

test('a super admin can search accounts by account or owner details', function (string $term, string $expectedName) {
    [$admin, $summit] = accountFilterContext();

    $this->actingAs($admin)
        ->get(route('admin.accounts.index', ['q' => $term]))
        ->assertOk()
        ->assertSee($expectedName)
        ->assertDontSee('Pending Estates')
        ->assertDontSee('Solo Landlord')
        ->assertDontSee('Quiet Cottage')
        ->assertViewHas('accounts', fn ($accounts): bool => $accounts->total() === 1
            && $accounts->pluck('id')->all() === [$summit->id]);
})->with([
    'account name' => ['summit holdings', 'Summit Holdings'],
    'account email in any case' => ['SUMMIT@HOLDINGS.TEST', 'Summit Holdings'],
    'account phone' => ['+254700111222', 'Summit Holdings'],
    'registration number' => ['reg-alpha', 'Summit Holdings'],
    'owner name' => ['owner alpha', 'Summit Holdings'],
    'owner email' => ['owner.alpha@example.test', 'Summit Holdings'],
]);

test('a super admin can filter accounts by status and type', function () {
    [$admin, $summit, $pending, $suspended, $quiet] = accountFilterContext();

    $this->actingAs($admin)
        ->get(route('admin.accounts.index', ['status' => AccountStatus::Pending->value]))
        ->assertOk()
        ->assertSee('Pending Estates')
        ->assertDontSee('Summit Holdings')
        ->assertDontSee('Solo Landlord')
        ->assertViewHas('accounts', fn ($accounts): bool => $accounts->total() === 1
            && $accounts->pluck('id')->all() === [$pending->id]);

    $this->actingAs($admin)
        ->get(route('admin.accounts.index', ['type' => AccountType::Individual->value]))
        ->assertOk()
        ->assertSee('Solo Landlord')
        ->assertSee('Quiet Cottage')
        ->assertDontSee('Summit Holdings')
        ->assertDontSee('Pending Estates')
        ->assertViewHas('accounts', fn ($accounts): bool => $accounts->total() === 2
            && $accounts->pluck('id')->sort()->values()->all() === collect([$suspended->id, $quiet->id])->sort()->values()->all());

    $this->actingAs($admin)
        ->get(route('admin.accounts.index', [
            'status' => AccountStatus::Active->value,
            'type' => AccountType::Organisation->value,
        ]))
        ->assertOk()
        ->assertSee('Summit Holdings')
        ->assertDontSee('Pending Estates')
        ->assertDontSee('Solo Landlord')
        ->assertDontSee('Quiet Cottage')
        ->assertViewHas('accounts', fn ($accounts): bool => $accounts->total() === 1
            && $accounts->pluck('id')->all() === [$summit->id]);
});

test('unknown account status and type filters are ignored', function () {
    [$admin, $summit, $pending, $suspended, $quiet] = accountFilterContext();

    $this->actingAs($admin)
        ->get(route('admin.accounts.index', [
            'status' => 'unknown-status',
            'type' => 'unknown-type',
        ]))
        ->assertOk()
        ->assertSee('Summit Holdings')
        ->assertSee('Pending Estates')
        ->assertSee('Solo Landlord')
        ->assertSee('Quiet Cottage')
        ->assertViewHas('accounts', fn ($accounts): bool => $accounts->total() === 4
            && $accounts->pluck('id')->sort()->values()->all() === collect([
                $summit->id,
                $pending->id,
                $suspended->id,
                $quiet->id,
            ])->sort()->values()->all());
});
