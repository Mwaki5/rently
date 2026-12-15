@props(['payment'])

@php
    $voided = $payment->isVoided();
    $status = $payment->status;

    $label = $voided ? __('Voided') : $status->label();

    $classes = match (true) {
        $voided => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
        $status === \App\Enums\PaymentStatus::Settled => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
        $status === \App\Enums\PaymentStatus::Pending => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
        $status === \App\Enums\PaymentStatus::Failed => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $label }}
</span>
