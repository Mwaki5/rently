<?php

use App\Enums\AuditAction;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Read the visible text out of a dompdf response by inflating its content streams.
 */
function accountSettingsPdfText(string $pdf): string
{
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $matches);

    $text = '';

    foreach ($matches[1] as $stream) {
        $decoded = @gzuncompress($stream);

        if ($decoded === false || ! str_contains($decoded, 'BT') || ! preg_match('/\/[A-Za-z0-9_.-]+\s+[\d.]+\s+Tf\b/', $decoded)) {
            continue;
        }

        preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/s', $decoded, $literals);

        foreach ($literals[0] as $literal) {
            $value = preg_replace('/\\\\([()\\\\])/', '$1', substr($literal, 1, -1));

            if (str_contains($value, "\x00")) {
                $value = mb_convert_encoding($value, 'UTF-8', 'UTF-16BE');
            }

            $text .= $value."\n";
        }
    }

    return $text;
}

/**
 * @return array{0: User, 1: Account}
 */
function accountSettingsContext(): array
{
    $account = Account::factory()->organisation()->create();
    $owner = User::factory()->for($account)->owner()->create();

    return [$owner, $account];
}

test('guests and non-owners cannot manage account settings', function () {
    $owner = User::factory()->owner()->create();
    $tenant = User::factory()->for($owner->account)->tenant()->create();

    $this->get(route('account.settings.edit'))->assertRedirect(route('login'));
    $this->patch(route('account.settings.update'), ['name' => 'Blocked'])->assertRedirect(route('login'));

    $this->actingAs($tenant)
        ->get(route('account.settings.edit'))
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($tenant)
        ->patch(route('account.settings.update'), ['name' => 'Blocked'])
        ->assertRedirect(route('profile.edit'));
});

test('an owner can view and update account branding and contact details', function () {
    [$owner, $account] = accountSettingsContext();
    $account->update(['name' => 'Old Portfolio']);

    $this->actingAs($owner)
        ->get(route('account.settings.edit'))
        ->assertOk()
        ->assertSee('Account settings')
        ->assertSee('Old Portfolio');

    $this->actingAs($owner)
        ->patch(route('account.settings.update'), [
            'name' => '  Summit Properties  ',
            'email' => 'HELLO@EXAMPLE.TEST',
            'phone' => '+254 (712) 345-678',
            'address' => " 12 Riverside Drive\nNairobi ",
            'registration_number' => ' PVT-1234 ',
        ])
        ->assertRedirect(route('account.settings.edit'))
        ->assertSessionHas('success', 'Account settings updated.');

    $account->refresh();

    expect($account->name)->toBe('Summit Properties')
        ->and($account->email)->toBe('hello@example.test')
        ->and($account->phone)->toBe('+254712345678')
        ->and($account->address)->toBe("12 Riverside Drive\nNairobi")
        ->and($account->registration_number)->toBe('PVT-1234');

    $activity = $account->activities()
        ->where('event', AuditAction::AccountSettingsUpdated->value)
        ->sole();

    expect($activity->description)->toContain('Updated account settings')
        ->and($activity->properties['fields'])->toContain('name', 'email', 'phone', 'address', 'registration_number')
        ->and($activity->properties['actor_name'])->toBe($owner->name);
});

