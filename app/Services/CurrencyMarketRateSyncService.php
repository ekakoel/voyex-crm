<?php

namespace App\Services;

use App\Models\Currency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CurrencyMarketRateSyncService
{
    private const TARGET_CURRENCIES = ['CNY', 'TWD', 'USD'];

    /**
     * Refresh every registered currency using IDR as the base currency.
     *
     * @return array{success:bool,updated:int,skipped:int,updated_codes:array<int,string>,skipped_codes:array<int,string>,message?:string}
     */
    public function syncAllRegisteredCurrencies(): array
    {
        $currencies = Currency::query()
            ->where('code', '!=', 'IDR')
            ->orderBy('code')
            ->get();

        if ($currencies->isEmpty()) {
            return [
                'success' => true,
                'updated' => 0,
                'skipped' => 0,
                'updated_codes' => [],
                'skipped_codes' => [],
            ];
        }

        try {
            $response = Http::timeout((int) config('services.fx.timeout', 10))
                ->retry(2, 300)
                ->acceptJson()
                ->get((string) config('services.fx.url', 'https://api.frankfurter.dev/v2/rates'), [
                    'base' => 'IDR',
                ]);
        } catch (Throwable $exception) {
            Log::warning('Manual currency rate refresh failed: provider connection error.', [
                'message' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'updated' => 0,
                'skipped' => $currencies->count(),
                'updated_codes' => [],
                'skipped_codes' => $currencies->pluck('code')->map(fn ($code) => strtoupper((string) $code))->all(),
                'message' => 'Frankfurter API could not be reached. Existing currency rates were not changed.',
            ];
        }

        if (! $response->successful()) {
            Log::warning('Manual currency rate refresh failed: provider returned an HTTP error.', [
                'status' => $response->status(),
            ]);

            return [
                'success' => false,
                'updated' => 0,
                'skipped' => $currencies->count(),
                'updated_codes' => [],
                'skipped_codes' => $currencies->pluck('code')->map(fn ($code) => strtoupper((string) $code))->all(),
                'message' => 'Frankfurter API returned an error. Existing currency rates were not changed.',
            ];
        }

        $rates = collect($response->json() ?? [])
            ->filter(fn ($row) => is_array($row)
                && strtoupper((string) ($row['base'] ?? '')) === 'IDR'
                && isset($row['quote'], $row['rate'])
                && is_numeric($row['rate'])
                && (float) $row['rate'] > 0)
            ->keyBy(fn (array $row) => strtoupper((string) $row['quote']));

        $now = now();
        $updatedCodes = [];
        $skippedCodes = [];

        DB::transaction(function () use ($currencies, $rates, $now, &$updatedCodes, &$skippedCodes): void {
            foreach ($currencies as $currency) {
                $code = strtoupper((string) $currency->code);
                $idrPerCurrency = (float) data_get($rates->get($code), 'rate', 0);

                if ($idrPerCurrency <= 0) {
                    $skippedCodes[] = $code;
                    continue;
                }

                $newRate = round(1 / $idrPerCurrency, 6);
                if ($newRate <= 0) {
                    $skippedCodes[] = $code;
                    continue;
                }

                $oldRate = (float) $currency->rate_to_idr;

                $currency->forceFill([
                    'rate_to_idr' => $newRate,
                    'market_rate_to_idr' => $newRate,
                    'market_rate_synced_at' => $now,
                ])->save();

                if ($oldRate !== $newRate) {
                    $currency->rateHistories()->create([
                        'old_rate_to_idr' => $oldRate,
                        'new_rate_to_idr' => $newRate,
                        'changed_by' => auth()->id(),
                        'changed_at' => $now,
                    ]);
                }

                $updatedCodes[] = $code;
            }
        });

        return [
            'success' => true,
            'updated' => count($updatedCodes),
            'skipped' => count($skippedCodes),
            'updated_codes' => $updatedCodes,
            'skipped_codes' => $skippedCodes,
        ];
    }

    /**
     * @return array{updated:int, skipped:int, fetched_at:Carbon|null}
     */
    public function sync(bool $force = false): array
    {
        $currencies = Currency::query()
            ->where('is_active', true)
            ->whereIn('code', self::TARGET_CURRENCIES)
            ->orderBy('code')
            ->get(['id', 'code', 'rate_to_idr', 'market_rate_to_idr', 'market_rate_synced_at']);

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

                $newRate = round((float) $rate, 6);
                $oldRate = (float) $currency->rate_to_idr;

                $currency->forceFill([
                    'rate_to_idr' => $newRate,
                    'market_rate_to_idr' => $newRate,
                    'market_rate_synced_at' => $now,
                ])->save();

                if ($oldRate !== $newRate) {
                    $currency->rateHistories()->create([
                        'old_rate_to_idr' => $oldRate,
                        'new_rate_to_idr' => $newRate,
                        'changed_by' => auth()->id(),
                        'changed_at' => $now,
                    ]);
                }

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
