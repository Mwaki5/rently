<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Account;
use App\Models\Invoice;
use App\Support\InvoiceLedger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly Tenancy $tenancy) {}

    /**
     * Display the account's invoices.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Invoice::class);

        $account = $this->tenancy->requireAccount();
        $status = $this->validStatus($request);
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $invoices = $this->filteredInvoices($account, $status, $search, $from, $to)
            ->orderByDesc('issued_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', [
            'account' => $account,
            'invoices' => $invoices,
            'search' => $search,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * Download the filtered invoices as a PDF report.
     */
    public function report(Request $request, PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', Invoice::class);

        $account = $this->tenancy->requireAccount();
        $status = $this->validStatus($request);
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $invoices = $this->filteredInvoices($account, $status, $search, $from, $to)
            ->orderByDesc('issued_on')
            ->orderByDesc('id')
            ->get();

        return $pdf->invoicesReport($account, $invoices, $search, $status, $from, $to);
    }

    private function validStatus(Request $request): ?string
    {
        $status = $request->query('status');

        return in_array($status, array_column(InvoiceStatus::cases(), 'value'), true) ? $status : null;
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
     * @return Builder<Invoice>
     */
    private function filteredInvoices(Account $account, ?string $status, string $search, ?string $from = null, ?string $to = null): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->invoices()->getQuery()
            ->with(['tenant', 'lease.unit.property'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($from !== null, fn ($query) => $query->whereDate('issued_on', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('issued_on', '<=', $to))
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(number) LIKE ?', [$searchPattern])
                        ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('lease.unit', fn ($unitQuery) => $unitQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('lease.unit.property', fn ($propertyQuery) => $propertyQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]));
                });
            });
    }

    /**
     * Display an invoice with its lines and payments.
     */
    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['lease.tenant', 'lease.unit.property', 'lines']);

        $payments = $invoice->payments()
            ->orderBy('id')
            ->paginate(15, ['*'], 'payments_page')
            ->withQueryString();

        return view('invoices.show', [
            'account' => $this->tenancy->requireAccount(),
            'invoice' => $invoice,
            'payments' => $payments,
        ]);
    }

    /**
     * Download the invoice as a PDF.
     */
    public function pdf(Invoice $invoice, PdfRenderer $pdf): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['lease.tenant', 'lease.unit.property', 'lines', 'payments']);

        return $pdf->invoice($invoice, $invoice->account()->firstOrFail());
    }

    /**
     * Record a payment against the invoice.
     */
    public function storePayment(StorePaymentRequest $request, Invoice $invoice, InvoiceLedger $ledger): RedirectResponse
    {
        $ledger->recordPayment($invoice, $request->validated());

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Payment recorded.');
    }

    /**
     * Void an unpaid invoice.
     */
    public function void(VoidInvoiceRequest $request, Invoice $invoice, InvoiceLedger $ledger): RedirectResponse
    {
        $ledger->voidInvoice($invoice, $request->validated('reason'));

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', 'Invoice voided.');
    }
}
