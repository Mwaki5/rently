<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Invoice;
use App\Support\InvoiceLedger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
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
        $status = $request->query('status');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $searchPattern = '%'.mb_strtolower($search).'%';

        if (! in_array($status, array_column(InvoiceStatus::cases(), 'value'), true)) {
            $status = null;
        }

        $invoices = $account->invoices()
            ->with(['tenant', 'lease.unit.property'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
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
            })
            ->orderByDesc('issued_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', [
            'account' => $account,
            'invoices' => $invoices,
            'search' => $search,
            'status' => $status,
        ]);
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