test('an owner can upload, replace and remove the account logo', function () {
    Storage::fake('public');
    [$owner, $account] = accountSettingsContext();

    $this->actingAs($owner)
        ->patch(route('account.settings.update'), [
            'name' => $account->name,
            'logo' => UploadedFile::fake()->image('first-logo.png', 120, 60),
        ])
        ->assertRedirect(route('account.settings.edit'))
        ->assertSessionHasNoErrors();

    $account->refresh();
    $firstLogo = $account->logo_path;

    expect($firstLogo)->not->toBeNull()
        ->toStartWith('account-logos/');
    Storage::disk('public')->assertExists($firstLogo);

    $this->actingAs($owner)
        ->get(route('account.settings.edit'))
        ->assertOk()
        ->assertSee('Remove current logo');

    $this->actingAs($owner)
        ->patch(route('account.settings.update'), [
            'name' => $account->name,
            'logo' => UploadedFile::fake()->image('second-logo.png', 120, 60),
        ])
        ->assertRedirect(route('account.settings.edit'))
        ->assertSessionHasNoErrors();

    $account->refresh();
    $secondLogo = $account->logo_path;

    expect($secondLogo)->not->toBeNull()
        ->not->toBe($firstLogo);
    Storage::disk('public')->assertMissing($firstLogo);
    Storage::disk('public')->assertExists($secondLogo);

    $this->actingAs($owner)
        ->patch(route('account.settings.update'), [
            'name' => $account->name,
            'remove_logo' => '1',
        ])
        ->assertRedirect(route('account.settings.edit'))
        ->assertSessionHasNoErrors();

    expect($account->refresh()->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($secondLogo);
});

test('account settings validation rejects invalid contact details and logo files', function () {
    [$owner, $account] = accountSettingsContext();
    $originalName = $account->name;

    $this->actingAs($owner)
        ->from(route('account.settings.edit'))
        ->patch(route('account.settings.update'), [
            'name' => '',
            'email' => 'not-an-email',
            'phone' => '123',
            'logo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])
        ->assertRedirect(route('account.settings.edit'))
        ->assertSessionHasErrors([
            'phone' => 'Enter a valid phone number with 7 to 15 digits.',
        ])
        ->assertSessionHasErrors(['name', 'email', 'logo']);

    expect($account->refresh()->name)->toBe($originalName)
        ->and($account->email)->toBeNull()
        ->and($account->phone)->toBeNull()
        ->and($account->logo_path)->toBeNull();
});

test('account branding appears on invoices, receipts and reports', function () {
    [$owner, $account] = accountSettingsContext();

    $account->update([
        'name' => 'Summit Estates Ltd',
        'email' => 'billing@summit.test',
        'phone' => '+254712000111',
        'address' => '12 Riverside Drive, Nairobi',
        'registration_number' => 'PVT-999',
    ]);

    $property = Property::factory()->for($account)->create(['name' => 'Riverside Court']);
    $unitType = UnitType::factory()->forAccount($account)->create(['monthly_rent' => 45000]);
    $unit = Unit::factory()->ofType($unitType)->forProperty($property)->create(['name' => 'A1']);
    $tenant = Tenant::factory()->forUnit($unit)->create(['name' => 'Grace Wanjiku']);
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create(['monthly_rent' => 45000]);
    $invoice = Invoice::factory()->forLease($lease)->create([
        'number' => 'INV-BRAND-1',
        'total_amount' => 45000,
    ]);
    $payment = Payment::factory()->forInvoice($invoice)->create([
        'number' => 'RCT-BRAND-1',
        'amount' => 45000,
        'status' => PaymentStatus::Settled,
    ]);

    $brandingMarkers = [
        'Summit Estates Ltd',
        '12 Riverside Drive, Nairobi',
        '+254712000111',
        'billing@summit.test',
        'Registration: PVT-999',
    ];

    $responses = [
        $this->actingAs($owner)->get(route('invoices.pdf', $invoice)),
        $this->actingAs($owner)->get(route('payments.receipt', $payment)),
        $this->actingAs($owner)->get(route('properties.report')),
    ];

    foreach ($responses as $response) {
        $response->assertOk()->assertHeader('content-type', 'application/pdf');

        $text = accountSettingsPdfText($response->getContent());

        foreach ($brandingMarkers as $marker) {
            expect($text)->toContain($marker);
        }
    }
});

test('uploaded account logo is exposed as a data uri for documents', function () {
    Storage::fake('public');
    [$owner, $account] = accountSettingsContext();

    $this->actingAs($owner)
        ->patch(route('account.settings.update'), [
            'name' => $account->name,
            'logo' => UploadedFile::fake()->image('brand.png', 80, 40),
        ])
        ->assertSessionHasNoErrors();

    $dataUri = $account->refresh()->logoDataUri();

    expect($dataUri)->not->toBeNull()
        ->toStartWith('data:image/png;base64,');
});
