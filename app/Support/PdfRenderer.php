<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class PdfRenderer
{
    public function invoice(Invoice $invoice, Account $account): Response
    {
        $invoice->loadMissing(['lease.tenant', 'lease.unit.property', 'lines', 'payments']);
        $filenameNumber = str_replace('/', '-', $invoice->number);

        return Pdf::loadView('pdf.invoice', [
            'account' => $account,
            'invoice' => $invoice,
            'tenant' => $invoice->lease?->tenant,
            'unit' => $invoice->lease?->unit,
        ])
            ->setPaper('a4')
            ->download("invoice-{$filenameNumber}.pdf");
    }

    public function receipt(Payment $payment, Invoice $invoice, Account $account): Response
    {
        $payment->loadMissing('invoice.lease.tenant');
        $filenameNumber = str_replace('/', '-', $payment->number);

        return Pdf::loadView('pdf.receipt', [
            'account' => $account,
            'payment' => $payment,
            'invoice' => $invoice,
            'tenant' => $invoice->lease?->tenant,
        ])
            ->setPaper('a4')
            ->download("receipt-{$filenameNumber}.pdf");
    }

    public function leaseAgreement(Account $account, Lease $lease): Response
    {
        $lease->loadMissing(['tenant', 'unit.property', 'unit.unitType', 'depositInvoice']);

        return Pdf::loadView('pdf.lease-agreement', [
            'account' => $account,
            'lease' => $lease,
            'tenant' => $lease->tenant,
            'unit' => $lease->unit,
        ])
            ->setPaper('a4')
            ->download("lease-agreement-{$lease->id}.pdf");
    }

    /**
     * Download the account's properties as a printed report.
     *
     * @param  Collection<int, Property>  $properties
     */
    public function propertiesReport(Account $account, Collection $properties, string $search = ''): Response
    {
        return $this->report('pdf.reports.properties', [
            'account' => $account,
            'properties' => $properties,
            'search' => $search,
        ], 'properties');
    }

    /**
     * Download the account's unit types as a printed report.
     *
     * @param  Collection<int, UnitType>  $unitTypes
     */
    public function unitTypesReport(Account $account, Collection $unitTypes): Response
    {
        return $this->report('pdf.reports.unit-types', [
            'account' => $account,
            'unitTypes' => $unitTypes,
        ], 'unit-types');
    }

    /**
     * Download the account's units as a printed report.
     *
     * @param  Collection<int, Unit>  $units
     */
    public function unitsReport(Account $account, Collection $units, string $search = ''): Response
    {
        return $this->report('pdf.reports.units', [
            'account' => $account,
            'units' => $units,
            'search' => $search,
        ], 'units');
    }

    /**
     * Download the account's tenants as a printed report.
     *
     * @param  Collection<int, Tenant>  $tenants
     */
    public function tenantsReport(Account $account, Collection $tenants, string $search = ''): Response
    {
        return $this->report('pdf.reports.tenants', [
            'account' => $account,
            'tenants' => $tenants,
            'search' => $search,
        ], 'tenants');
    }

    /**
     * Download the account's leases as a printed report.
     *
     * @param  Collection<int, Lease>  $leases
     */
    public function leasesReport(Account $account, Collection $leases, string $search = '', ?string $status = null, ?string $from = null, ?string $to = null): Response
    {
        return $this->report('pdf.reports.leases', [
            'account' => $account,
            'leases' => $leases,
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ], 'leases');
    }

    /**
     * Download the account's invoices as a printed report.
     *
     * @param  Collection<int, Invoice>  $invoices
     */
    public function invoicesReport(Account $account, Collection $invoices, string $search = '', ?string $status = null, ?string $from = null, ?string $to = null): Response
    {
        return $this->report('pdf.reports.invoices', [
            'account' => $account,
            'invoices' => $invoices,
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ], 'invoices');
    }

    /**
     * Download the account's payments as a printed report.
     *
     * @param  Collection<int, Payment>  $payments
     */
    public function paymentsReport(Account $account, Collection $payments, string $search = '', ?string $status = null, ?string $channel = null, ?string $from = null, ?string $to = null): Response
    {
        return $this->report('pdf.reports.payments', [
            'account' => $account,
            'payments' => $payments,
            'search' => $search,
            'status' => $status,
            'channel' => $channel,
            'from' => $from,
            'to' => $to,
        ], 'payments');
    }

    /**
     * Render a landscape A4 report with a dated download name for filing.
     *
     * @param  array<string, mixed>  $data
     */
    private function report(string $view, array $data, string $name): Response
    {
        $generatedAt = now();

        return Pdf::loadView($view, [
            ...$data,
            'generatedAt' => $generatedAt,
        ])
            ->setPaper('a4', 'landscape')
            ->download(sprintf('%s-report-%s.pdf', $name, $generatedAt->format('Y-m-d')));
    }
}
