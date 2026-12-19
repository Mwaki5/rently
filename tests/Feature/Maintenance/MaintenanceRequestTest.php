<?php

use App\Enums\AuditAction;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Http\Middleware\PreventImpersonationWrites;
use App\Models\Account;
use App\Models\MaintenanceRequest;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array{0: User, 1: Account, 2: Property, 3: Unit, 4: Tenant}
 */
function maintenanceContext(): array
{
    $account = Account::factory()->create();
    $owner = User::factory()->for($account)->owner()->create();
    $property = Property::factory()->for($account)->create([
        'name' => 'Riverside Court',
    ]);
    $unitType = UnitType::factory()->forAccount($account)->create([
        'name' => 'Studio',
        'monthly_rent' => 30000,
    ]);
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->occupied()->create([
        'name' => 'A1',
    ]);
    $tenant = Tenant::factory()->forUnit($unit)->create([
        'name' => 'Grace Wanjiku',
    ]);

    return [$owner, $account, $property, $unit, $tenant];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function maintenancePayload(Unit $unit, ?Tenant $tenant = null, array $overrides = []): array
{
    return [
        'unit_id' => $unit->id,
        'tenant_id' => $tenant?->id,
        'title' => 'Leaking kitchen tap',
        'description' => 'Kitchen sink dripping onto the floor.',
        'priority' => MaintenancePriority::High->value,
        ...$overrides,
    ];
}

test('guests and non-owners cannot manage maintenance requests', function () {
    [$owner, $account, , $unit, $tenant] = maintenanceContext();
    $maintenanceRequest = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create();
    $tenantUser = User::factory()->for($account)->tenant()->create();
    $admin = User::factory()->superAdmin()->create();

    $this->get(route('maintenance-requests.index'))->assertRedirect(route('login'));
    $this->get(route('maintenance-requests.create'))->assertRedirect(route('login'));
    $this->post(route('maintenance-requests.store'), [])->assertRedirect(route('login'));
    $this->get(route('maintenance-requests.edit', $maintenanceRequest))->assertRedirect(route('login'));
    $this->patch(route('maintenance-requests.update', $maintenanceRequest), [])->assertRedirect(route('login'));
    $this->delete(route('maintenance-requests.destroy', $maintenanceRequest))->assertRedirect(route('login'));
    $this->get(route('maintenance-requests.attachment', $maintenanceRequest))->assertRedirect(route('login'));

    foreach ([$tenantUser, $admin] as $user) {
        $home = route($user->homeRouteName());

        $this->actingAs($user)->get(route('maintenance-requests.index'))->assertRedirect($home);
        $this->actingAs($user)->get(route('maintenance-requests.create'))->assertRedirect($home);
        $this->actingAs($user)->post(route('maintenance-requests.store'), [])->assertRedirect($home);
        $this->actingAs($user)->get(route('maintenance-requests.edit', $maintenanceRequest))->assertRedirect($home);
        $this->actingAs($user)->patch(route('maintenance-requests.update', $maintenanceRequest), [])->assertRedirect($home);
        $this->actingAs($user)->delete(route('maintenance-requests.destroy', $maintenanceRequest))->assertRedirect($home);
        $this->actingAs($user)->get(route('maintenance-requests.attachment', $maintenanceRequest))->assertRedirect($home);
    }
});

test('an owner can log a maintenance request with an attachment and an audit entry', function () {
    Storage::fake('local');
    [$owner, $account, $property, $unit, $tenant] = maintenanceContext();
    $foreignUnit = Unit::factory()->create(['name' => 'Foreign Unit']);
    $foreignTenant = Tenant::factory()->forUnit($foreignUnit)->create(['name' => 'Foreign Tenant']);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.create'))
        ->assertOk()
        ->assertSee($property->name)
        ->assertSee($unit->name)
        ->assertSee($tenant->name)
        ->assertDontSee('Foreign Unit')
        ->assertDontSee('Foreign Tenant');

    $response = $this->actingAs($owner)->post(route('maintenance-requests.store'), maintenancePayload($unit, $tenant, [
        'title' => '  Leaking kitchen tap  ',
        'description' => '  Kitchen sink dripping onto the floor.  ',
        'priority' => MaintenancePriority::High->value,
        'attachment' => UploadedFile::fake()->image('leak-photo.png', 100, 100),
    ]));

    $response->assertRedirect(route('maintenance-requests.index'))
        ->assertSessionHas('success', 'Maintenance request logged.');

    $maintenanceRequest = MaintenanceRequest::query()->sole();

    expect($maintenanceRequest->account_id)->toBe($account->id)
        ->and($maintenanceRequest->unit_id)->toBe($unit->id)
        ->and($maintenanceRequest->tenant_id)->toBe($tenant->id)
        ->and($maintenanceRequest->title)->toBe('Leaking kitchen tap')
        ->and($maintenanceRequest->description)->toBe('Kitchen sink dripping onto the floor.')
        ->and($maintenanceRequest->priority)->toBe(MaintenancePriority::High)
        ->and($maintenanceRequest->status)->toBe(MaintenanceStatus::Open)
        ->and($maintenanceRequest->resolved_at)->toBeNull()
        ->and($maintenanceRequest->attachment_name)->toBe('leak-photo.png')
        ->and($maintenanceRequest->attachment_path)->toStartWith('maintenance-attachments/');

    Storage::disk('local')->assertExists($maintenanceRequest->attachment_path);

    $activity = $account->activities()
        ->where('event', AuditAction::MaintenanceRequestCreated->value)
        ->sole();

    expect($activity->description)->toBe('Logged maintenance request Leaking kitchen tap')
        ->and($activity->subject_id)->toBe($maintenanceRequest->id)
        ->and($activity->subject_type)->toBe($maintenanceRequest->getMorphClass())
        ->and($activity->properties['actor_name'])->toBe($owner->name)
        ->and($activity->properties['unit'])->toBe('A1')
        ->and($activity->properties['priority'])->toBe('High');
});

test('a maintenance request logged as resolved is timestamped immediately', function () {
    [$owner, , , $unit] = maintenanceContext();

    $this->travelTo('2026-04-01 09:30:00');

    $this->actingAs($owner)
        ->post(route('maintenance-requests.store'), maintenancePayload($unit, overrides: [
            'status' => MaintenanceStatus::Resolved->value,
        ]))
        ->assertRedirect(route('maintenance-requests.index'))
        ->assertSessionHasNoErrors();

    $this->travelBack();

    $maintenanceRequest = MaintenanceRequest::query()->sole();

    expect($maintenanceRequest->status)->toBe(MaintenanceStatus::Resolved)
        ->and($maintenanceRequest->resolved_at?->toDateTimeString())->toBe('2026-04-01 09:30:00');
});

test('maintenance request validation rejects missing fields, foreign records and unsafe attachments', function () {
    [$owner, $account] = maintenanceContext();
    $foreignUnit = Unit::factory()->create(['name' => 'Foreign Unit']);
    $foreignTenant = Tenant::factory()->forUnit($foreignUnit)->create(['name' => 'Foreign Tenant']);

    $this->actingAs($owner)
        ->from(route('maintenance-requests.create'))
        ->post(route('maintenance-requests.store'), [
            'unit_id' => $foreignUnit->id,
            'tenant_id' => $foreignTenant->id,
            'title' => '',
            'description' => '',
            'priority' => 'urgent-ish',
            'status' => 'done',
            'attachment' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])
        ->assertRedirect(route('maintenance-requests.create'))
        ->assertSessionHasErrors([
            'unit_id' => 'That unit does not belong to this account.',
            'tenant_id' => 'That tenant does not belong to this account.',
        ])
        ->assertSessionHasErrors(['title', 'description', 'priority', 'status', 'attachment']);

    expect(MaintenanceRequest::withoutGlobalScopes()->count())->toBe(0)
        ->and($account->activities()->where('event', AuditAction::MaintenanceRequestCreated->value)->exists())->toBeFalse();
});

test('the maintenance list is scoped to the account and can be filtered', function () {
    [$owner, $account, , $unit, $tenant] = maintenanceContext();
    $unitType = UnitType::factory()->forAccount($account)->create();
    $secondProperty = Property::factory()->for($account)->create(['name' => 'Hilltop Annex']);
    $secondUnit = Unit::factory()->forProperty($secondProperty)->ofType($unitType)->occupied()->create(['name' => 'B2']);
    $secondTenant = Tenant::factory()->forUnit($secondUnit)->create(['name' => 'Peter Otieno']);

    $leaking = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create([
        'title' => 'Kitchen sink leak',
        'description' => 'Sink dripping constantly.',
        'priority' => MaintenancePriority::High,
        'status' => MaintenanceStatus::Open,
    ]);
    $gate = MaintenanceRequest::factory()->forUnit($secondUnit)->forTenant($secondTenant)->create([
        'title' => 'Broken gate',
        'description' => 'Gate hinge snapped.',
        'priority' => MaintenancePriority::Low,
        'status' => MaintenanceStatus::InProgress,
    ]);
    $socket = MaintenanceRequest::factory()->forUnit($unit)->create([
        'title' => 'Faulty socket',
        'description' => 'Bedroom socket sparking.',
        'priority' => MaintenancePriority::Urgent,
        'status' => MaintenanceStatus::Resolved,
        'resolved_at' => now(),
    ]);

    $foreignUnit = Unit::factory()->create();
    MaintenanceRequest::factory()->forUnit($foreignUnit)->create(['title' => 'Foreign boiler issue']);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.index'))
        ->assertOk()
        ->assertSeeInOrder(['Kitchen sink leak', 'Broken gate', 'Faulty socket'])
        ->assertSee('Riverside Court')
        ->assertSee('Hilltop Annex')
        ->assertSee('Grace Wanjiku')
        ->assertSee('Peter Otieno')
        ->assertDontSee('Foreign boiler issue')
        ->assertViewHas('maintenanceRequests', fn ($requests): bool => $requests->total() === 3);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.index', ['status' => MaintenanceStatus::InProgress->value]))
        ->assertOk()
        ->assertSee('Broken gate')
        ->assertDontSee('Kitchen sink leak')
        ->assertDontSee('Faulty socket')
        ->assertViewHas('maintenanceRequests', fn ($requests): bool => $requests->total() === 1);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.index', ['status' => 'not-a-status']))
        ->assertOk()
        ->assertViewHas('maintenanceRequests', fn ($requests): bool => $requests->total() === 3);

    $searchCases = [
        ['sink dripping', $leaking, [$gate, $socket]],
        ['hilltop annex', $gate, [$leaking, $socket]],
        ['grace wanjiku', $leaking, [$gate, $socket]],
        ['b2', $gate, [$leaking, $socket]],
        ['faulty socket', $socket, [$leaking, $gate]],
    ];

    foreach ($searchCases as [$term, $visible, $hidden]) {
        $response = $this->actingAs($owner)
            ->get(route('maintenance-requests.index', ['q' => $term]))
            ->assertOk()
            ->assertSee($visible->title)
            ->assertViewHas('maintenanceRequests', fn ($requests): bool => $requests->total() === 1);

        foreach ($hidden as $request) {
            $response->assertDontSee($request->title);
        }
    }
});

test('an owner can update a maintenance request, track resolution time and edit its attachment', function () {
    Storage::fake('local');
    [$owner, $account, , $unit, $tenant] = maintenanceContext();
    $initialPath = UploadedFile::fake()->image('initial-photo.png', 60, 60)->store('maintenance-attachments', 'local');
    $maintenanceRequest = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create([
        'title' => 'Broken door',
        'description' => 'Door will not close.',
        'attachment_path' => $initialPath,
        'attachment_name' => 'initial-photo.png',
    ]);

    $this->travelTo('2026-04-01 10:00:00');

    $this->actingAs($owner)
        ->patch(route('maintenance-requests.update', $maintenanceRequest), maintenancePayload($unit, $tenant, [
            'title' => '  Fixed door  ',
            'description' => '  Door now closes smoothly.  ',
            'priority' => MaintenancePriority::Urgent->value,
            'status' => MaintenanceStatus::Resolved->value,
            'attachment' => UploadedFile::fake()->create('repair-report.pdf', 100, 'application/pdf'),
        ]))
        ->assertRedirect(route('maintenance-requests.index'))
        ->assertSessionHas('success', 'Maintenance request updated.');

    $maintenanceRequest->refresh();

    expect($maintenanceRequest->title)->toBe('Fixed door')
        ->and($maintenanceRequest->description)->toBe('Door now closes smoothly.')
        ->and($maintenanceRequest->priority)->toBe(MaintenancePriority::Urgent)
        ->and($maintenanceRequest->status)->toBe(MaintenanceStatus::Resolved)
        ->and($maintenanceRequest->resolved_at?->toDateTimeString())->toBe('2026-04-01 10:00:00')
        ->and($maintenanceRequest->attachment_name)->toBe('repair-report.pdf');

    Storage::disk('local')->assertMissing($initialPath);
    Storage::disk('local')->assertExists($maintenanceRequest->attachment_path);
    $replacementPath = $maintenanceRequest->attachment_path;

    $this->travelTo('2026-04-02 11:00:00');

    $this->actingAs($owner)
        ->patch(route('maintenance-requests.update', $maintenanceRequest), maintenancePayload($unit, $tenant, [
            'title' => 'Fixed door',
            'description' => 'Door now closes smoothly.',
            'priority' => MaintenancePriority::Urgent->value,
            'status' => MaintenanceStatus::InProgress->value,
        ]))
        ->assertRedirect(route('maintenance-requests.index'));

    $maintenanceRequest->refresh();

    expect($maintenanceRequest->status)->toBe(MaintenanceStatus::InProgress)
        ->and($maintenanceRequest->resolved_at)->toBeNull();

    $this->actingAs($owner)
        ->patch(route('maintenance-requests.update', $maintenanceRequest), maintenancePayload($unit, $tenant, [
            'title' => 'Fixed door',
            'description' => 'Door now closes smoothly.',
            'priority' => MaintenancePriority::Urgent->value,
            'status' => MaintenanceStatus::InProgress->value,
        ]))
        ->assertRedirect(route('maintenance-requests.index'));

    $this->travelBack();

    $activities = $account->activities()
        ->where('event', AuditAction::MaintenanceRequestUpdated->value)
        ->orderBy('id')
        ->get();

    expect($activities)->toHaveCount(2)
        ->and($activities[0]->description)->toBe('Updated maintenance request Fixed door')
        ->and($activities[0]->properties['status'])->toBe('Resolved')
        ->and($activities[0]->properties['fields'])->toContain('title', 'description', 'priority', 'status', 'resolved_at', 'attachment_path', 'attachment_name')
        ->and($activities[1]->properties['status'])->toBe('In progress');

    $maintenanceRequest->refresh();
    $this->actingAs($owner)
        ->patch(route('maintenance-requests.update', $maintenanceRequest), maintenancePayload($unit, $tenant, [
            'title' => 'Fixed door',
            'description' => 'Door now closes smoothly.',
            'priority' => MaintenancePriority::Urgent->value,
            'status' => MaintenanceStatus::InProgress->value,
            'remove_attachment' => '1',
        ]))
        ->assertRedirect(route('maintenance-requests.index'));

    expect($account->activities()->where('event', AuditAction::MaintenanceRequestUpdated->value)->count())->toBe(3)
        ->and($maintenanceRequest->refresh()->attachment_path)->toBeNull()
        ->and($maintenanceRequest->attachment_name)->toBeNull();
    Storage::disk('local')->assertMissing($replacementPath);
});

test('maintenance update validation rejects missing fields and foreign records', function () {
    [$owner, , , $unit, $tenant] = maintenanceContext();
    $maintenanceRequest = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create();
    $foreignUnit = Unit::factory()->create();
    $foreignTenant = Tenant::factory()->forUnit($foreignUnit)->create();

    $this->actingAs($owner)
        ->from(route('maintenance-requests.edit', $maintenanceRequest))
        ->patch(route('maintenance-requests.update', $maintenanceRequest), [
            'unit_id' => $foreignUnit->id,
            'tenant_id' => $foreignTenant->id,
            'title' => '',
            'description' => '',
            'priority' => 'invalid',
            'status' => '',
        ])
        ->assertRedirect(route('maintenance-requests.edit', $maintenanceRequest))
        ->assertSessionHasErrors([
            'unit_id' => 'That unit does not belong to this account.',
            'tenant_id' => 'That tenant does not belong to this account.',
        ])
        ->assertSessionHasErrors(['title', 'description', 'priority', 'status']);
});

test('owners cannot reach maintenance requests belonging to another account', function () {
    [$owner, , , $unit, $tenant] = maintenanceContext();
    $foreignRequest = MaintenanceRequest::factory()
        ->forUnit(Unit::factory()->create())
        ->create(['title' => 'Foreign maintenance']);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.index'))
        ->assertOk()
        ->assertDontSee('Foreign maintenance');

    $this->actingAs($owner)
        ->get(route('maintenance-requests.edit', $foreignRequest))
        ->assertNotFound();

    $this->actingAs($owner)
        ->patch(route('maintenance-requests.update', $foreignRequest), maintenancePayload($unit, $tenant))
        ->assertNotFound();

    $this->actingAs($owner)
        ->delete(route('maintenance-requests.destroy', $foreignRequest))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('maintenance-requests.attachment', $foreignRequest))
        ->assertNotFound();

    expect(MaintenanceRequest::withoutGlobalScopes()->whereKey($foreignRequest->id)->exists())->toBeTrue();
});

