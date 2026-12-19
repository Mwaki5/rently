<?php

namespace App\Http\Controllers;

use App\Http\Requests\EndLeaseRequest;
use App\Http\Requests\IssueRentInvoiceRequest;
use App\Http\Requests\RecordRefundRequest;
use App\Http\Requests\UpdateLeaseRequest;
use App\Models\Account;
use App\Models\Lease;
use App\Support\DepositSettlement;
use App\Support\InvoiceIssuer;
use App\Support\LeaseManager;
use App\Support\PdfRenderer;
use App\Support\RentSchedule;
use App\Support\Tenancy;
use App\Support\TenantLifecycle;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LeaseController extends Controller
{
    public function __construct(private readonly Tenancy $tenancy) {}

    /**
     * Display the account's leases.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lease::class);

        $account = $this->tenancy->requireAccount();
        $status = $this->validStatus($request);
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $leases = $this->filteredLeases($account, $status, $search, $from, $to)
            ->orderBy('status')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('leases.index', [
            'account' => $account,
            'leases' => $leases,
            'status' => $status,
            'search' => $search,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * Download the filtered leases as a PDF report.
     */
    public function report(Request $request, PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', Lease::class);

        $account = $this->tenancy->requireAccount();
        $status = $this->validStatus($request);
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $leases = $this->filteredLeases($account, $status, $search, $from, $to)
            ->orderBy('status')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        $leases->loadMissing('depositInvoice');

        return $pdf->leasesReport($account, $leases, $search, $status, $from, $to);
    }

    private function validStatus(Request $request): ?string
    {
        $status = $request->query('status');

        return in_array($status, ['active', 'ended'], true) ? $status : null;
    }

    /**
     * Accept only strict YYYY-MM-DD dates; anything else is ignored.
     */
    private function validDate(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * @return Builder<Lease>
     */
    private function filteredLeases(Account $account, ?string $status, string $search, ?string $from = null, ?string $to = null): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->leases()->getQuery()
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereHas('tenant', fn ($tenantQuery) => $tenantQuery
                        ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('unit', fn ($unitQuery) => $unitQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('unit.property', fn ($propertyQuery) => $propertyQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('invoices', fn ($invoiceQuery) => $invoiceQuery
                            ->whereRaw('LOWER(number) LIKE ?', [$searchPattern]));
                });
            })
            ->with(['tenant', 'unit.property', 'invoices'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($from !== null, fn ($query) => $query->whereDate('starts_on', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('starts_on', '<=', $to));
    }

    /**
     * Display a lease with its invoices and payments.
     */
    public function show(Lease $lease, RentSchedule $schedule): View
    {
        Gate::authorize('view', $lease);

        $lease->load([
            'tenant',
            'unit.property',
            'depositInvoice.payments',
        ]);

        $invoices = $lease->invoices()
            ->orderBy('id')
            ->paginate(15, ['*'], 'invoices_page')
            ->withQueryString();

        return view('leases.show', [
            'account' => $this->tenancy->requireAccount(),
            'lease' => $lease,
            'invoices' => $invoices,
            'nextPeriod' => $lease->isActive() ? $schedule->nextPeriod($lease) : null,
            'depositInvoice' => $lease->depositInvoice,
            'depositLocked' => (float) ($lease->depositInvoice?->amount_paid ?? 0) > 0,
        ]);
    }

    /**
     * Download the tenancy agreement for a lease.
     */
    public function agreement(Lease $lease, PdfRenderer $pdf): Response
    {
        Gate::authorize('view', $lease);

        $lease->loadMissing(['tenant', 'unit.property', 'unit.unitType', 'depositInvoice']);

        return $pdf->leaseAgreement($this->tenancy->requireAccount(), $lease);
    }

    /**
     * Update the editable terms of the lease.
     */
    public function update(UpdateLeaseRequest $request, Lease $lease, LeaseManager $manager): RedirectResponse
    {
        $manager->update($lease, $request->validated());

        return redirect()
            ->route('leases.show', $lease)
            ->with('success', 'Lease terms updated.');
    }

    /**
     * End the lease and settle the deposit.
     */
    public function end(EndLeaseRequest $request, Lease $lease, TenantLifecycle $lifecycle): RedirectResponse
    {
        $lifecycle->end(
            $lease->tenant()->firstOrFail(),
            $request->date('move_out_date'),
            $request->settlement(),
        );

        return redirect()
            ->route('leases.show', $lease)
            ->with('success', 'Lease ended.');
    }

    /**
     * Issue the next month's rent invoice.
     */
    public function storeRentInvoice(IssueRentInvoiceRequest $request, Lease $lease, InvoiceIssuer $issuer): RedirectResponse
    {
        $invoice = $issuer->issueNextRent($lease);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Rent invoice issued.');
    }

    /**
     * Record the deposit refund for a closed lease.
     */
    public function refund(RecordRefundRequest $request, Lease $lease, DepositSettlement $settlement): RedirectResponse
    {
        $settlement->recordRefund($lease, $request->validated());

        return redirect()
            ->route('leases.show', $lease)
            ->with('success', 'Deposit refund recorded.');
    }
}
