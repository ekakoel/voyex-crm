@php
    $bookingExtraItems = ($booking->items ?? collect())
        ->filter(fn ($item) => data_get($item->serviceable_meta, 'origin') === 'booking_extra')
        ->sortBy('service_date')
        ->values();
@endphp

@if ($bookingExtraItems->isNotEmpty())
    <x-ui.section-card :title="ui_phrase('Booking Extras')">
        <div class="responsive-data-shell">
            <div class="responsive-data-mobile space-y-3">
                @foreach ($bookingExtraItems as $extraItem)
                    <div class="responsive-item-card app-card p-3 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-semibold text-sm">{{ $extraItem->description }}</div>
                            <x-ui.status-badge :status="$extraItem->status" size="xs" />
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ \App\Support\DateTimeDisplay::date($extraItem->service_date) }}
                            @if ($extraItem->vendor?->name)
                                · {{ $extraItem->vendor->name }}
                            @endif
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ ui_phrase('Confirmation Number') }}: {{ $extraItem->latestBookingLog?->confirmation_number ?: '-' }}
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-gray-500">{{ ui_phrase('Qty') }}: {{ (int) $extraItem->qty }}</span>
                            <x-ui.transaction-money :amount="(float) $extraItem->total" :quotation="$booking->quotation" />
                        </div>
                        @if ($extraItem->voucher && (string) $extraItem->voucher->status !== \App\Models\BookingItemVoucher::STATUS_CANCELLED)
                            <a href="{{ route('booking-items.voucher.pdf', $extraItem) }}" target="_blank" rel="noopener" class="btn-secondary">{{ ui_phrase('Preview Voucher PDF') }}</a>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="responsive-data-desktop overflow-x-auto">
                <table class="app-table w-full">
                    <thead class="table-header">
                        <tr>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Service Date') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Description') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Vendor') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Confirmation Number') }}</th>
                            <th class="px-3 py-2 text-center">{{ ui_phrase('Qty') }}</th>
                            <th class="px-3 py-2 text-right">{{ ui_phrase('Total') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Status') }}</th>
                            <th class="px-3 py-2 text-right">{{ ui_phrase('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookingExtraItems as $extraItem)
                            <tr>
                                <td class="px-3 py-2">{{ \App\Support\DateTimeDisplay::date($extraItem->service_date) }}</td>
                                <td class="px-3 py-2">{{ $extraItem->description }}</td>
                                <td class="px-3 py-2">{{ $extraItem->vendor?->name ?: '-' }}</td>
                                <td class="px-3 py-2">{{ $extraItem->latestBookingLog?->confirmation_number ?: '-' }}</td>
                                <td class="px-3 py-2 text-center">{{ (int) $extraItem->qty }}</td>
                                <td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $extraItem->total" :quotation="$booking->quotation" /></td>
                                <td class="px-3 py-2"><x-ui.status-badge :status="$extraItem->status" size="xs" /></td>
                                <td class="px-3 py-2 text-right">
                                    @if ($extraItem->voucher && (string) $extraItem->voucher->status !== \App\Models\BookingItemVoucher::STATUS_CANCELLED)
                                        <a href="{{ route('booking-items.voucher.pdf', $extraItem) }}" target="_blank" rel="noopener" class="btn-secondary">{{ ui_phrase('Preview Voucher PDF') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </x-ui.section-card>
@endif
