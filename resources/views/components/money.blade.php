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
    } elseif ($targetCode !== '' && $sourceCode === $targetCode) {
        $formattedAmount = \App\Support\Currency::formatValue($amountValue, $targetCode, $targetSymbol);
    } elseif ($targetCode !== '') {
        $rate = is_numeric($exchangeRate) ? (float) $exchangeRate : 0.0;
        if (! is_finite($rate) || $rate <= 0) {
            throw new \InvalidArgumentException("Missing or invalid exchange-rate snapshot for {$targetCode}.");
        }

        $displayValue = $sourceCode === 'IDR'
            ? $amountValue / $rate
            : \App\Support\Currency::convert($amountValue, $sourceCode, $targetCode);
        $formattedAmount = \App\Support\Currency::formatValue($displayValue, $targetCode, $targetSymbol);
    } else {
        $formattedAmount = \App\Support\Currency::format($amountValue, $sourceCode);
    }
@endphp

<span {{ $attributes }}>{{ $formattedAmount }}</span>
