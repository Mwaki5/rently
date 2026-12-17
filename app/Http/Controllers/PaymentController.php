<?php

namespace App\Http\Controllers;

use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Http\Requests\StoreTenantPaymentRequest;
use App\Http\Requests\VoidPaymentRequest;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\InvoiceLedger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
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

        $status = $this->validStatus($request);
        $channel = $this->validChannel($request);
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $payments = $this->filteredPayments($account, $status, $channel, $search, $from, $to)
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $pendingPayments = Payment::query()
            ->pending()
            ->select('invoice_id')
            ->selectRaw('SUM(amount) AS pending_amount')
            ->groupBy('invoice_id');

        $tenantBalances = Invoice::query()
            ->open()
            ->leftJoinSub($pendingPayments, 'pending_payments', function (JoinClause $join): void {
                $join->on('pending_payments.invoice_id', '=', 'invoices.id');
            })
            ->select('invoices.tenant_id')
            ->selectRaw('SUM(CASE WHEN invoices.total_amount - invoices.amount_paid - COALESCE(pending_payments.pending_amount, 0) > 0 THEN invoices.total_amount - invoices.amount_paid - COALESCE(pending_payments.pending_amount, 0) ELSE 0 END) AS outstanding')
            ->groupBy('invoices.tenant_id')
            ->havingRaw('SUM(CASE WHEN invoices.total_amount - invoices.amount_paid - COALESCE(pending_payments.pending_amount, 0) > 0 THEN invoices.total_amount - invoices.amount_paid - COALESCE(pending_payments.pending_amount, 0) ELSE 0 END) > 0')
            ->pluck('outstanding', 'invoices.tenant_id');

        $tenants = Tenant::query()
            ->whereIn('id', $tenantBalances->keys())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'outstanding' => round((float) $tenantBalances[$tenant->id], 2),
            ])
            ->values();

        return view('payments.index', [
            'account' => $account,
            'payments' => $payments,
            'tenants' => $tenants,
            'status' => $status,
            'channel' => $channel,
            'search' => $search,
            'from' => $from,
            'to' => $to,
            'totals' => [
                'settled' => (float) $account->payments()->settled()->sum('amount'),
                'pending' => (float) $account->payments()->pending()->sum('amount'),
            ],
        ]);
    }

    /**
     * Download the filtered payments as a PDF report.
     */
    public function report(Request $request, Tenancy $tenancy, PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', Payment::class);

        $account = $tenancy->requireAccount();
        $status = $this->validStatus($request);
        $channel = $this->validChannel($request);
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $payments = $this->filteredPayments($account, $status, $channel, $search, $from, $to)
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->get();

        return $pdf->paymentsReport($account, $payments, $search, $status, $channel, $from, $to);
    }

    private function validStatus(Request $request): ?string
    {
        $status = $request->query('status');

        return in_array($status, array_column(PaymentStatus::cases(), 'value'), true) ? $status : null;
    }

    private function validChannel(Request $request): ?string
    {
        $channel = $request->query('channel');

        return in_array($channel, array_column(PaymentChannel::cases(), 'value'), true) ? $channel : null;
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
     * @return Builder<Payment>
     */
    private function filteredPayments(Account $account, ?string $status, ?string $channel, string $search, ?string $from = null, ?string $to = null): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->payments()->getQuery()
            ->with(['invoice.lease.tenant', 'invoice.lease.unit'])
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($channel !== null, fn ($query) => $query->where('channel', $channel))
            ->when($from !== null, fn ($query) => $query->whereDate('paid_on', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('paid_on', '<=', $to))
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(payments.number) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(reference) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(provider_reference) LIKE ?', [$searchPattern])
                        ->orWhereHas('invoice', fn ($invoiceQuery) => $invoiceQuery
                            ->whereRaw('LOWER(number) LIKE ?', [$searchPattern])
                            ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery
                                ->whereRaw('LOWER(name) LIKE ?', [$searchPattern])));
                });
            });
    }

    /**
     * Record a payment for a tenant and apply it to their open invoices.
     */
    public function store(StoreTenantPaymentRequest $request, InvoiceLedger $ledger): RedirectResponse
    {
        $tenant = Tenant::query()->findOrFail($request->validated('tenant_id'));

        $allocations = $ledger->recordForTenant($tenant, $request->paymentAttributes());

        $invoiceNumbers = collect($allocations)
            ->map(fn (array $allocation): string => $allocation['invoice']->number)
            ->implode(', ');

        return redirect()
            ->route('payments.index')
            ->with('success', $invoiceNumbers === ''
                ? 'Payment recorded.'
                : 'Payment recorded and applied to '.$invoiceNumbers.'.');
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
