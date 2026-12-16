<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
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
}
