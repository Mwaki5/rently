<?php

namespace App\Http\Controllers;

use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Http\Requests\VoidPaymentRequest;
use App\Models\Payment;
use App\Support\InvoiceLedger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    /**
     * Display the account's payment ledger.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', Payment::class);

        $account = $tenancy->requireAccount();

        $status = $request->query('status');
        $channel = $request->query('channel');

        if (! in_array($status, array_column(PaymentStatus::cases(), 'value'), true)) {
            $status = null;
        }

        if (! in_array($channel, array_column(PaymentChannel::cases(), 'value'), true)) {
            $channel = null;
        }

        $payments = $account->payments()
            ->with(['invoice.lease.tenant', 'invoice.lease.unit'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($channel !== null, fn ($query) => $query->where('channel', $channel))
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('payments.index', [
            'account' => $account,
            'payments' => $payments,
            'status' => $status,
            'channel' => $channel,
            'totals' => [
                'settled' => (float) $account->payments()->settled()->sum('amount'),
                'pending' => (float) $account->payments()->pending()->sum('amount'),
            ],
        ]);
    }

    /**
     * Download a payment receipt as a PDF.
     */
    public function receipt(Payment $payment, PdfRenderer $pdf): Response
    {
        Gate::authorize('view', $payment);

        abort_unless($payment->isSettled(), 404);

        $payment->load(['invoice.lease.tenant']);

        return $pdf->receipt(
            $payment,
            $payment->invoice,
            $payment->account()->firstOrFail(),
        );
    }

    /**
     * Void a payment and reopen the invoice balance.
     */
    public function void(VoidPaymentRequest $request, Payment $payment, InvoiceLedger $ledger): RedirectResponse
    {
        $invoiceId = $payment->invoice_id;

        $ledger->voidPayment($payment, $request->validated('reason'));

        return redirect()
            ->route('invoices.show', $invoiceId)
            ->with('success', 'Payment voided.');
    }
}
