@php
    $chargeRows = collect();

    foreach (($booking->additionalCharges ?? collect()) as $legacyCharge) {
        $chargeRows->push([
            'adjustment' => null,
            'day' => 0,
            'service_date' => null,
            'description' => (string) $legacyCharge->description,
            'qty' => (int) $legacyCharge->qty,
            'unit_price' => (float) $legacyCharge->unit_price,
            'total' => (float) $legacyCharge->total,
            'status' => 'active',
        ]);
    }

    foreach (($booking->adjustments ?? collect()) as $adjustment) {
        if ((string) $adjustment->type !== 'extra_charge' || data_get($adjustment->metadata, 'source') !== 'booking_extras') {
            continue;
        }

        $qty = max(1, (int) data_get($adjustment->metadata, 'quantity', 1));
        $total = (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0);
        $unitPrice = (float) data_get($adjustment->metadata, 'unit_price_idr', $total / $qty);

        $chargeRows->push([
            'adjustment' => $adjustment,
            'day' => (int) data_get($adjustment->metadata, 'day_number', 0),
            'service_date' => data_get($adjustment->metadata, 'service_date'),
            'description' => (string) ($adjustment->title ?? $adjustment->description ?? '-'),
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'total' => $total,
            'status' => (string) $adjustment->status,
        ]);
    }

    $chargeRows = $chargeRows->sortBy([
        ['day', 'asc'],
        ['description', 'asc'],
    ])->values();
    $activeChargeTotal = $chargeRows
        ->filter(fn (array $row) => in_array($row['status'], ['active', 'approved', 'applied'], true))
        ->sum(fn (array $row) => (float) $row['total']);
    $chargeIndex = 0;
@endphp

