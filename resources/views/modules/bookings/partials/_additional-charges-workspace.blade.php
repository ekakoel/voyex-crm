@php
    $additionalCharges = $booking->additionalCharges ?? collect();
    $additionalChargeCurrency = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
    $additionalChargeRate = $additionalChargeCurrency === 'IDR' ? 1.0 : \App\Support\Currency::snapshotRate($additionalChargeCurrency, $booking->quotation?->exchange_rate_to_idr);
@endphp

@if ($additionalCharges->isNotEmpty())
    <div id="booking-additional-charges" class="module-card p-6 space-y-4">
        <div>
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Additional Services & Charges') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Additional services and charges are informational billable items. They do not require vendor booking, confirmation, vouchers, or operational management.') }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="table-header">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($additionalCharges as $index => $charge)
                        <tr>
                            <td class="px-3 py-2">{{ $index + 1 }}</td>
                            <td class="px-3 py-2">{{ $charge->description }}</td>
                            <td class="px-3 py-2 text-right">{{ (int) $charge->qty }}</td>
                            <td class="px-3 py-2 text-right"><x-ui.money :amount="(float) $charge->unit_price" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></td>
                            <td class="px-3 py-2 text-right font-semibold"><x-ui.money :amount="(float) $charge->total" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-end gap-4 border-t border-gray-200 pt-3 dark:border-gray-700">
            <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Additional Services & Charges Total') }}</span>
            <span class="text-base font-bold"><x-ui.money :amount="$additionalCharges->sum(fn ($charge) => (float) ($charge->total ?? 0))" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></span>
        </div>
    </div>
@endif
