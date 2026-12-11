@props([
    'amount' => 0,
    'quotation' => null,
    'dual' => false,
])

@php
    $transactionCurrencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR')) ?: 'IDR';
    $transactionCurrencySymbol = $transactionCurrencyCode === 'IDR'
        ? 'Rp'
        : \App\Support\Currency::symbol($transactionCurrencyCode, $quotation?->currency_symbol);
    $transactionExchangeRate = \App\Support\Currency::snapshotRate($transactionCurrencyCode, $quotation?->exchange_rate_to_idr);
    $transactionAmountIdr = (float) ($amount ?? 0);
    $transactionAmountLabel = \App\Support\Currency::formatValue(
        $transactionCurrencyCode === 'IDR' ? $transactionAmountIdr : $transactionAmountIdr / $transactionExchangeRate,
        $transactionCurrencyCode,
        $transactionCurrencySymbol
    );
    $transactionAmountIdrLabel = \App\Support\Currency::formatValue($transactionAmountIdr, 'IDR', 'Rp');
@endphp

@if ($dual && $transactionCurrencyCode !== 'IDR')
    <span {{ $attributes->merge(['class' => 'inline-flex flex-col items-end leading-tight']) }}>
        <span class="font-semibold text-gray-800 dark:text-gray-100">{{ $transactionAmountLabel }}</span>
        <span class="mt-0.5 text-[11px] font-normal text-gray-500 dark:text-gray-400">{{ $transactionAmountIdrLabel }}</span>
    </span>
@else
    <span {{ $attributes }}>{{ $transactionAmountLabel }}</span>
@endif
