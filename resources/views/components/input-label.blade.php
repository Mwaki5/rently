@props(['value' => null, 'required' => false])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-gray-700 dark:text-gray-300']) }}>
    {{ $value ?? $slot }}@if ($required)<span class="ms-0.5 text-rose-500 dark:text-rose-400" aria-hidden="true">*</span>@endif
</label>