<div id="booking-additional-charges-table">
    @if ($chargeRows->isEmpty())
        <p class="py-4 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('No additional services or charges have been recorded.') }}</p>
    @else
        <div class="responsive-data-shell">
            <div class="responsive-data-mobile space-y-3">
                @foreach ($chargeRows->groupBy('day') as $dayNumber => $dayRows)
                    @php
                        $firstDatedRow = $dayRows->first(fn (array $row) => filled($row['service_date']));
                        $dayDate = $firstDatedRow['service_date'] ?? null;
                    @endphp
                    <section class="responsive-group-card">
                        @if ((int) $dayNumber > 0)
                            <header class="responsive-group-header">
                                <span class="font-semibold">{{ ui_phrase('Day :day', ['day' => $dayNumber]) }}</span>
                                @if ($dayDate)
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $dayDate }}</span>
                                @endif
                            </header>
                        @endif
                        <div class="space-y-3">
                            @foreach ($dayRows as $row)
                                @php
                                    $adjustment = $row['adjustment'];
                                    $includedProformaId = (int) data_get($adjustment?->metadata, 'included_in_proforma_id', 0);
                                    $includedProforma = $includedProformaId > 0
                                        ? ($booking->invoices ?? collect())->firstWhere('id', $includedProformaId)
                                        : null;
                                    $canManageCharge = $adjustment
                                        && in_array($row['status'], ['approved', 'applied'], true)
                                        && (! $adjustment->generatedInvoice || ($adjustment->generatedInvoice->isEditable() && ! $adjustment->generatedInvoice->hasActivePayments()))
                                        && (! $includedProforma || ($includedProforma->isEditable() && ! $includedProforma->hasActivePayments()));
                                @endphp
                                <article class="responsive-item-card">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $row['description'] }}</p>
                                            @if ($adjustment)
                                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $adjustment->adjustment_number }}</p>
                                            @endif
                                        </div>
                                        <x-ui.status-badge :status="$row['status']" size="xs" />
                                    </div>
                                    <div class="mt-3 grid grid-cols-3 gap-2 border-t border-gray-100 pt-3 dark:border-gray-700">
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Qty') }}</p>
                                            <p class="mt-1 text-sm font-medium">{{ $row['qty'] }}</p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Amount') }}</p>
                                            <p class="mt-1 text-sm font-medium"><x-ui.transaction-money :amount="$row['unit_price']" :quotation="$booking->quotation" /></p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Total') }}</p>
                                            <p class="mt-1 text-sm font-semibold"><x-ui.transaction-money :amount="$row['total']" :quotation="$booking->quotation" /></p>
                                        </div>
                                    </div>
                                    @if ($adjustment)
                                        <div class="mt-3 flex items-center justify-end gap-1 border-t border-gray-100 pt-2 dark:border-gray-700">
                                            <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('View Detail') }}" aria-label="{{ ui_phrase('View Detail') }}" x-on:click="$dispatch('open-modal', 'booking-extra-charge-detail-{{ $adjustment->id }}')"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                            @if ($canManageCharge)
                                                <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Edit Additional Charge') }}" aria-label="{{ ui_phrase('Edit Additional Charge') }}" x-on:click="$dispatch('open-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                                                <button type="button" class="btn-ghost-sm text-rose-600" title="{{ ui_phrase('Cancel Additional Charge') }}" aria-label="{{ ui_phrase('Cancel Additional Charge') }}" x-on:click="$dispatch('open-modal', 'cancel-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-ban" aria-hidden="true"></i></button>
                                            @endif
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="responsive-data-desktop overflow-x-auto">
                <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="table-header">
                        <tr>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Total') }}</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Status') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($chargeRows->groupBy('day') as $dayNumber => $dayRows)
                            @if ((int) $dayNumber > 0)
                                @php
                                    $firstDatedRow = $dayRows->first(fn (array $row) => filled($row['service_date']));
                                    $dayDate = $firstDatedRow['service_date'] ?? null;
                                @endphp
                                <tr class="bg-gray-50 dark:bg-gray-800/70">
                                    <td colspan="7" class="px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                                        {{ ui_phrase('Day :day', ['day' => $dayNumber]) }}
                                        @if ($dayDate)
                                            <span class="ml-2 text-xs font-normal text-gray-500 dark:text-gray-400">{{ $dayDate }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            @foreach ($dayRows as $row)
                                @php
                                    $chargeIndex++;
                                    $adjustment = $row['adjustment'];
                                    $includedProformaId = (int) data_get($adjustment?->metadata, 'included_in_proforma_id', 0);
                                    $includedProforma = $includedProformaId > 0
                                        ? ($booking->invoices ?? collect())->firstWhere('id', $includedProformaId)
                                        : null;
                                    $canManageCharge = $adjustment
                                        && in_array($row['status'], ['approved', 'applied'], true)
                                        && (! $adjustment->generatedInvoice || ($adjustment->generatedInvoice->isEditable() && ! $adjustment->generatedInvoice->hasActivePayments()))
                                        && (! $includedProforma || ($includedProforma->isEditable() && ! $includedProforma->hasActivePayments()));
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-center text-sm text-gray-500 dark:text-gray-400">{{ $chargeIndex }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">
                                        <div class="font-medium">{{ $row['description'] }}</div>
                                        @if ($adjustment)
                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $adjustment->adjustment_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200">{{ $row['qty'] }}</td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="$row['unit_price']" :quotation="$booking->quotation" /></td>
                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-800 dark:text-gray-100"><x-ui.transaction-money :amount="$row['total']" :quotation="$booking->quotation" /></td>
                                    <td class="px-4 py-3 text-center"><x-ui.status-badge :status="$row['status']" size="xs" /></td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($adjustment)
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('View Detail') }}" aria-label="{{ ui_phrase('View Detail') }}" x-on:click="$dispatch('open-modal', 'booking-extra-charge-detail-{{ $adjustment->id }}')"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                                @if ($canManageCharge)
                                                    <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Edit Additional Charge') }}" aria-label="{{ ui_phrase('Edit Additional Charge') }}" x-on:click="$dispatch('open-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                                                    <button type="button" class="btn-ghost-sm text-rose-600" title="{{ ui_phrase('Cancel Additional Charge') }}" aria-label="{{ ui_phrase('Cancel Additional Charge') }}" x-on:click="$dispatch('open-modal', 'cancel-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-ban" aria-hidden="true"></i></button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="mt-4 flex items-center justify-end gap-4 border-t border-gray-200 pt-3 dark:border-gray-700">
        <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Additional Services & Charges Total') }}</span>
        <span class="text-base font-bold"><x-ui.transaction-money :amount="$activeChargeTotal" :quotation="$booking->quotation" /></span>
    </div>
</div>
