<?php

namespace App\Support;

use App\Models\Currency as CurrencyModel;
use InvalidArgumentException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Currency
{
    private const CACHE_KEY = 'currencies:all_meta:v1';

    private const CACHE_TTL_SECONDS = 300;

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function current(): string
    {
        $currencies = static::allMeta();

        if ($currencies->isNotEmpty()) {
            $default = $currencies->first(fn (array $currency): bool => $currency['is_default'] && $currency['is_active']);
            if (is_array($default) && ! empty($default['code'])) {
                return (string) $default['code'];
            }
        }

        return 'IDR';
    }

    /**
     * Rates are stored as IDR per one unit of the currency.
     */
    public static function rate(string $from, string $to): float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if ($from === $to) {
            return 1.0;
        }

        $currencies = static::allMeta()->keyBy('code');
        $fromRate = (float) ($currencies->get($from)['rate_to_idr'] ?? 0);
        $toRate = (float) ($currencies->get($to)['rate_to_idr'] ?? 0);

        if (! is_finite($fromRate) || ! is_finite($toRate) || $fromRate <= 0 || $toRate <= 0) {
            throw new InvalidArgumentException("Missing or invalid registered exchange rate for {$from} to {$to}.");
        }

        return $fromRate / $toRate;
    }

    public static function convert(float $amount, string $from, ?string $to = null): float
    {
        $target = strtoupper(trim((string) ($to ?: static::current())));

        return $amount * static::rate($from, $target);
    }

    public static function meta(string $code): ?array
    {
        return static::allMeta()
            ->first(fn (array $currency): bool => $currency['code'] === strtoupper(trim($code)));
    }

    /**
     * Resolve a persisted quotation currency snapshot rate without inventing a fallback.
     */
    public static function snapshotRate(string $currencyCode, mixed $exchangeRateToIdr): float
    {
        $code = strtoupper(trim($currencyCode));

        if ($code === 'IDR') {
            return 1.0;
        }

        $rate = is_numeric($exchangeRateToIdr) ? (float) $exchangeRateToIdr : 0.0;
        if (! is_finite($rate) || $rate <= 0) {
            throw new InvalidArgumentException("Invalid saved quotation exchange-rate snapshot for {$code}.");
        }

        return $rate;
    }

    public static function resolvePaymentAmountIdr(
        mixed $amountIdr,
        mixed $amount,
        string $paymentCurrencyCode,
        mixed $paymentExchangeRate,
        string $quotationCurrencyCode,
        mixed $quotationExchangeRate
    ): float {
        if ($amountIdr !== null && $amountIdr !== '') {
            return (float) $amountIdr;
        }

        $paymentCode = strtoupper(trim($paymentCurrencyCode)) ?: 'IDR';
        $quotationCode = strtoupper(trim($quotationCurrencyCode)) ?: 'IDR';
        $rateIsMissing = $paymentExchangeRate === null
            || (is_numeric($paymentExchangeRate) && (float) $paymentExchangeRate === 0.0);

        if ($rateIsMissing && $paymentCode === $quotationCode) {
            $paymentExchangeRate = $quotationExchangeRate;
        }

        return (float) ($amount ?? 0) * static::snapshotRate($paymentCode, $paymentExchangeRate);
    }

    public static function symbol(string $code, ?string $symbolOverride = null): string
    {
        $code = strtoupper(trim($code)) ?: 'IDR';
        $override = trim((string) ($symbolOverride ?? ''));
        $metadata = static::meta($code) ?? [];
        $metadataSymbol = trim((string) ($metadata['symbol'] ?? ''));

        return $override !== '' && strtoupper($override) !== $code
            ? $override
            : ($metadataSymbol !== '' ? $metadataSymbol : ($code === 'IDR' ? 'Rp' : $code));
    }

    public static function decimalPlaces(string $code): int
    {
        $meta = static::meta($code);

        return max(0, (int) ($meta['decimal_places'] ?? 0));
    }

    public static function precisionMap(): array
    {
        return static::allMeta()
            ->mapWithKeys(
                static fn (array $meta): array => [
                    $meta['code'] => max(0, (int) ($meta['decimal_places'] ?? 0)),
                ]
            )
            ->all();
    }

    /**
     * Format an amount already expressed in the given currency.
     * Precision and symbol come from the currency master; IDR retains Indonesian separators.
     */
    public static function formatValue(?float $amount, string $currency, ?string $symbol = null): string
    {
        if ($amount === null) {
            return '-';
        }

        $code = strtoupper(trim($currency)) ?: 'IDR';
        $resolvedSymbol = static::symbol($code, $symbol);
        $decimals = static::decimalPlaces($code);
        $isIdr = $code === 'IDR';
        $number = number_format(
            $amount,
            $decimals,
            $isIdr ? ',' : '.',
            $isIdr ? '.' : ','
        );
        return $resolvedSymbol.' '.$number;
    }

    public static function formatRate(?float $rate): string
    {
        if ($rate === null) {
            return '-';
        }

        if (! is_finite($rate) || $rate <= 0) {
            throw new InvalidArgumentException('Invalid exchange rate for display.');
        }

        return rtrim(rtrim(number_format($rate, 8, '.', ','), '0'), '.');
    }

    public static function format(?float $amount, string $fromCurrency = 'IDR', ?string $toCurrency = null): string
    {
        if ($amount === null) {
            return '-';
        }

        $target = strtoupper(trim((string) ($toCurrency ?: static::current())));
        $value = static::convert((float) $amount, $fromCurrency, $target);

        return static::formatValue($value, $target);
    }

    public static function activeOptions(): Collection
    {
        return static::allMeta()
            ->filter(fn (array $currency): bool => $currency['is_active'])
            ->values()
            ->map(fn (array $currency) => (object) $currency);
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{
     *     code: string,
     *     name: string,
     *     symbol: string|null,
     *     rate_to_idr: float,
     *     decimal_places: int,
     *     is_active: bool,
     *     is_default: bool
     * }>
     */
    private static function allMeta(): Collection
    {
        if (! SchemaInspector::hasTable('currencies')) {
            return collect();
        }

        return Cache::remember(self::CACHE_KEY, now()->addSeconds(self::CACHE_TTL_SECONDS), function (): Collection {
            return CurrencyModel::query()
                ->orderByDesc('is_default')
                ->orderBy('code')
                ->get(['code', 'name', 'symbol', 'rate_to_idr', 'decimal_places', 'is_active', 'is_default'])
                ->map(function (CurrencyModel $currency): array {
                    return [
                        'code' => strtoupper((string) $currency->code),
                        'name' => (string) $currency->name,
                        'symbol' => $currency->symbol,
                        'rate_to_idr' => (float) $currency->rate_to_idr,
                        'decimal_places' => max(0, (int) $currency->decimal_places),
                        'is_active' => (bool) $currency->is_active,
                        'is_default' => (bool) $currency->is_default,
                    ];
                })
                ->values();
        });
    }
}
