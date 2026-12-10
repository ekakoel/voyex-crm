@props([
    'amount' => null,
    'currency' => 'IDR',
    'targetCurrency' => null,
    'targetSymbol' => null,
    'exchangeRate' => null,
])

@php
    $amountValue = $amount !== null ? (float) $amount : null;
    $targetCode = strtoupper((string) ($targetCurrency ?: ''));
    $rate = is_numeric($exchangeRate) ? (float) $exchangeRate : 0.0;

    if ($amountValue === null) {
        $formattedAmount = '-';
    } elseif ($targetCode !== '' && $rate > 0) {
        $sourceCode = strtoupper((string) $currency);
        $displayValue = $sourceCode === 'IDR'
            ? $amountValue / $rate
            : $amountValue;
        $meta = \App\Support\Currency::meta($targetCode);
        $symbol = trim((string) ($targetSymbol ?? '')) ?: (trim((string) ($meta['symbol'] ?? '')) ?: $targetCode);
        $decimals = in_array($targetCode, ['USD', 'TWD', 'CNY'], true) ? 2 : 0;
        $number = number_format($displayValue, $decimals, '.', ',');
        $formattedAmount = $targetCode === 'USD' ? $symbol.$number : $symbol.' '.$number;
    } else {
        $formattedAmount = \App\Support\Currency::format($amountValue, (string) $currency);
    }
@endphp

<span {{ $attributes }}>{{ $formattedAmount }}</span>
