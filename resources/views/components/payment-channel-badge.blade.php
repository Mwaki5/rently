@props(['channel'])

@php
    $channel = $channel instanceof \App\Enums\PaymentChannel
        ? $channel
        : \App\Enums\PaymentChannel::from((string) $channel);

    $classes = match ($channel) {
        \App\Enums\PaymentChannel::Manual => 'bg-slate-100 text-slate-600 dark:bg-gray-800 dark:text-gray-300',
        \App\Enums\PaymentChannel::Mpesa => 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300',
        \App\Enums\PaymentChannel::Bank => 'bg-violet-100 text-violet-800 dark:bg-violet-950/60 dark:text-violet-300',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $channel->label() }}
</span>
