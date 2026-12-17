@extends('layouts.master')

@section('page_title', ui_phrase('Booking Reconciliation'))
@section('page_subtitle', ui_phrase('Review actual service usage and finalize the booking before generating the final invoice.'))
@section('page_actions')
    <a href="{{ route('bookings.show', $booking) }}" class="btn-ghost" data-page-back-action>
        <i class="fa-solid fa-arrow-left mr-1"></i>{{ ui_phrase('Back to Booking Detail') }}
    </a>
@endsection

@section('content')
    @php
        $bookingStatusCurrent = \App\Support\Workflow\BookingWorkflow::normalizeStatus((string) ($booking->status ?? 'created'));
        $workflowSteps = collect(\App\Support\Workflow\BookingWorkflow::stepperSteps())->map(fn ($step) => [
            'key' => $step['key'],
            'label' => ui_phrase($step['label']),
        ])->all();
        $isLocked = in_array($bookingStatusCurrent, [
            \App\Support\Workflow\BookingWorkflow::STATUS_RECONCILIATION,
            \App\Support\Workflow\BookingWorkflow::STATUS_SETTLED,
            \App\Support\Workflow\BookingWorkflow::STATUS_CLOSED,
            \App\Support\Workflow\BookingWorkflow::STATUS_CANCELLED,
        ], true);

        $items = $booking->items ?? collect();
        $totalItems = (int) $items->count();
        $usedItems = (int) $items->where('status', \App\Models\BookingItem::STATUS_USED)->count();
        $cancelledItems = (int) $items->where('status', \App\Models\BookingItem::STATUS_CANCELLED)->count();
        $adjustmentTotal = (float) $booking->adjustments->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0));
        $cancellationTotal = (float) $items->sum(fn ($item) => (float) ($item->cancellation_fee ?? 0));
        $usedItemsTotal = (float) $items
            ->where('status', \App\Models\BookingItem::STATUS_USED)
            ->sum(fn ($item) => (float) (($item->unit_price ?? 0) * ($item->qty ?? 0)));
        $addedItemsTotal = (float) $booking->adjustments
            ->where('type', 'add_item')
            ->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0));
        $discountRefundTotal = (float) $booking->adjustments
            ->whereIn('type', ['discount', 'refund'])
            ->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0));
        $finalPreviewTotal = $usedItemsTotal + $cancellationTotal + $addedItemsTotal + $adjustmentTotal - abs($discountRefundTotal);
        $invoiceStatus = (string) ($booking->invoices->sortByDesc('id')->first()?->status ?? '-');
        $displayCurrency = strtoupper(trim((string) ($booking->quotation?->currency_code ?? ''))) ?: 'IDR';
        $displayCurrencySymbol = \App\Support\Currency::symbol($displayCurrency, $booking->quotation?->currency_symbol);
        $bookingExchangeRate = $displayCurrency === 'IDR' ? 1.0 : \App\Support\Currency::snapshotRate($displayCurrency, $booking->quotation?->exchange_rate_to_idr);
        $bookingExchangeRateLabel = rtrim(rtrim(number_format($bookingExchangeRate, 8, '.', ','), '0'), '.');
    @endphp

    <div class="space-y-5 module-page module-page--bookings min-w-0">
        <x-ui.workflow-stepper :steps="$workflowSteps" :current="$bookingStatusCurrent" :title="ui_phrase('Workflow Progress')" />

        @if ($bookingStatusCurrent === 'cancelled')
            <x-ui.lock-alert :title="ui_phrase('Booking Cancelled')" :message="ui_phrase('This booking has been cancelled. Reconciliation update actions are locked.')" type="danger" />
        @elseif ($isLocked)
            <x-ui.lock-alert :title="ui_phrase('Reconciliation Locked')" :message="ui_phrase('Reconciliation has been finalized. Booking items are locked.')" type="warning" />
        @endif

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-5">
            <x-ui.metric-card :title="ui_phrase('Total Booking Items')" :value="$totalItems" icon="fa-solid fa-list" />
            <x-ui.metric-card :title="ui_phrase('Used Items')" :value="$usedItems" icon="fa-solid fa-circle-check" />
            <x-ui.metric-card :title="ui_phrase('Cancelled Items')" :value="$cancelledItems" icon="fa-solid fa-ban" />
            <x-ui.metric-card :title="ui_phrase('Adjustment Total')" icon="fa-solid fa-sliders">
                <x-slot:value><x-ui.transaction-money :amount="$adjustmentTotal" :quotation="$booking->quotation" /></x-slot:value>
            </x-ui.metric-card>
            <x-ui.metric-card :title="ui_phrase('Final Invoice Preview')" icon="fa-solid fa-file-invoice-dollar">
                <x-slot:value><x-ui.transaction-money :amount="$finalPreviewTotal" :quotation="$booking->quotation" /></x-slot:value>
            </x-ui.metric-card>
        </div>

        <x-ui.section-card :title="ui_phrase('Booking Summary')">
            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2 xl:grid-cols-3">
                <div>
                    <p class="text-xs text-gray-500">{{ ui_phrase('Booking Number') }}</p>
                    <p class="font-semibold text-gray-800 dark:text-gray-100">{{ $booking->booking_number }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">{{ ui_phrase('Quotation Number') }}</p>
                    <p class="font-semibold text-gray-800 dark:text-gray-100">{{ $booking->quotation?->quotation_number ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">{{ ui_phrase('Customer / Agent') }}</p>
                    <p class="font-semibold text-gray-800 dark:text-gray-100">{{ $booking->quotation?->inquiry?->customer?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">{{ ui_phrase('Travel Date') }}</p>
                    <p class="font-semibold text-gray-800 dark:text-gray-100"><x-ui.date-display :date="$booking->travel_date" format="Y-m-d" /></p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">{{ ui_phrase('Booking Status') }}</p>
                    <p><x-ui.status-badge :status="$bookingStatusCurrent" size="xs" /></p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">{{ ui_phrase('Invoice Status') }}</p>
                    <p><x-ui.status-badge :status="$invoiceStatus" size="xs" /></p>
                </div>
                <div class="sm:col-span-2 xl:col-span-3">
                    <x-ui.transaction-currency-context :quotation="$booking->quotation" class="w-full" />
                </div>
            </div>
        </x-ui.section-card>

        <x-ui.section-card :title="ui_phrase('Booking Item Reconciliation')" :description="ui_phrase('Review each service and use Manage to update its reconciliation status.')">
            @if ($items->isEmpty())
                <x-ui.empty-state :title="ui_phrase('No booking items found.')" :description="ui_phrase('This booking does not have reconciliation items yet.')" />
            @else
                <div class="space-y-3">
                    <div class="hidden rounded-lg bg-gray-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800/70 dark:text-gray-400 md:grid md:grid-cols-12 md:gap-3">
                        <div class="md:col-span-4">{{ ui_phrase('Service Item') }}</div>
                        <div class="md:col-span-2">{{ ui_phrase('Vendor / Provider') }}</div>
                        <div class="md:col-span-2">{{ ui_phrase('Voucher / Vendor') }}</div>
                        <div class="md:col-span-2">{{ ui_phrase('Reconciliation Status') }}</div>
                        <div class="text-right md:col-span-2">{{ ui_phrase('Action') }}</div>
                    </div>

                    @foreach ($items as $index => $item)
                        @php
                            $itemAdjustmentAmount = (float) $item->adjustments->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0));
                            $vendorName = trim((string) ($item->vendor?->name ?? $item->serviceable?->vendor?->name ?? ''));
                            $itemStatus = (string) ($item->status ?? 'active');
                            $isItemReconciled = in_array($itemStatus, [
                                \App\Models\BookingItem::STATUS_USED,
                                \App\Models\BookingItem::STATUS_NOT_USED,
                                \App\Models\BookingItem::STATUS_CANCELLED,
                            ], true);
                        @endphp
                        <div class="rounded-xl border p-3 sm:p-4 {{ $isItemReconciled ? 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-900/60 dark:bg-emerald-950/10' : 'border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900' }}">
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-center md:gap-3">
                                <div class="min-w-0 md:col-span-4">
                                    <div class="flex items-start gap-2">
                                        @if ($isItemReconciled)
                                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs text-emerald-600 dark:bg-emerald-900/50 dark:text-emerald-300" title="{{ ui_phrase('Reconciled') }}" aria-label="{{ ui_phrase('Reconciled') }}">
                                                <i class="fa-solid fa-check"></i>
                                            </span>
                                        @else
                                            <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $index + 1 }}</span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $item->description }}</p>
                                                @if ($isItemReconciled)
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                                                        <i class="fa-solid fa-circle-check"></i>{{ ui_phrase('Reconciled') }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-xs text-gray-500">{{ ui_phrase('Service Date') }}: <x-ui.date-display :date="$item->service_date" format="Y-m-d" /> <span class="mx-1">·</span> {{ ui_phrase('Qty') }}: {{ (int) ($item->qty ?? 0) }}</p>
                                            <p class="mt-1 text-xs text-gray-500">{{ ui_phrase('Adjustment') }}: <x-ui.transaction-money :amount="$itemAdjustmentAmount" :quotation="$booking->quotation" /></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="pl-8 text-sm text-gray-700 dark:text-gray-300 md:col-span-2 md:pl-0">
                                    <span class="text-xs text-gray-500 md:hidden">{{ ui_phrase('Vendor / Provider') }}: </span>{{ $vendorName !== '' ? $vendorName : '-' }}
                                </div>

                                <div class="flex flex-wrap items-center gap-2 pl-8 md:col-span-2 md:pl-0">
                                    <div>
                                        <p class="mb-1 text-[10px] uppercase tracking-wide text-gray-500 md:hidden">{{ ui_phrase('Voucher') }}</p>
                                        @if ($item->voucher)
                                            <x-ui.status-badge :status="(string) ($item->voucher->status ?? 'draft')" size="xs" />
                                        @else
                                            <span class="text-xs text-gray-500">{{ ui_phrase('No voucher') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="pl-8 md:col-span-2 md:pl-0">
                                    <p class="mb-1 text-[10px] uppercase tracking-wide text-gray-500 md:hidden">{{ ui_phrase('Reconciliation Status') }}</p>
                                    <x-ui.status-badge :status="$itemStatus" size="xs" />
                                    @if ((float) ($item->cancellation_fee ?? 0) > 0)
                                        <p class="mt-1 text-xs text-gray-500">{{ ui_phrase('Cancellation Fee') }}: <x-ui.transaction-money :amount="(float) $item->cancellation_fee" :quotation="$booking->quotation" /></p>
                                    @endif
                                </div>

                                <div class="flex justify-end border-t border-gray-100 pt-3 dark:border-gray-800 md:col-span-2 md:border-0 md:pt-0">
                                    @if (! $isLocked)
                                        <button type="button" class="btn-outline-sm w-full justify-center md:w-auto" x-on:click="$dispatch('open-modal', 'booking-reconciliation-item-{{ $item->id }}')">
                                            <i class="fa-solid fa-sliders mr-1"></i>{{ ui_phrase('Manage') }}
                                        </button>
                                    @else
                                        <span class="text-xs text-gray-500">{{ ui_phrase('Locked') }}</span>
                                    @endif
                                </div>
                            </div>

                            @if (! $isLocked)
                                <x-modal name="booking-reconciliation-item-{{ $item->id }}" focusable maxWidth="2xl">
                                    <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                                        <div class="flex items-start justify-between gap-3 border-b border-gray-200 pb-3 dark:border-gray-700">
                                            <div class="min-w-0">
                                                <p class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">{{ ui_phrase('Manage Service Item') }}</p>
                                                <h3 class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $item->description }}</h3>
                                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('Manage Reconciliation') }}</p>
                                            </div>
                                            <button type="button" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" x-on:click="$dispatch('close-modal', 'booking-reconciliation-item-{{ $item->id }}')" aria-label="{{ ui_phrase('Close') }}">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>

                                        <div class="mt-4">
                                            <x-ui.transaction-currency-context :quotation="$booking->quotation" class="w-full" />
                                        </div>

                                        <div class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-3">
                                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                                                <p class="text-gray-500">{{ ui_phrase('Current Status') }}</p>
                                                <div class="mt-1"><x-ui.status-badge :status="$itemStatus" size="xs" /></div>
                                            </div>
                                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                                                <p class="text-gray-500">{{ ui_phrase('Service Date') }}</p>
                                                <p class="mt-1 font-medium text-gray-800 dark:text-gray-100"><x-ui.date-display :date="$item->service_date" format="Y-m-d" /></p>
                                            </div>
                                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                                                <p class="text-gray-500">{{ ui_phrase('Cancellation Fee') }} ({{ $displayCurrency }})</p>
                                                <p class="mt-1 font-medium text-gray-800 dark:text-gray-100"><x-ui.transaction-money :amount="(float) ($item->cancellation_fee ?? 0)" :quotation="$booking->quotation" :dual="true" /></p>
                                            </div>
                                        </div>

                                        <div class="mt-5 space-y-3">
                                            <div>
                                                <p class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Service Usage') }}</p>
                                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                    <form method="POST" action="{{ route('bookings.reconciliation.items.update', [$booking, $item]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="action" value="mark_used">
                                                        <button type="submit" class="btn-primary w-full justify-center">{{ ui_phrase('Mark Used') }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('bookings.reconciliation.items.update', [$booking, $item]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="action" value="mark_not_used">
                                                        <button type="submit" class="btn-secondary w-full justify-center">{{ ui_phrase('Mark Not Used') }}</button>
                                                    </form>
                                                </div>
                                            </div>

                                            <div class="border-t border-gray-200 pt-3 dark:border-gray-700">
                                                <p class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Cancel Service') }}</p>
                                                <form method="POST" action="{{ route('bookings.reconciliation.items.update', [$booking, $item]) }}" class="space-y-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="action" value="cancel_free">
                                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300">{{ ui_phrase('Reason (Optional)') }}</label>
                                                    <textarea name="reason" rows="2" class="app-input w-full" placeholder="{{ ui_phrase('Add cancellation reason') }}"></textarea>
                                                    <button type="submit" class="btn-ghost w-full justify-center">{{ ui_phrase('Cancel Free') }}</button>
                                                </form>

                                                <form method="POST" action="{{ route('bookings.reconciliation.items.update', [$booking, $item]) }}" class="mt-3 space-y-3 rounded-xl border border-amber-200 bg-amber-50/70 p-4 dark:border-amber-900 dark:bg-amber-950/20">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="action" value="cancel_with_charge">
                                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">{{ ui_phrase('Cancellation Fee') }} ({{ $displayCurrency }})</label>
                                                    <x-money-input
                                                        name="cancellation_fee"
                                                        :value="old('cancellation_fee')"
                                                        :currency="$displayCurrency"
                                                        :badge="$displayCurrencySymbol"
                                                        min="0"
                                                        placeholder="{{ ui_phrase('Enter fee; leave blank to use policy') }}"
                                                        wrapper-class="w-full"
                                                    />
                                                    @if ($displayCurrency !== 'IDR')
                                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Exchange Rate') }}: 1 {{ $displayCurrency }} = IDR {{ $bookingExchangeRateLabel }}</p>
                                                    @endif
                                                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">{{ ui_phrase('Reason (Optional)') }}</label>
                                                    <textarea name="reason" rows="2" class="app-input w-full" placeholder="{{ ui_phrase('Add cancellation reason') }}">{{ old('reason') }}</textarea>
                                                    <button type="submit" class="btn-secondary w-full justify-center">{{ ui_phrase('Cancel With Charge') }}</button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="mt-5 flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700">
                                            <button type="button" class="btn-ghost w-full justify-center sm:w-auto" x-on:click="$dispatch('close-modal', 'booking-reconciliation-item-{{ $item->id }}')">{{ ui_phrase('Close') }}</button>
                                        </div>
                                    </div>
                                </x-modal>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.section-card>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <x-ui.section-card :title="ui_phrase('Adjustment Summary')">
                @php
                    $groupedAdjustment = $booking->adjustments->groupBy(fn ($adj) => (string) ($adj->type ?? ''));
                @endphp
                @if ($booking->adjustments->isNotEmpty())
                    <div class="space-y-2 text-sm">
                        @foreach ($groupedAdjustment as $type => $rows)
                            <div class="flex items-center justify-between gap-2">
                                <span>{{ ui_phrase($type !== '' ? $type : 'adjustment') }}</span>
                                <x-ui.transaction-money :amount="(float) $rows->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0))" :quotation="$booking->quotation" />
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-ui.empty-state :title="ui_phrase('No adjustments available.')" :description="ui_phrase('Adjustment entries will appear after item changes and reconciliation actions.')" />
                @endif
            </x-ui.section-card>

            <x-ui.section-card :title="ui_phrase('Final Invoice Preview')">
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ ui_phrase('Used Items Total') }}</span>
                        <x-ui.transaction-money :amount="$usedItemsTotal" :quotation="$booking->quotation" />
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ ui_phrase('Cancellation Charges') }}</span>
                        <x-ui.transaction-money :amount="$cancellationTotal" :quotation="$booking->quotation" />
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ ui_phrase('Added Items') }}</span>
                        <x-ui.transaction-money :amount="$addedItemsTotal" :quotation="$booking->quotation" />
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ ui_phrase('Discount / Refund') }}</span>
                        <x-ui.transaction-money :amount="abs($discountRefundTotal)" :quotation="$booking->quotation" />
                    </div>
                    <div class="my-2 border-t border-gray-200 dark:border-gray-700"></div>
                    <div class="flex items-center justify-between gap-2 font-semibold">
                        <span>{{ ui_phrase('Grand Total') }}</span>
                        <x-ui.transaction-money :amount="$finalPreviewTotal" :quotation="$booking->quotation" />
                    </div>
                </div>
            </x-ui.section-card>
        </div>

        <x-ui.action-panel :title="ui_phrase('Finalize Actions')" :description="ui_phrase('Finalize reconciliation before generating final invoice.')">
            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                @if (! $isLocked && (string) ($booking->status ?? '') === 'service_completed')
                    <form method="POST" action="{{ route('bookings.reconciliation.finalize', $booking) }}">
                        @csrf
                        <button type="submit" class="btn-primary w-full justify-center sm:w-auto">{{ ui_phrase('Finalize Reconciliation') }}</button>
                    </form>
                @endif
                @if ((string) ($booking->status ?? '') === 'reconciliation')
                    <form method="POST" action="{{ route('bookings.invoices.final', $booking) }}">
                        @csrf
                        <button type="submit" class="btn-secondary w-full justify-center sm:w-auto">{{ ui_phrase('Generate Final Invoice') }}</button>
                    </form>
                @endif
            </div>
        </x-ui.action-panel>
    </div>
@endsection
