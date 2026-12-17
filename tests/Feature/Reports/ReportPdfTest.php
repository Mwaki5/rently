<?php

use App\Enums\InvoiceStatus;
use App\Enums\LeaseStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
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

/**
 * Build a full account plus a second account so reports can prove isolation.
 *
 * @return array<string, mixed>
 */
function reportPdfContext(): array
{
    $account = Account::factory()->create(['name' => 'PDF Report Account']);
    $user = User::factory()->for($account)->create();

    $property = Property::factory()->for($account)->create([
        'name' => 'AlphaPDFTower',
        'address_line' => '12 Report Road',
        'city' => 'NairobiPDFCity',
        'region' => 'NairobiPDFRegion',
    ]);
    Property::factory()->for($account)->create(['name' => 'BetaPDFVilla']);

    $unitType = UnitType::factory()->forAccount($account)->create([
        'name' => 'StudioPDFType',
        'monthly_rent' => 45000,
        'deposit_amount' => 45000,
        'description' => 'StudioPDFDescription',
    ]);
    UnitType::factory()->forAccount($account)->create(['name' => 'ShopPDFType', 'monthly_rent' => 60000]);

    $unit = Unit::factory()->forProperty($property)->ofType($unitType)->occupied()->create(['name' => 'UnitPDFA1']);
    $secondUnit = Unit::factory()->forProperty($property)->ofType($unitType)->create(['name' => 'UnitPDFB2']);

    $tenant = Tenant::factory()->forUnit($unit)->create([
        'name' => 'TenantPDFJane',
        'email' => 'jane.pdf@example.test',
        'phone' => '+254700000111',
        'move_in_date' => '2026-01-10',
    ]);
    $endedTenant = Tenant::factory()->forUnit($secondUnit)->ended()->create([
        'name' => 'TenantPDFEnded',
        'email' => 'ended.pdf@example.test',
        'move_in_date' => '2025-01-10',
    ]);

    $lease = Lease::factory()->forTenant($tenant)->forUnit($unit)->create([
        'status' => LeaseStatus::Active,
        'monthly_rent' => 45000,
        'deposit_amount' => 45000,
        'starts_on' => '2026-01-10',
    ]);
    Lease::factory()->forTenant($endedTenant)->forUnit($secondUnit)->ended()->create([
        'starts_on' => '2025-01-10',
    ]);

    Invoice::factory()->forLease($lease)->create([
        'number' => 'INV-PDF-DEP',
        'type' => 'deposit',
        'status' => InvoiceStatus::Paid,
        'issued_on' => '2026-01-10',
        'due_on' => '2026-01-10',
        'total_amount' => 45000,
        'amount_paid' => 45000,
    ]);

    $rentInvoice = Invoice::factory()->forLease($lease)->create([
        'number' => 'INV-PDF-RENT',
        'status' => InvoiceStatus::Partial,
        'issued_on' => '2026-01-10',
        'due_on' => '2026-02-10',
        'total_amount' => 45000,
        'amount_paid' => 20000,
    ]);

    Payment::factory()->forInvoice($rentInvoice)->create([
        'number' => 'RCT-PDF-0001',
        'amount' => 20000,
        'paid_on' => '2026-01-15',
        'method' => PaymentMethod::Mpesa,
        'channel' => PaymentChannel::Manual,
        'status' => PaymentStatus::Settled,
        'reference' => 'MPESA-PDFREF',
    ]);

    Payment::factory()->forInvoice($rentInvoice)->pending()->via(PaymentChannel::Bank)->create([
        'number' => 'RCT-PDF-0002',
        'amount' => 10000,
        'paid_on' => '2026-01-16',
    ]);

    $foreignAccount = Account::factory()->create(['name' => 'ForeignPDFAccount']);
    $foreignProperty = Property::factory()->for($foreignAccount)->create(['name' => 'ForeignPDFTower']);
    $foreignType = UnitType::factory()->forAccount($foreignAccount)->create(['name' => 'ForeignPDFType']);
    $foreignUnit = Unit::factory()->forProperty($foreignProperty)->ofType($foreignType)->create(['name' => 'UnitForeignPDF']);
    $foreignTenant = Tenant::factory()->forUnit($foreignUnit)->create(['name' => 'TenantForeignPDF']);
    $foreignLease = Lease::factory()->forTenant($foreignTenant)->forUnit($foreignUnit)->create();
    $foreignInvoice = Invoice::factory()->forLease($foreignLease)->create(['number' => 'INV-FOREIGN-PDF']);
    Payment::factory()->forInvoice($foreignInvoice)->create(['number' => 'RCT-FOREIGN-PDF']);

    return compact('account', 'user', 'lease', 'rentInvoice');
}

/**
 * Read the visible text out of a dompdf response by inflating its content streams.
 *
 * DejaVu Sans text is written as UTF-16BE inside PDF string literals, so each
 * literal is decoded before it is searched.
 */
