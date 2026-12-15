@props(['invoice'])

@php
    $status = $invoice->status;
    $overdue = $invoice->isOverdue();

    $label = $overdue ? __('Overdue') : $status->label();

    $classes = match (true) {
        $overdue => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
        $status === \App\Enums\InvoiceStatus::Paid => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
        $status === \App\Enums\InvoiceStatus::Partial => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
        $status === \App\Enums\InvoiceStatus::Void => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
        default => 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $label }}
</span>
