@props([
    'amount' => 0,
    'quotation' => null,
])

@php
    $transactionCurrencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR')) ?: 'IDR';
    $transactionCurrencyMeta = \\App\\Support\\Currency::meta($transactionCurrencyCode);
    $transactionCurrencySymbol = trim((string) ($quotation?->currency_symbol ?? ''))
        ?: (string) ($transactionCurrencyMeta['symbol'] ?? $transactionCurrencyCode);
    $transactionExchangeRate = $transactionCurrencyCode === 'IDR'
        ? 1.0
        : max(0.00000001, (float) ($quotation?->exchange_rate_to_idr ?? 1));
@endphp

<x-ui.money
    :amount="(float) ($amount ?? 0)"
    currency="IDR"
    :target-currency="$transactionCurrencyCode"
    :target-symbol="$transactionCurrencySymbol"
    :exchange-rate="$transactionExchangeRate"
    {{ $attributes }}
/>
