<?php

use App\Enums\AuditAction;
use App\Models\Account;
use App\Models\Impersonation;
use App\Models\User;
use App\Support\AuditLogger;

/**
 * @return array{0: User, 1: Account, 2: Account, 3: User, 4: User}
 */
function adminAuditContext(): array
{
    $admin = User::factory()->superAdmin()->create(['name' => 'Admin Controller']);
    $alpha = Account::factory()->create(['name' => 'Alpha Estates']);
    $beta = Account::factory()->create(['name' => 'Beta Estates']);
    $alphaOwner = User::factory()->for($alpha)->owner()->create(['name' => 'Alpha Owner']);
    $betaOwner = User::factory()->for($beta)->owner()->create(['name' => 'Beta Owner']);

    return [$admin, $alpha, $beta, $alphaOwner, $betaOwner];
}

test('only super admins can view global audit and impersonation pages', function () {
    $owner = User::factory()->owner()->create();
    $tenant = User::factory()->for($owner->account)->tenant()->create();

    $routes = [
        'admin.audit-logs.index',
        'admin.impersonations.index',
    ];

    foreach ($routes as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    foreach ($routes as $route) {
        $this->actingAs($owner)
            ->get(route($route))
            ->assertRedirect(route('dashboard'));
    }

    foreach ($routes as $route) {
        $this->actingAs($tenant)
            ->get(route($route))
            ->assertRedirect(route('profile.edit'));
    }
});

test('a super admin can review and filter audit activity across every account', function () {
    [$admin, $alpha, $beta, $alphaOwner, $betaOwner] = adminAuditContext();
    $logger = app(AuditLogger::class);

    $this->travelTo('2026-01-10 09:00:00');
    $logger->log(AuditAction::PropertyCreated, $alpha, 'Created Alpha Property', actor: $alphaOwner);

    $this->travelTo('2026-02-15 10:30:00');
    $logger->log(AuditAction::TenantCreated, $beta, 'Added Beta Tenant', actor: $betaOwner);

    $this->travelTo('2026-03-20 14:45:00');
    $logger->log(AuditAction::AccountSettingsUpdated, $alpha, 'Updated Account Settings Alpha', actor: $alphaOwner);
    $this->travelBack();

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertSee('Created Alpha Property')
        ->assertSee('Added Beta Tenant')
        ->assertSee('Updated Account Settings Alpha')
        ->assertSee('Alpha Estates')
        ->assertSee('Beta Estates')
        ->assertSee('Alpha Owner')
        ->assertSee('Beta Owner')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 3);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['account_id' => $alpha->id]))
        ->assertOk()
        ->assertSee('Created Alpha Property')
        ->assertSee('Updated Account Settings Alpha')
        ->assertDontSee('Added Beta Tenant')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 2);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['action' => AuditAction::TenantCreated->value]))
        ->assertOk()
        ->assertSee('Added Beta Tenant')
        ->assertDontSee('Created Alpha Property')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['q' => 'settings alpha']))
        ->assertOk()
        ->assertSee('Updated Account Settings Alpha')
        ->assertDontSee('Added Beta Tenant')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee('Added Beta Tenant')
        ->assertDontSee('Created Alpha Property')
        ->assertDontSee('Updated Account Settings Alpha')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);
});

test('invalid admin audit filters are ignored', function () {
    [$admin, $alpha, $beta, $alphaOwner, $betaOwner] = adminAuditContext();
    $logger = app(AuditLogger::class);

    $logger->log(AuditAction::PropertyCreated, $alpha, 'Created Alpha Property', actor: $alphaOwner);
    $logger->log(AuditAction::TenantCreated, $beta, 'Added Beta Tenant', actor: $betaOwner);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', [
            'action' => 'not-an-action',
            'account_id' => 'not-an-id',
            'from' => '2026-02-30',
            'to' => 'not-a-date',
        ]))
        ->assertOk()
        ->assertSee('Created Alpha Property')
        ->assertSee('Added Beta Tenant')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 2);
});

test('the admin account detail shows that account audit history', function () {
    [$admin, $alpha, $beta, $alphaOwner, $betaOwner] = adminAuditContext();
    $logger = app(AuditLogger::class);

    $logger->log(AuditAction::PropertyCreated, $alpha, 'Created Alpha Property', actor: $alphaOwner);
    $logger->log(AuditAction::TenantCreated, $beta, 'Added Beta Tenant', actor: $betaOwner);

    $this->actingAs($admin)
        ->get(route('admin.accounts.show', $alpha))
        ->assertOk()
        ->assertSee('Audit log')
        ->assertSee('Created Alpha Property')
        ->assertDontSee('Added Beta Tenant')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);
});

test('a super admin can review and search impersonation sessions', function () {
    [$admin, $alpha, $beta, $alphaOwner, $betaOwner] = adminAuditContext();
    $admin->update(['name' => 'First Admin']);

    $otherAdmin = User::factory()->superAdmin()->create(['name' => 'Second Admin']);

    Impersonation::create([
        'admin_id' => $admin->id,
        'target_user_id' => $alphaOwner->id,
        'started_at' => '2026-01-10 09:00:00',
        'ended_at' => '2026-01-10 10:00:00',
        'ip_address' => '10.0.0.10',
    ]);

    Impersonation::create([
        'admin_id' => $otherAdmin->id,
        'target_user_id' => $betaOwner->id,
        'started_at' => '2026-02-15 11:00:00',
        'ended_at' => null,
        'ip_address' => '10.0.0.20',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.impersonations.index'))
        ->assertOk()
        ->assertSee('First Admin')
        ->assertSee('Second Admin')
        ->assertSee('Alpha Owner')
        ->assertSee('Beta Owner')
        ->assertSee('Alpha Estates')
        ->assertSee('Beta Estates')
        ->assertSee('10.0.0.10')
        ->assertSee('10.0.0.20')
        ->assertSee('Active')
        ->assertViewHas('impersonations', fn ($impersonations): bool => $impersonations->total() === 2);

    $this->actingAs($admin)
        ->get(route('admin.impersonations.index', ['q' => 'second admin']))
        ->assertOk()
        ->assertSee('Second Admin')
        ->assertSee('Beta Owner')
        ->assertDontSee('Alpha Owner')
        ->assertDontSee('Alpha Estates')
        ->assertDontSee('10.0.0.10')
        ->assertViewHas('impersonations', fn ($impersonations): bool => $impersonations->total() === 1);

    $this->actingAs($admin)
        ->get(route('admin.impersonations.index', ['q' => 'beta estates']))
        ->assertOk()
        ->assertSee('Beta Owner')
        ->assertDontSee('Alpha Owner')
        ->assertViewHas('impersonations', fn ($impersonations): bool => $impersonations->total() === 1);
});
