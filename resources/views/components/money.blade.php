@props(['amount', 'currency' => 'KES', 'precision' => null])

<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>
    {{ \Illuminate\Support\Number::currency((float) $amount, strtoupper((string) $currency), 'en_KE', $precision) }}
</span>
