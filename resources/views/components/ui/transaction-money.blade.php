@props([
    'amount' => 0,
    'quotation' => null,
    'dual' => false,
])

@php
    $transactionCurrencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR')) ?: 'IDR';
    $transactionCurrencyMeta = \\App\\Support\\Currency::meta($transactionCurrencyCode) ?? [];
    $transactionCurrencySymbol = trim((string) ($quotation?->currency_symbol ?? ''))
        ?: (string) ($transactionCurrencyMeta['symbol'] ?? $transactionCurrencyCode);
    $transactionExchangeRate = $transactionCurrencyCode === 'IDR'
        ? 1.0
        : max(0.00000001, (float) ($quotation?->exchange_rate_to_idr ?? 1));
    $transactionAmountIdr = (float) ($amount ?? 0);
    $transactionAmountDisplay = $transactionCurrencyCode === 'IDR'
        ? $transactionAmountIdr
        : $transactionAmountIdr / $transactionExchangeRate;
    $transactionDecimals = $transactionCurrencyCode === 'IDR'
        ? 0
        : max(0, (int) ($transactionCurrencyMeta['decimal_places'] ?? 0));
    $transactionFormattedDisplay = $transactionCurrencyCode === 'USD'
        ? $transactionCurrencySymbol . number_format($transactionAmountDisplay, $transactionDecimals, '.', ',')
        : $transactionCurrencySymbol . ' ' . number_format($transactionAmountDisplay, $transactionDecimals, ',', '.');
    $transactionFormattedIdr = 'Rp ' . number_format($transactionAmountIdr, 0, ',', '.');
@endphp

@if ($dual && $transactionCurrencyCode !== 'IDR')
    <span {{ $attributes->merge(['class' => 'inline-flex flex-col items-end leading-tight']) }}>
        <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $transactionFormattedDisplay }}</span>
        <span class="mt-0.5 text-[11px] font-normal text-gray-500 dark:text-gray-400">{{ $transactionFormattedIdr }}</span>
    </span>
@else
    <span {{ $attributes }}>{{ $transactionCurrencyCode === 'IDR' ? $transactionFormattedIdr : $transactionFormattedDisplay }}</span>
@endif