function reportPdfText(string $pdf): string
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

test('guests are redirected to login from every report download', function () {
    $routes = [
        'properties.report',
        'unit-types.report',
        'units.report',
        'tenants.report',
        'leases.report',
        'invoices.report',
        'payments.report',
    ];

    foreach ($routes as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});

test('tenant users cannot download the owner reports', function () {
    $user = User::factory()->tenant()->create();

    $routes = [
        'properties.report',
        'unit-types.report',
        'units.report',
        'tenants.report',
        'leases.report',
        'invoices.report',
        'payments.report',
    ];

    foreach ($routes as $route) {
        $this->actingAs($user)
            ->get(route($route))
            ->assertRedirect(route('profile.edit'));
    }
});

test('owners download each resource report as a pdf with only their account data', function () {
    ['user' => $user] = reportPdfContext();

    $reports = [
        'properties.report' => [
            'includes' => ['AlphaPDFTower', 'NairobiPDFCity', 'BetaPDFVilla'],
            'excludes' => ['ForeignPDFTower'],
        ],
        'unit-types.report' => [
            'includes' => ['StudioPDFType', 'StudioPDFDescription', 'ShopPDFType'],
            'excludes' => ['ForeignPDFType'],
        ],
        'units.report' => [
            'includes' => ['UnitPDFA1', 'UnitPDFB2', 'TenantPDFJane', 'AlphaPDFTower'],
            'excludes' => ['UnitForeignPDF'],
        ],
        'tenants.report' => [
            'includes' => ['TenantPDFJane', 'jane.pdf@example.test', 'UnitPDFA1', 'TenantPDFEnded'],
            'excludes' => ['TenantForeignPDF'],
        ],
        'leases.report' => [
            'includes' => ['TenantPDFJane', 'UnitPDFA1', 'TenantPDFEnded', 'UnitPDFB2'],
            'excludes' => ['TenantForeignPDF'],
        ],
        'invoices.report' => [
            'includes' => ['INV-PDF-DEP', 'INV-PDF-RENT', 'TenantPDFJane'],
            'excludes' => ['INV-FOREIGN-PDF'],
        ],
        'payments.report' => [
            'includes' => ['RCT-PDF-0001', 'RCT-PDF-0002', 'MPESA-PDFREF', 'TenantPDFJane'],
            'excludes' => ['RCT-FOREIGN-PDF'],
        ],
    ];

    foreach ($reports as $route => $expectations) {
        $response = $this->actingAs($user)->get(route($route));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');

        $disposition = (string) $response->headers->get('content-disposition');
        $filename = str_replace('.report', '', $route).'-report-'.now()->format('Y-m-d').'.pdf';

        expect($disposition)
            ->toContain('attachment')
            ->toContain($filename);

        $text = reportPdfText($response->getContent());

        foreach ($expectations['includes'] as $marker) {
            expect($text)->toContain($marker);
        }

        foreach ($expectations['excludes'] as $marker) {
            expect($text)->not->toContain($marker);
        }
    }
});

test('report downloads mirror the index search and status filters', function () {
    ['user' => $user] = reportPdfContext();

    $cases = [
        ['properties.report', ['q' => 'BetaPDFVilla'], ['BetaPDFVilla'], ['AlphaPDFTower']],
        ['units.report', ['q' => 'UnitPDFB2'], ['UnitPDFB2'], ['UnitPDFA1']],
        ['tenants.report', ['q' => 'TenantPDFEnded'], ['TenantPDFEnded'], ['TenantPDFJane']],
        ['leases.report', ['status' => 'ended'], ['TenantPDFEnded'], ['TenantPDFJane']],
        ['leases.report', ['q' => 'TenantPDFJane'], ['TenantPDFJane'], ['TenantPDFEnded']],
        ['invoices.report', ['status' => 'paid'], ['INV-PDF-DEP'], ['INV-PDF-RENT']],
        ['invoices.report', ['q' => 'INV-PDF-RENT'], ['INV-PDF-RENT'], ['INV-PDF-DEP']],
        ['payments.report', ['status' => 'pending'], ['RCT-PDF-0002'], ['RCT-PDF-0001']],
        ['payments.report', ['channel' => 'bank'], ['RCT-PDF-0002'], ['RCT-PDF-0001']],
        ['payments.report', ['q' => 'MPESA-PDFREF'], ['RCT-PDF-0001'], ['RCT-PDF-0002']],
    ];

    foreach ($cases as [$route, $filters, $includes, $excludes]) {
        $text = reportPdfText(
            $this->actingAs($user)->get(route($route, $filters))->assertOk()->getContent(),
        );

        foreach ($includes as $marker) {
            expect($text)->toContain($marker);
        }

        foreach ($excludes as $marker) {
            expect($text)->not->toContain($marker);
        }
    }
});

test('unknown report filters are ignored instead of hiding every record', function () {
    ['user' => $user] = reportPdfContext();

    $invoiceText = reportPdfText(
        $this->actingAs($user)->get(route('invoices.report', ['status' => 'bogus', 'from' => '2026-13-40', 'to' => 'not-a-date']))->assertOk()->getContent(),
    );
    $paymentText = reportPdfText(
        $this->actingAs($user)->get(route('payments.report', ['status' => 'bogus', 'channel' => 'bogus', 'from' => 'bogus']))->assertOk()->getContent(),
    );
    $leaseText = reportPdfText(
        $this->actingAs($user)->get(route('leases.report', ['from' => '2026-02-30']))->assertOk()->getContent(),
    );

    expect($invoiceText)
        ->toContain('INV-PDF-DEP')
        ->toContain('INV-PDF-RENT')
        ->and($paymentText)
        ->toContain('RCT-PDF-0001')
        ->toContain('RCT-PDF-0002')
        ->and($leaseText)
        ->toContain('TenantPDFJane')
        ->toContain('TenantPDFEnded');
});

test('report downloads mirror the date range filters', function () {
    ['user' => $user, 'lease' => $lease] = reportPdfContext();

    $februaryInvoice = Invoice::factory()->forLease($lease)->create([
        'number' => 'INV-PDF-FEB',
        'issued_on' => '2026-02-10',
        'due_on' => '2026-02-10',
    ]);

    $cases = [
        ['leases.report', ['from' => '2026-01-01', 'to' => '2026-01-31'], ['TenantPDFJane'], ['TenantPDFEnded']],
        ['invoices.report', ['from' => '2026-02-01', 'to' => '2026-02-28'], [$februaryInvoice->number], ['INV-PDF-RENT']],
        ['invoices.report', ['to' => '2026-01-31'], ['INV-PDF-RENT', 'INV-PDF-DEP'], ['INV-PDF-FEB']],
        ['payments.report', ['from' => '2026-01-16', 'to' => '2026-01-16'], ['RCT-PDF-0002'], ['RCT-PDF-0001']],
        ['payments.report', ['to' => '2026-01-15'], ['RCT-PDF-0001'], ['RCT-PDF-0002']],
    ];

    foreach ($cases as [$route, $filters, $includes, $excludes]) {
        $text = reportPdfText(
            $this->actingAs($user)->get(route($route, $filters))->assertOk()->getContent(),
        );

        foreach ($includes as $marker) {
            expect($text)->toContain($marker);
        }

        foreach ($excludes as $marker) {
            expect($text)->not->toContain($marker);
        }
    }
});

test('an empty account can still download every report', function () {
    $account = Account::factory()->create();
    $user = User::factory()->for($account)->create();

    $routes = [
        'properties.report',
        'unit-types.report',
        'units.report',
        'tenants.report',
        'leases.report',
        'invoices.report',
        'payments.report',
    ];

    foreach ($routes as $route) {
        $this->actingAs($user)
            ->get(route($route))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
});

test('every index page links to its report and keeps the active filters', function () {
    ['user' => $user] = reportPdfContext();

    $pages = [
        ['properties.index', ['q' => 'BetaPDFVilla'], 'properties.report', ['q' => 'BetaPDFVilla']],
        ['unit-types.index', [], 'unit-types.report', []],
        ['units.index', ['q' => 'UnitPDFA1'], 'units.report', ['q' => 'UnitPDFA1']],
        ['tenants.index', ['q' => 'TenantPDFJane'], 'tenants.report', ['q' => 'TenantPDFJane']],
        ['leases.index', ['status' => 'active', 'q' => 'TenantPDFJane', 'from' => '2026-01-01', 'to' => '2026-01-31'], 'leases.report', ['status' => 'active', 'q' => 'TenantPDFJane', 'from' => '2026-01-01', 'to' => '2026-01-31']],
        ['invoices.index', ['status' => 'paid', 'q' => 'INV-PDF-DEP', 'from' => '2026-01-01', 'to' => '2026-01-31'], 'invoices.report', ['status' => 'paid', 'q' => 'INV-PDF-DEP', 'from' => '2026-01-01', 'to' => '2026-01-31']],
        ['payments.index', ['status' => 'pending', 'channel' => 'bank', 'q' => 'PDF', 'from' => '2026-01-01', 'to' => '2026-01-31'], 'payments.report', ['status' => 'pending', 'channel' => 'bank', 'q' => 'PDF', 'from' => '2026-01-01', 'to' => '2026-01-31']],
    ];

    foreach ($pages as [$indexRoute, $indexFilters, $reportRoute, $reportFilters]) {
        $url = e(route($reportRoute, $reportFilters));

        $html = $this->actingAs($user)
            ->get(route($indexRoute, $indexFilters))
            ->assertOk()
            ->assertSee('Download PDF')
            ->assertSee($url, false)
            ->getContent();

        expect($html)->toMatch('/<a\b(?=[^>]*href="'.preg_quote($url, '/').'")(?=[^>]*data-no-page-loading)[^>]*>/s');
    }
});
