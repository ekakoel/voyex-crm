<?php

namespace App\\Services;

use App\\Models\\Currency;
use Illuminate\\Support\\Carbon;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Http;
use Illuminate\\Support\\Facades\\Log;
use Throwable;

class CurrencyMarketRateSyncService
{
    private const TARGET_CURRENCIES = ['CNY', 'TWD', 'USD'];

    /**
     * @return array{updated:int, skipped:int, fetched_at:Carbon|null}
     */
    public function sync(bool $force = false): array
    {
        $currencies = Currency::query()
            ->where('is_active', true)
            ->whereIn('code', self::TARGET_CURRENCIES)
            ->orderBy('code')
            ->get(['id', 'code', 'market_rate_to_idr', 'market_rate_synced_at']);

        if ($currencies->isEmpty()) {
            return ['updated' => 0, 'skipped' => 0, 'fetched_at' => null];
        }

        $today = now()->toDateString();
        if (! $force && $currencies->every(function (Currency $currency) use ($today): bool {
            return optional($currency->market_rate_synced_at)->toDateString() === $today;
        })) {
            return ['updated' => 0, 'skipped' => $currencies->count(), 'fetched_at' => null];
        }

        try {
            $response = Http::timeout((int) config('services.fx.timeout', 10))
                ->retry(2, 300)
                ->acceptJson()
                ->get((string) config('services.fx.url', 'https://api.frankfurter.dev/v2/rates'), [
                    'base' => 'USD',
                    'quotes' => 'IDR,CNY,TWD',
                ]);
        } catch (Throwable $exception) {
            Log::warning('Currency market rate sync failed: provider connection error.', [
                'message' => $exception->getMessage(),
            ]);

            return ['updated' => 0, 'skipped' => $currencies->count(), 'fetched_at' => null];
        }

        if (! $response->successful()) {
            Log::warning('Currency market rate sync failed: provider returned an HTTP error.', [
                'status' => $response->status(),
            ]);

            return ['updated' => 0, 'skipped' => $currencies->count(), 'fetched_at' => null];
        }

        $rows = collect($response->json() ?? [])
            ->filter(fn ($row) => is_array($row) && isset($row['quote'], $row['rate']))
            ->keyBy(fn (array $row) => strtoupper((string) $row['quote']));

        $idrPerUsd = (float) data_get($rows->get('IDR'), 'rate', 0);
        $cnyPerUsd = (float) data_get($rows->get('CNY'), 'rate', 0);
        $twdPerUsd = (float) data_get($rows->get('TWD'), 'rate', 0);

        if ($idrPerUsd <= 0 || $cnyPerUsd <= 0 || $twdPerUsd <= 0) {
            Log::warning('Currency market rate sync failed: Frankfurter response is incomplete or contains invalid rates.', [
                'available_quotes' => $rows->keys()->all(),
            ]);

            return ['updated' => 0, 'skipped' => $currencies->count(), 'fetched_at' => null];
        }

        $ratesToIdr = [
            'USD' => $idrPerUsd,
            'CNY' => $idrPerUsd / $cnyPerUsd,
            'TWD' => $idrPerUsd / $twdPerUsd,
        ];

        $now = now();
        $updated = 0;

        DB::transaction(function () use ($currencies, $ratesToIdr, $now, &$updated): void {
            foreach ($currencies as $currency) {
                $rate = $ratesToIdr[strtoupper((string) $currency->code)] ?? null;
                if (! is_numeric($rate) || (float) $rate <= 0) {
                    continue;
                }

                $currency->forceFill([
                    'market_rate_to_idr' => round((float) $rate, 6),
                    'market_rate_synced_at' => $now,
                ])->save();

                $updated++;
            }
        });

        return [
            'updated' => $updated,
            'skipped' => max(0, $currencies->count() - $updated),
            'fetched_at' => $now,
        ];
    }
}
