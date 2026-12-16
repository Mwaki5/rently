@props(['amount', 'currency' => 'KES', 'precision' => null])

<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>
    {{ \App\Support\Money::format((float) $amount, strtoupper((string) $currency), $precision) }}
</span>
