<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Invoice;
use App\Support\InvoiceLedger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly Tenancy $tenancy) {}

    /**
     * Display an invoice with its lines and payments.
     */
    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['lease.tenant', 'lease.unit.property', 'lines', 'payments']);

        return view('invoices.show', [
            'account' => $this->tenancy->requireAccount(),
            'invoice' => $invoice,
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