test('owners can download and remove maintenance attachments', function () {
    Storage::fake('local');
    [$owner, , , $unit, $tenant] = maintenanceContext();
    $path = UploadedFile::fake()->create('leak-note.pdf', 50, 'application/pdf')
        ->store('maintenance-attachments', 'local');
    $maintenanceRequest = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create([
        'attachment_path' => $path,
        'attachment_name' => 'leak-note.pdf',
    ]);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.attachment', $maintenanceRequest))
        ->assertOk()
        ->assertDownload('leak-note.pdf');

    $this->actingAs($owner)
        ->patch(route('maintenance-requests.update', $maintenanceRequest), maintenancePayload($unit, $tenant, [
            'title' => $maintenanceRequest->title,
            'description' => $maintenanceRequest->description,
            'priority' => $maintenanceRequest->priority->value,
            'status' => $maintenanceRequest->status->value,
            'remove_attachment' => '1',
        ]))
        ->assertRedirect(route('maintenance-requests.index'));

    $maintenanceRequest->refresh();

    expect($maintenanceRequest->attachment_path)->toBeNull()
        ->and($maintenanceRequest->attachment_name)->toBeNull();

    Storage::disk('local')->assertMissing($path);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.attachment', $maintenanceRequest))
        ->assertNotFound();

    $missingFileRequest = MaintenanceRequest::factory()->forUnit($unit)->create([
        'attachment_path' => 'maintenance-attachments/missing.pdf',
        'attachment_name' => 'missing.pdf',
    ]);

    $this->actingAs($owner)
        ->get(route('maintenance-requests.attachment', $missingFileRequest))
        ->assertNotFound();
});

