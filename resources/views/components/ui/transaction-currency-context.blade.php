@props([
    'quotation' => null,
    'compact' => false,
])

@php
    $transactionCurrencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR')) ?: 'IDR';
    $transactionCurrencyMeta = \App\Support\Currency::meta($transactionCurrencyCode);
    $transactionCurrencySymbol = trim((string) ($quotation?->currency_symbol ?? ''))
        ?: (string) ($transactionCurrencyMeta['symbol'] ?? $transactionCurrencyCode);
    $transactionExchangeRate = $transactionCurrencyCode === 'IDR'
        ? 1.0
        : (float) ($quotation?->exchange_rate_to_idr ?? 0);
    if (! is_finite($transactionExchangeRate) || $transactionExchangeRate <= 0) {
        throw new \\InvalidArgumentException("Invalid quotation exchange-rate snapshot for {$transactionCurrencyCode}.");
    }
    $transactionCurrencyDecimals = \\App\\Support\\Currency::decimalPlaces($transactionCurrencyCode);
    $transactionExchangeRateLabel = rtrim(rtrim(number_format($transactionExchangeRate, 8, '.', ','), '0'), '.');
@endphp

<div data-currency-code="{{ $transactionCurrencyCode }}" data-currency-symbol="{{ $transactionCurrencySymbol }}" data-currency-decimals="{{ $transactionCurrencyDecimals }}" data-exchange-rate="{{ $transactionExchangeRate }}" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 rounded-lg border border-sky-200 bg-sky-50/70 px-3 py-2 text-xs dark:border-sky-800 dark:bg-sky-900/10']) }}>
    <span class="inline-flex items-center rounded-full border border-sky-300 bg-white px-2 py-1 font-semibold text-sky-800 dark:border-sky-700 dark:bg-sky-950 dark:text-sky-200">
        {{ $transactionCurrencySymbol }} {{ $transactionCurrencyCode }}
    </span>
    <span class="text-sky-800 dark:text-sky-300">
        {{ ui_phrase('Exchange Rate') }}: 1 {{ $transactionCurrencyCode }} = IDR {{ $transactionExchangeRateLabel }}
    </span>
</div>
