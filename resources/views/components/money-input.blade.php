@props([
    'label' => null,
    'name' => null,
    'value' => null,
    'id' => null,
    'type' => 'number',
    'step' => null,
    'min' => 0,
    'required' => false,
    'readonly' => false,
    'disabled' => false,
    'placeholder' => null,
    'currency' => null,
    'badge' => null,
    'precision' => null,
    'locale' => null,
    'wrapperClass' => null,
    'inputClass' => null,
    'labelClass' => null,
    'badgeClass' => null,
    'compact' => false,
])

@php
    $activeCurrencyCode = strtoupper((string) ($currency ?: \App\Support\Currency::current() ?: 'IDR'));
    $activeCurrencySymbol = \App\Support\Currency::symbol($activeCurrencyCode);
    $activeCurrencyDecimals = $precision !== null
        ? max(0, (int) $precision)
        : \App\Support\Currency::decimalPlaces($activeCurrencyCode);
    $resolvedStep = $step ?? number_format(1 / (10 ** $activeCurrencyDecimals), $activeCurrencyDecimals, '.', '');
    $badgeText = $badge ?? $activeCurrencySymbol;
    $wrapperClass = $wrapperClass ?? ($compact ? '' : 'space-y-1');
    $baseInputClass = $compact
        ? 'app-input pl-14 text-right'
        : 'mt-1 app-input pl-14 text-right';
    $inputClass = trim($baseInputClass . ' ' . ($inputClass ?? ''));
    $baseBadgeClass = 'input-left-affix rounded-md border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200';
    $badgeClass = trim($baseBadgeClass . ' ' . ($badgeClass ?? ''));
@endphp

<div class="{{ $wrapperClass }}">
    @if ($label)
        <label
            @if ($id) for="{{ $id }}" @endif
            class="{{ $labelClass ?? 'block text-sm font-medium text-gray-700 dark:text-gray-200' }}"
        >{{ $label }}</label>
    @endif
    <div class="input-with-left-affix">
        <input
            @if ($name) name="{{ $name }}" @endif
            @if ($id) id="{{ $id }}" @endif
            type="{{ $type }}"
            @if ($value !== null) value="{{ $value }}" @endif
            @if ($resolvedStep !== null) step="{{ $resolvedStep }}" @endif
            @if ($min !== null) min="{{ $min }}" @endif
            @if ($required) required @endif
            @if ($readonly) readonly @endif
            @if ($disabled) disabled @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            data-money-input="1"
            data-money-currency="{{ $activeCurrencyCode }}"
            @if ($precision !== null) data-money-precision="{{ $activeCurrencyDecimals }}" @endif
            @if ($locale) data-money-locale="{{ $locale }}" @endif
            {{ $attributes->merge(['class' => $inputClass]) }}
        >
        <span
            class="{{ $badgeClass }}"
            data-money-badge="1"
            data-money-badge-default="{{ $badgeText }}"
        >
            {{ $badgeText }}
        </span>
    </div>
</div>
