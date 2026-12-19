<?php

use App\Models\Account;
use App\Models\Lease;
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
function leaseAgreementPdfText(string $pdf): string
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
 * @return array{0: User, 1: Account, 2: Lease, 3: Tenant, 4: Unit, 5: Property}
 */
function leaseAgreementContext(): array
{
    $account = Account::factory()->organisation()->create([
        'name' => 'Summit Estates Ltd',
        'email' => 'billing@summit.test',
        'phone' => '+254712000111',
        'address' => 'PO Box 1234, Nairobi',
        'registration_number' => 'PVT-999',
    ]);
    $owner = User::factory()->for($account)->owner()->create();
    $property = Property::factory()->for($account)->create([
        'name' => 'Riverside Court',
        'address_line' => '12 Riverside Drive',
        'city' => 'Nairobi',
        'region' => 'Nairobi County',
    ]);
    $unitType = UnitType::factory()->forAccount($account)->create([
        'name' => 'Two Bedroom',
        'monthly_rent' => 30000,
        'deposit_amount' => 45000,
    ]);
    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->occupied()->create([
        'name' => 'A1',
    ]);
    $tenant = Tenant::factory()->forUnit($unit)->create([
        'name' => 'Grace Wanjiku',
        'email' => 'grace@example.test',
        'phone' => '+254712345678',
        'id_number' => '28374651',
        'next_of_kin_name' => 'Mary Wanjiku',
        'next_of_kin_phone' => '+254733555666',
    ]);
    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create([
        'starts_on' => '2026-01-15',
        'ends_on' => '2027-01-14',
        'monthly_rent' => 30000,
        'deposit_amount' => 45000,
        'notes' => 'No loud pets after 10pm.',
    ]);

    return [$owner, $account, $lease, $tenant, $unit, $property];
}

test('guests and other roles cannot download a lease agreement', function () {
    [$owner, $account, $lease] = leaseAgreementContext();
    $tenantUser = User::factory()->for($account)->tenant()->create();
    $otherOwner = User::factory()->owner()->create();
    $admin = User::factory()->superAdmin()->create();

    $this->get(route('leases.agreement', $lease))->assertRedirect(route('login'));

    $this->actingAs($tenantUser)
        ->get(route('leases.agreement', $lease))
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($otherOwner)
        ->get(route('leases.agreement', $lease))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('leases.agreement', $lease))
        ->assertRedirect(route('admin.dashboard'));
});

test('an owner can download a branded lease agreement pdf', function () {
    [$owner, , $lease] = leaseAgreementContext();

    $response = $this->actingAs($owner)->get(route('leases.agreement', $lease));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))
        ->toContain('lease-agreement-'.$lease->id.'.pdf');

    $text = leaseAgreementPdfText($response->getContent());

    $markers = [
        'TENANCY AGREEMENT',
        'Summit Estates Ltd',
        'PO Box 1234, Nairobi',
        '+254712000111',
        'billing@summit.test',
        'Registration: PVT-999',
        'Grace Wanjiku',
        '+254712345678',
        'grace@example.test',
        '28374651',
        'Mary Wanjiku',
        '+254733555666',
        'Riverside Court',
        '12 Riverside Drive, Nairobi, Nairobi County',
        'Two Bedroom',
        '15 Jan 2026',
        '14 Jan 2027',
        'Ksh 30,000.00',
        'Ksh 45,000.00',
        'Active',
        'No loud pets after 10pm.',
    ];

    foreach ($markers as $marker) {
        expect($text)->toContain($marker);
    }
});

test('the lease agreement embeds an uploaded account logo', function () {
    Storage::fake('public');
    [$owner, $account, $lease] = leaseAgreementContext();

    $path = UploadedFile::fake()->image('logo.png', 80, 40)->store('account-logos', 'public');
    $account->update(['logo_path' => $path]);

    $response = $this->actingAs($owner)->get(route('leases.agreement', $lease));

    $response->assertOk()->assertHeader('content-type', 'application/pdf');

    expect($response->getContent())->toContain('/Subtype /Image');
});

test('impersonated owners can still download agreements while edit controls stay hidden', function () {
    [$owner, , $lease] = leaseAgreementContext();
    $admin = User::factory()->superAdmin()->create();
    $asImpersonatedOwner = fn () => $this->actingAs($owner)
        ->withSession(['impersonator_id' => $admin->id]);

    $asImpersonatedOwner()
        ->get(route('leases.show', $lease))
        ->assertOk()
        ->assertSee('Download agreement')
        ->assertSee(route('leases.agreement', $lease), false)
        ->assertDontSee('Edit terms')
        ->assertDontSee('End lease');

    $asImpersonatedOwner()
        ->get(route('leases.agreement', $lease))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