test('an owner can delete a maintenance request and its attachment', function () {
    Storage::fake('local');
    [$owner, $account, , $unit, $tenant] = maintenanceContext();
    $path = UploadedFile::fake()->image('photo.png', 40, 40)->store('maintenance-attachments', 'local');
    $maintenanceRequest = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create([
        'title' => 'Broken window',
        'attachment_path' => $path,
        'attachment_name' => 'photo.png',
    ]);

    $this->actingAs($owner)
        ->delete(route('maintenance-requests.destroy', $maintenanceRequest))
        ->assertRedirect(route('maintenance-requests.index'))
        ->assertSessionHas('success', 'Maintenance request deleted.');

    expect(MaintenanceRequest::withoutGlobalScopes()->whereKey($maintenanceRequest->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($path);

    $activity = $account->activities()
        ->where('event', AuditAction::MaintenanceRequestDeleted->value)
        ->sole();

    expect($activity->description)->toBe('Deleted maintenance request Broken window')
        ->and($activity->properties['actor_name'])->toBe($owner->name);
});

test('impersonated owners can view maintenance requests but cannot change them', function () {
    Storage::fake('local');
    [$owner, $account, , $unit, $tenant] = maintenanceContext();
    $maintenanceRequest = MaintenanceRequest::factory()->forUnit($unit)->forTenant($tenant)->create([
        'title' => 'Leaking kitchen tap',
    ]);
    $admin = User::factory()->superAdmin()->create();
    $asImpersonatedOwner = fn () => $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id]);

    $asImpersonatedOwner()
        ->get(route('maintenance-requests.index'))
        ->assertOk()
        ->assertSee('Leaking kitchen tap')
        ->assertDontSee('Log request')
        ->assertDontSee('Edit Leaking kitchen tap')
        ->assertDontSee('Delete Leaking kitchen tap');

    $asImpersonatedOwner()
        ->get(route('maintenance-requests.create'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    $asImpersonatedOwner()
        ->get(route('maintenance-requests.edit', $maintenanceRequest))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    $asImpersonatedOwner()
        ->from(route('dashboard'))
        ->post(route('maintenance-requests.store'), maintenancePayload($unit, $tenant, ['title' => 'Should not exist']))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    $asImpersonatedOwner()
        ->from(route('dashboard'))
        ->patch(route('maintenance-requests.update', $maintenanceRequest), maintenancePayload($unit, $tenant, [
            'title' => 'Should not stick',
        ]))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    $asImpersonatedOwner()
        ->from(route('dashboard'))
        ->delete(route('maintenance-requests.destroy', $maintenanceRequest))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('error', PreventImpersonationWrites::MESSAGE);

    expect($account->maintenanceRequests()->count())->toBe(1)
        ->and($maintenanceRequest->refresh()->title)->toBe('Leaking kitchen tap');
});
