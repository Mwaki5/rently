<?php

use App\Enums\AuditAction;
use App\Models\Account;
use App\Models\User;
use App\Support\AuditLogger;

test('guests and non-owners cannot view the owner audit log', function () {
    $owner = User::factory()->owner()->create();
    $tenant = User::factory()->for($owner->account)->tenant()->create();

    $this->get(route('audit-logs.index'))->assertRedirect(route('login'));

    $this->actingAs($tenant)
        ->get(route('audit-logs.index'))
        ->assertRedirect(route('profile.edit'));
});

test('an owner audit log can be filtered by action and date range', function () {
    $account = Account::factory()->create();
    $owner = User::factory()->for($account)->owner()->create(['name' => 'Owner One']);
    $otherAccount = Account::factory()->create();
    $logger = app(AuditLogger::class);

    $this->travelTo('2026-01-10 09:00:00');
    $logger->log(AuditAction::PropertyCreated, $account, 'Created Alpha Property', actor: $owner);

    $this->travelTo('2026-02-10 09:00:00');
    $logger->log(AuditAction::PropertyUpdated, $account, 'Updated Beta Property', actor: $owner);

    $this->travelTo('2026-03-10 09:00:00');
    $logger->log(AuditAction::PropertyDeleted, $account, 'Deleted Gamma Property', actor: $owner);
    $logger->log(AuditAction::PropertyCreated, $otherAccount, 'Other Account Activity', actor: $owner);
    $this->travelBack();

    $this->actingAs($owner)
        ->get(route('audit-logs.index', ['action' => AuditAction::PropertyCreated->value]))
        ->assertOk()
        ->assertSee('Created Alpha Property')
        ->assertDontSee('Updated Beta Property')
        ->assertDontSee('Deleted Gamma Property')
        ->assertDontSee('Other Account Activity')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);

    $this->actingAs($owner)
        ->get(route('audit-logs.index', ['from' => '2026-02-01', 'to' => '2026-02-28']))
        ->assertOk()
        ->assertSee('Updated Beta Property')
        ->assertDontSee('Created Alpha Property')
        ->assertDontSee('Deleted Gamma Property')
        ->assertDontSee('Other Account Activity')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);

    $this->actingAs($owner)
        ->get(route('audit-logs.index', ['action' => AuditAction::PropertyDeleted->value, 'from' => '2026-03-01']))
        ->assertOk()
        ->assertSee('Deleted Gamma Property')
        ->assertDontSee('Updated Beta Property')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 1);
});

test('invalid owner audit filters are ignored', function () {
    $account = Account::factory()->create();
    $owner = User::factory()->for($account)->owner()->create();
    $logger = app(AuditLogger::class);

    $logger->log(AuditAction::PropertyCreated, $account, 'Created Alpha Property', actor: $owner);
    $logger->log(AuditAction::TenantCreated, $account, 'Added Beta Tenant', actor: $owner);

    $this->actingAs($owner)
        ->get(route('audit-logs.index', [
            'action' => 'not-an-action',
            'from' => '2026-02-30',
            'to' => 'not-a-date',
        ]))
        ->assertOk()
        ->assertSee('Created Alpha Property')
        ->assertSee('Added Beta Tenant')
        ->assertViewHas('activities', fn ($activities): bool => $activities->total() === 2);
});
