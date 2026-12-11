@props([
    'amount' => 0,
    'quotation' => null,
    'dual' => false,
])

@php
    $transactionCurrencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR')) ?: 'IDR';
    $transactionCurrencyMeta = \\App\\Support\\Currency::meta($transactionCurrencyCode);
    $transactionCurrencySymbol = trim((string) ($quotation?->currency_symbol ?? ''))
        ?: (string) ($transactionCurrencyMeta['symbol'] ?? $transactionCurrencyCode);
    $transactionExchangeRate = $transactionCurrencyCode === 'IDR'
        ? 1.0
        : max(0.00000001, (float) ($quotation?->exchange_rate_to_idr ?? 1));
    $transactionAmountIdr = (float) ($amount ?? 0);
@endphp

@if ($dual && $transactionCurrencyCode !== 'IDR')
    <span {{ $attributes->merge(['class' => 'inline-flex flex-col items-end leading-tight']) }}>
        <span class="font-semibold text-gray-800 dark:text-gray-100">
            <x-ui.money
                :amount="$transactionAmountIdr"
                currency="IDR"
                :target-currency="$transactionCurrencyCode"
                :target-symbol="$transactionCurrencySymbol"
                :exchange-rate="$transactionExchangeRate"
            />
        </span>
        <span class="mt-0.5 text-[11px] font-normal text-gray-500 dark:text-gray-400">
            <x-ui.money :amount="$transactionAmountIdr" currency="IDR" />
        </span>
    </span>
@else
    <x-ui.money
        :amount="$transactionAmountIdr"
        currency="IDR"
        :target-currency="$transactionCurrencyCode"
        :target-symbol="$transactionCurrencySymbol"
        :exchange-rate="$transactionExchangeRate"
        {{ $attributes }}
    />
@endif
