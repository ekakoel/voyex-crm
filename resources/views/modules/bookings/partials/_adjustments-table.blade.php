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
