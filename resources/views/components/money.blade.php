@props([
    'amount' => null,
    'currency' => 'IDR',
    'targetCurrency' => null,
    'targetSymbol' => null,
    'exchangeRate' => null,
])

@php
    $amountValue = $amount !== null ? (float) $amount : null;
    $sourceCode = strtoupper(trim((string) $currency)) ?: 'IDR';
    $targetCode = strtoupper(trim((string) ($targetCurrency ?: '')));

    if ($amountValue === null) {
        $formattedAmount = '-';
    } elseif ($targetCode !== '' && is_numeric($exchangeRate) && (float) $exchangeRate > 0) {
        $rate = (float) $exchangeRate;
        $displayValue = $sourceCode === 'IDR'
            ? $amountValue / $rate
            : ($sourceCode === $targetCode ? $amountValue : \App\Support\Currency::convert($amountValue, $sourceCode, $targetCode));
        $formattedAmount = \App\Support\Currency::formatValue($displayValue, $targetCode, $targetSymbol);
    } else {
        $formattedAmount = \App\Support\Currency::formatValue(
            \App\Support\Currency::convert($amountValue, $sourceCode, $targetCode ?: null),
            $targetCode ?: \App\Support\Currency::current()
        );
    }
@endphp

<span {{ $attributes }}>{{ $formattedAmount }}</span>
