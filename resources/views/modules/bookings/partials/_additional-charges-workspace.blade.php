@php
    $additionalCharges = $booking->additionalCharges ?? collect();
    $additionalChargeTotals = [
        'included' => (float) $additionalCharges->where('status', 'included')->sum('total'),
        'excluded' => (float) $additionalCharges->where('status', 'excluded')->sum('total'),
        'pending' => (float) $additionalCharges->where('status', 'pending')->sum('total'),
    ];
    $additionalChargeCurrency = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
    $additionalChargeRate = $additionalChargeCurrency === 'IDR' ? 1.0 : \App\Support\Currency::snapshotRate($additionalChargeCurrency, $booking->quotation?->exchange_rate_to_idr);
    $proformaIssued = $booking->invoices->contains(fn ($invoice) => (string) $invoice->invoice_type === 'proforma' && ! in_array((string) $invoice->status, ['draft', 'void', 'cancelled'], true));
@endphp

@if ($additionalCharges->isNotEmpty())
    <div id="booking-additional-charges" class="module-card p-6 space-y-4">
        <div>
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Additional Services & Charges') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Quotation additional services are not operational bookings and do not require vendor booking or vouchers. Confirm whether each charge is included in customer billing.') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Included') }}</p><p class="text-sm font-semibold"><x-ui.money :amount="$additionalChargeTotals['included']" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></p></div>
            <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Excluded') }}</p><p class="text-sm font-semibold"><x-ui.money :amount="$additionalChargeTotals['excluded']" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></p></div>
            <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Pending') }}</p><p class="text-sm font-semibold"><x-ui.money :amount="$additionalChargeTotals['pending']" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></p></div>
        </div>
        <div class="overflow-x-auto">
            <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="table-header">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Billing Decision') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($additionalCharges as $index => $charge)
                        <tr>
                            <td class="px-3 py-2">{{ $index + 1 }}</td>
                            <td class="px-3 py-2">{{ $charge->description }}</td>
                            <td class="px-3 py-2 text-right">{{ (int) $charge->qty }}</td>
                            <td class="px-3 py-2 text-right"><x-ui.money :amount="(float) $charge->total" currency="IDR" :target-currency="$additionalChargeCurrency" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="$additionalChargeRate" /></td>
                            <td class="px-3 py-2">
                                @if ($proformaIssued || $booking->isFinal() || $booking->isCancelled())
                                    <x-ui.status-badge :status="(string) $charge->status" size="xs" />
                                @else
                                    <form method="POST" action="{{ route('bookings.additional-charges.update', [$booking, $charge]) }}" class="flex flex-nowrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="app-input min-w-32 min-h-[31px] text-xs">
                                            <option value="included" @selected($charge->status === 'included')>{{ ui_phrase('Include') }}</option>
                                            <option value="excluded" @selected($charge->status === 'excluded')>{{ ui_phrase('Exclude') }}</option>
                                            <option value="pending" @selected($charge->status === 'pending')>{{ ui_phrase('Pending') }}</option>
                                        </select>
                                        <button type="submit" class="btn-outline-sm min-h-[31px] px-3 py-3 whitespace-nowrap">{{ ui_phrase('Save') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($proformaIssued)
            <p class="text-xs text-amber-700 dark:text-amber-300">{{ ui_phrase('Billing decisions are locked because the Proforma invoice has been issued.') }}</p>
        @else
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Included charges are added to Proforma and Final Invoice. Excluded and Pending charges are not billed.') }}</p>
        @endif
    </div>
@endif
