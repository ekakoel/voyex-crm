@php
    $financeAdjustments = $booking->adjustments->sortByDesc('created_at');
@endphp

@if ($financeAdjustments->isNotEmpty())
    <div class="overflow-x-auto">
        <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="table-header">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Number') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Type') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach ($financeAdjustments as $adjustment)
                    <tr>
                        <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $adjustment->adjustment_number }}</td>
                        <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ ui_phrase((string) ($adjustment->type ?: $adjustment->adjustment_type)) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                            {{ trim((string) ($adjustment->description ?? '')) ?: (trim((string) ($adjustment->reason ?? '')) ?: (trim((string) ($adjustment->title ?? '')) ?: '-')) }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200">
                            <x-ui.transaction-money :amount="(float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0)" :quotation="$booking->quotation" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ((string) $adjustment->type === 'extra_charge' && data_get($adjustment->metadata, 'source') === 'booking_extras' && in_array((string) $adjustment->status, ['approved', 'applied'], true) && (! $adjustment->generatedInvoice || ($adjustment->generatedInvoice->isEditable() && ! $adjustment->generatedInvoice->hasActivePayments())))
                                <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Edit Additional Charge') }}" aria-label="{{ ui_phrase('Edit Additional Charge') }}" x-on:click="$dispatch('open-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                            @endif
                            <button type="button" class="btn-outline-sm" title="{{ ui_phrase('View Adjustment Details') }}" aria-label="{{ ui_phrase('View Adjustment Details') }}" x-on:click="$dispatch('open-modal', 'booking-edit-adjustment-{{ $adjustment->id }}')">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                <span class="sr-only">{{ ui_phrase('View Adjustment Details') }}</span>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @foreach ($financeAdjustments as $adjustment)
        @if ((string) $adjustment->type === 'extra_charge' && data_get($adjustment->metadata, 'source') === 'booking_extras' && in_array((string) $adjustment->status, ['approved', 'applied'], true) && (! $adjustment->generatedInvoice || ($adjustment->generatedInvoice->isEditable() && ! $adjustment->generatedInvoice->hasActivePayments())))
            @php
                $extraChargeQty = max(1, (int) data_get($adjustment->metadata, 'quantity', 1));
                $extraChargeDay = (int) data_get($adjustment->metadata, 'day_number', 0);
                $extraChargeRate = \\App\\Support\\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);
                $extraChargeDecimals = \\App\\Support\\Currency::decimalPlaces($currencyCode);
                $extraChargeUnitPrice = (float) data_get($adjustment->metadata, 'unit_price_idr', (float) ($adjustment->calculated_amount ?? $adjustment->amount) / $extraChargeQty) / $extraChargeRate;
                $extraChargeMinimumUnit = 1 / (10 ** $extraChargeDecimals);
            @endphp
            <x-modal name="edit-booking-extra-charge-{{ $adjustment->id }}" focusable maxWidth="2xl">
                <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Edit Additional Charge') }}</h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $adjustment->title }}</p>
                        </div>
                        <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <form method="POST" action="{{ route('bookings.extras.charges.update', [$booking, $adjustment]) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="booking_extra_charge_edit" value="1">
                        <input type="hidden" name="booking_extra_charge_id" value="{{ $adjustment->id }}">
                        <div>
                            <x-input-label for="extra-charge-description-{{ $adjustment->id }}" :value="ui_phrase('Description')" />
                            <input id="extra-charge-description-{{ $adjustment->id }}" name="description" class="app-input" maxlength="255" value="{{ old('booking_extra_charge_id') == $adjustment->id ? old('description', $adjustment->title) : $adjustment->title }}" required>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <x-input-label for="extra-charge-day-{{ $adjustment->id }}" :value="ui_phrase('Booking Day')" />
                                <select id="extra-charge-day-{{ $adjustment->id }}" name="day_number" class="app-input" required>
                                    <option value="">{{ ui_phrase('Select a booking day') }}</option>
                                    @foreach ($serviceDayOptions as $dayNumber => $serviceDayDate)
                                        @if ($serviceDayDate)
                                            <option value="{{ $dayNumber }}" @selected((string) (old('booking_extra_charge_id') == $adjustment->id ? old('day_number', $extraChargeDay) : $extraChargeDay) === (string) $dayNumber)>{{ ui_phrase('Day :day', ['day' => $dayNumber]) }} — {{ $serviceDayDate }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <x-input-label for="extra-charge-qty-{{ $adjustment->id }}" :value="ui_phrase('Quantity')" />
                                <input id="extra-charge-qty-{{ $adjustment->id }}" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ old('booking_extra_charge_id') == $adjustment->id ? old('qty', $extraChargeQty) : $extraChargeQty }}" required>
                            </div>
                            <div class="sm:col-span-2">
                                <x-input-label for="extra-charge-unit-price-{{ $adjustment->id }}" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" />
                                <x-money-input id="extra-charge-unit-price-{{ $adjustment->id }}" name="unit_price" :value="old('booking_extra_charge_id') == $adjustment->id ? old('unit_price', $extraChargeUnitPrice) : $extraChargeUnitPrice" :currency="$currencyCode" :badge="$currencySymbol" :min="$extraChargeMinimumUnit" required />
                            </div>
                            <div class="sm:col-span-2">
                                <x-input-label for="extra-charge-reason-{{ $adjustment->id }}" :value="ui_phrase('Reason')" />
                                <textarea id="extra-charge-reason-{{ $adjustment->id }}" name="reason" rows="2" class="app-input">{{ old('booking_extra_charge_id') == $adjustment->id ? old('reason', $adjustment->reason) : $adjustment->reason }}</textarea>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                            <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')">{{ ui_phrase('Close') }}</button>
                            <button type="submit" class="btn-primary">{{ ui_phrase('Save Changes') }}</button>
                        </div>
                    </form>
                    @if ($errors->any() && old('booking_extra_charge_edit') === '1' && (int) old('booking_extra_charge_id') === (int) $adjustment->id)
                        <span class="hidden" x-init="$nextTick(() => $dispatch('open-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}'))"></span>
                    @endif
                </div>
            </x-modal>
        @endif
    @endforeach

    @foreach ($financeAdjustments as $adjustment)
        @php
            $adjustmentDescription = trim((string) ($adjustment->description ?? ''));
            $adjustmentReason = trim((string) ($adjustment->reason ?? ''));
        @endphp
        <x-modal name="booking-edit-adjustment-{{ $adjustment->id }}" maxWidth="2xl">
            <div class="space-y-4 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $adjustment->adjustment_number }}</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $adjustment->title }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Type') }}</p><p>{{ ui_phrase((string) ($adjustment->adjustment_type ?? $adjustment->type)) }}</p></div>
                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Impact Type') }}</p><p>{{ ui_phrase((string) $adjustment->impact_type) }}</p></div>
                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Amount') }}</p><p><x-ui.transaction-money :amount="(float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0)" :quotation="$booking->quotation" /></p></div>
                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Booking Item') }}</p><p>{{ $adjustment->bookingItem?->description ?? '-' }}</p></div>
                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Related Invoice') }}</p><p>{{ $adjustment->invoice?->invoice_number ?? '-' }}</p></div>
                    <div>
                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Generated Invoice') }}</p>
                        @if ($adjustment->generatedInvoice)
                            <a class="text-primary-600 hover:underline" href="{{ route('invoices.show', $adjustment->generatedInvoice) }}">{{ $adjustment->generatedInvoice->invoice_number }}</a>
                        @else
                            <p>-</p>
                        @endif
                    </div>
                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Created By') }}</p><p>{{ $adjustment->creator?->name ?? '-' }}</p></div>
                    @if ($adjustmentDescription !== '')
                        <div class="sm:col-span-2"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Description') }}</p><p class="whitespace-pre-line">{{ $adjustmentDescription }}</p></div>
                    @endif
                    @if ($adjustmentReason !== '')
                        <div class="sm:col-span-2"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Reason') }}</p><p class="whitespace-pre-line">{{ $adjustmentReason }}</p></div>
                    @endif
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 pt-3 dark:border-gray-700">
                    <button type="button" class="btn-ghost" x-on:click="$dispatch('close-modal', 'booking-edit-adjustment-{{ $adjustment->id }}')">{{ ui_phrase('Close') }}</button>
                </div>
            </div>
        </x-modal>
    @endforeach
@endif
