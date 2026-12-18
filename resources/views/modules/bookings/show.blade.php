@extends('layouts.master')

@section('page_title', ui_phrase('Booking Detail'))
@section('page_subtitle', ui_phrase('Review complete booking and quotation information.'))

@section('page_actions')
    @can('update', $booking)
        @if (! $booking->isFinal())
            <a href="{{ route('bookings.edit', $booking) }}" class="btn-primary">
                <i class="fa-solid fa-pen" aria-hidden="true"></i><span>{{ ui_phrase('Edit') }}</span>
            </a>
        @endif
    @endcan
    @can('booking_settlements.view')
        <a href="{{ route('bookings.settlement.show', $booking) }}" class="btn-secondary">
            <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i><span>{{ ui_phrase('Settlement Review') }}</span>
        </a>
    @endcan
    <a href="{{ route('bookings.index') }}" class="btn-ghost" data-page-back-action><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>{{ ui_phrase('Back') }}</span></a>
@endsection

@section('content')
    <div
        class="space-y-6 module-page module-page--bookings"
    >


        @php
            $bookingStepperSteps = collect($lifecycle['steps'] ?? [])->map(fn ($step) => [
                'key' => $step['key'],
                'label' => ui_phrase($step['label']),
            ])->all();
            $bookingStatusCurrent = (string) ($lifecycle['status'] ?? 'created');
            $bookingIsOperationallyLocked = $bookingStatusCurrent === 'reconciliation';
        @endphp
        <div class="module-grid-8-4 min-w-0">
            <div class="module-grid-main">
                <nav class="app-card flex flex-wrap items-center gap-2 p-4" aria-label="{{ ui_phrase('Booking detail sections') }}">
                    <a href="#booking-overview" class="btn-outline-sm">{{ ui_phrase('Overview') }}</a>
                    <a href="#booking-finance" class="btn-outline-sm">{{ ui_phrase('Finance') }}</a>
                    <a href="#booking-finance" class="btn-outline-sm">{{ ui_phrase('Finance & Adjustments') }}</a>
                    <a href="#booking-services" class="btn-outline-sm">{{ ui_phrase('Services & Operations') }}</a>
                    <a href="#booking-activity" class="btn-outline-sm">{{ ui_phrase('Activity') }}</a>
                </nav>
        
                <x-ui.workflow-stepper
                    :steps="$bookingStepperSteps"
                    :current="$bookingStatusCurrent"
                    :title="ui_phrase('Workflow Progress')"
                />
                @if ($booking->isLockedForChanges())
                    <x-ui.lock-alert :title="ui_phrase('Locked Booking')" :message="ui_phrase('Booking is final and cannot be edited.')" type="warning" />
                @elseif ($bookingIsOperationallyLocked)
                    <x-ui.lock-alert :title="ui_phrase('Locked Booking')" :message="ui_phrase('This booking is locked for operational edits in current stage.')" type="warning" />
                @endif
        

        
                <div class="space-y-6">
                        @can('bookings.operation.view')
                            @php
                                $invoiceCount = $booking->invoices->count();
                                $confirmedPaymentCount = $booking->invoices->sum(fn ($invoice) => $invoice->payments->where('status', 'confirmed')->count());
                                $paymentSatisfied = (bool) ($lifecycle['payment_satisfied'] ?? false);
                            @endphp
                            <div class="app-card p-4 space-y-3">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Operation Summary') }}</h3>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Booking Status') }}</p>
                                        <p class="mt-1"><x-ui.status-badge :status="(string) ($lifecycle['status'] ?? 'created')" size="xs" /></p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Payment Eligibility') }}</p>
                                        @if ($paymentSatisfied)
                                            <p class="text-sm text-emerald-700 dark:text-emerald-300">{{ ui_phrase('Payment requirement satisfied for operation.') }}</p>
                                        @else
                                            <p class="text-sm text-rose-700 dark:text-rose-300">{{ ui_phrase('Payment requirement is not satisfied yet.') }}</p>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Invoices') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100">{{ $invoiceCount }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Confirmed Payments') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100">{{ (int) $confirmedPaymentCount }}</p>
                                    </div>
                                </div>
                            </div>
                            <div id="booking-overview" class="app-card p-4 space-y-3">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Detail Quotation') }}</h3>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Quotation Number') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100">{{ $booking->quotation?->quotation_number ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Order Number') }}</p>
                                        @php
                                            $orderNumber = trim((string) ($booking->quotation?->order_number ?? ''));
                                            $itineraryName = trim((string) ($booking->quotation?->itinerary?->title ?? ''));
                                        @endphp
                                        <p class="text-sm text-gray-800 dark:text-gray-100">
                                            {{ $orderNumber !== '' ? $orderNumber : '-' }}@if($itineraryName !== '') | {{ $itineraryName }}@endif
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Travel Date') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100"><x-ui.date-display :date="$booking->travel_date" format="Y-m-d" /></p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Pax (Adult/Child)') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100">{{ (int) ($booking->pax_adult ?? $booking->quotation?->pax_adult ?? 0) }} / {{ (int) ($booking->pax_child ?? $booking->quotation?->pax_child ?? 0) }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Destination') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100">{{ data_get($booking->itinerary_snapshot, 'destination_name') ?? $booking->quotation?->itinerary?->destination?->name ?? $booking->quotation?->itinerary?->destination ?? '-' }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs uppercase text-gray-500">{{ ui_phrase('Itinerary') }}</p>
                                        <p class="text-sm text-gray-800 dark:text-gray-100">{{ data_get($booking->itinerary_snapshot, 'title') ?? $booking->quotation?->itinerary?->title ?? '-' }}</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <x-ui.transaction-currency-context :quotation="$booking->quotation" class="w-full" />
                                    </div>
                                </div>
                            </div>
                        @endcan
        
                        <section id="booking-finance" class="app-card overflow-hidden">
                            <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Invoice & Payment Summary') }}</h3>
                            </header>
                            <div class="overflow-x-auto">
                                <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="table-header">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Invoice') }}</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Type') }}</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Status') }}</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Total') }}</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Paid') }}</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Balance') }}</th>
                                            @can('module.invoices.access')
                                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Actions') }}</th>
                                            @endcan
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @forelse ($booking->invoices as $bookingInvoice)
                                            <tr>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $bookingInvoice->invoice_number }}</td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100"><x-ui.status-badge :status="(string) ($bookingInvoice->invoice_type ?? 'proforma')" size="xs" /></td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100"><x-ui.status-badge :status="(string) ($bookingInvoice->status ?? 'draft')" size="xs" /></td>
                                                <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="(float) ($bookingInvoice->total_amount ?? 0)" :quotation="$booking->quotation" /></td>
                                                <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="(float) ($bookingInvoice->paid_amount ?? 0)" :quotation="$booking->quotation" /></td>
                                                <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="(float) ($bookingInvoice->balance_amount ?? 0)" :quotation="$booking->quotation" /></td>
                                                @can('module.invoices.access')
                                                    <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200">
                                                        <a href="{{ route('invoices.show', $bookingInvoice) }}" class="btn-outline-sm">{{ ui_phrase('View Invoice') }}</a>
                                                    </td>
                                                @endcan
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ auth()->user()?->can('module.invoices.access') ? 7 : 6 }}" class="px-4 py-6 text-sm text-gray-500">
                                                    {{ ui_phrase('No :entity available.', ['entity' => ui_phrase('Invoices')]) }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @php
                                $bookingPaymentRows = $booking->invoices
                                    ->flatMap(fn ($invoice) => $invoice->payments)
                                    ->unique('id')
                                    ->sortByDesc(fn ($payment) => $payment->payment_date?->timestamp ?? 0)
                                    ->values();
                            @endphp
                            <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700">
                                <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Payment History') }}</h4>
                                <div class="overflow-x-auto">
                                    <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                                        <thead class="table-header">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Payment Number') }}</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Payment Date') }}</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Type') }}</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Method') }}</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Reference Number') }}</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Notes') }}</th>
                                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white dark:text-gray-300">{{ ui_phrase('Status') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                            @forelse ($bookingPaymentRows as $payment)
                                                @php
                                                    $paymentAmountIdr = \\App\\Support\\Currency::resolvePaymentAmountIdr(
                                                        $payment->amount_idr,
                                                        (float) ($payment->amount ?? 0),
                                                        strtoupper((string) ($payment->currency_code ?? 'IDR')),
                                                        $payment->exchange_rate_to_idr,
                                                        strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')),
                                                        $booking->quotation?->exchange_rate_to_idr
                                                    );
                                                @endphp
                                                <tr>
                                                    <td class="px-4 py-3 text-sm font-medium">{{ $payment->payment_number }}</td>
                                                    <td class="px-4 py-3 text-sm"><x-ui.date-display :date="$payment->payment_date" format="Y-m-d" /></td>
                                                    <td class="px-4 py-3 text-sm">{{ ui_phrase((string) ($payment->payment_type ?? 'full_payment')) }}</td>
                                                    <td class="px-4 py-3 text-sm">{{ $payment->method ?: '-' }}</td>
                                                    <td class="px-4 py-3 text-sm">{{ $payment->reference_number ?: '-' }}</td>
                                                    <td class="px-4 py-3 text-sm min-w-48"><p class="whitespace-pre-line">{{ $payment->notes ?: '-' }}</p>@if (filled($payment->rejection_reason))<p class="mt-1 text-xs text-rose-600">{{ ui_phrase('Rejection Reason') }}: {{ $payment->rejection_reason }}</p>@endif</td>
                                                    <td class="px-4 py-3 text-right text-sm"><x-ui.transaction-money :amount="$paymentAmountIdr" :quotation="$booking->quotation" /></td>
                                                    <td class="px-4 py-3 text-sm"><x-ui.status-badge :status="(string) ($payment->status ?? 'pending')" size="xs" /></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="8" class="px-4 py-5 text-center text-sm text-gray-500">{{ ui_phrase('No payments recorded yet.') }}</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @can('booking_adjustments.view')
                            <div id="booking-adjustments" class="app-card p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Adjustment Summary') }}</h3>
                                </div>
                                @php
                                    $adjustmentSummary = [
                                        'total' => $booking->adjustments->count(),
                                        'charges' => $booking->adjustments->whereIn('impact_type', ['charge'])->count(),
                                        'credits' => $booking->adjustments->whereIn('impact_type', ['credit', 'refund'])->count(),
                                    ];
                                @endphp
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Total') }}</p><p>{{ (int) $adjustmentSummary['total'] }}</p></div>
                                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Charges') }}</p><p>{{ (int) $adjustmentSummary['charges'] }}</p></div>
                                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Credits') }}</p><p>{{ (int) $adjustmentSummary['credits'] }}</p></div>
                                </div>
                                @php
                                    $recentAdjustments = $booking->adjustments->sortByDesc('created_at');
                                @endphp
                                @if ($recentAdjustments->isNotEmpty())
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
                                                @foreach ($recentAdjustments as $adjustment)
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
                                                            <button type="button" class="btn-outline-sm" title="{{ ui_phrase('View Adjustment Details') }}" aria-label="{{ ui_phrase('View Adjustment Details') }}" x-on:click="$dispatch('open-modal', 'booking-adjustment-summary-{{ $adjustment->id }}')">
                                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                                                <span class="sr-only">{{ ui_phrase('View Adjustment Details') }}</span>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    @foreach ($recentAdjustments as $adjustment)
                                        @php
                                            $adjustmentDescription = trim((string) ($adjustment->description ?? ''));
                                            $adjustmentReason = trim((string) ($adjustment->reason ?? ''));
                                        @endphp
                                        <x-modal name="booking-adjustment-summary-{{ $adjustment->id }}" maxWidth="2xl">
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
                                                    <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Generated Invoice') }}</p>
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
                                                <div class="flex justify-end gap-2 border-t pt-3">
                                                    <button type="button" class="btn-ghost" x-on:click="$dispatch('close-modal', 'booking-adjustment-summary-{{ $adjustment->id }}')">{{ ui_phrase('Close') }}</button>
                                                </div>
                                            </div>
                                        </x-modal>
                                    @endforeach
                                @endif
                            </div>
                        @endcan
                        </section>
                        <section id="booking-services" class="app-card overflow-hidden">
                            <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Booking Services & Operations') }}</h3>
                            </header>
                            <div class="p-4">

                            @php
                                $bookedItemsByQuotationItemId = $booking->items->filter(fn ($item) => !empty($item->quotation_item_id))->keyBy('quotation_item_id');
                                $quotationItems = ($booking->quotation?->items ?? collect())
                                    ->filter(fn ($item) => (string) ($item->itinerary_item_type ?? '') !== 'manual')
                                    ->values();
                                $bookingExtraItems = $booking->items
                                    ->filter(fn ($item) => data_get($item->serviceable_meta, 'origin') === 'booking_extra')
                                    ->values();
                                $serviceTimeline = $quotationItems->map(function ($quotationItem) use ($booking) {
                                    $dayNumber = (int) ($quotationItem->day_number ?? 0);
                                    $serviceDate = \App\Support\BookingServiceDateResolver::resolve(
                                        $booking->travel_date,
                                        $dayNumber,
                                        $quotationItem->service_date ?? null
                                    )?->format('Y-m-d') ?? '9999-12-31';

                                    return ['kind' => 'quotation', 'day' => $dayNumber, 'date' => $serviceDate, 'id' => (int) $quotationItem->id, 'record' => $quotationItem];
                                })->concat($bookingExtraItems->map(fn ($extraItem) => [
                                    'kind' => 'extra',
                                    'day' => (int) ($extraItem->day_number ?? 0),
                                    'date' => optional($extraItem->service_date)->format('Y-m-d') ?? '9999-12-31',
                                    'id' => (int) $extraItem->id,
                                    'record' => $extraItem,
                                ]))->sortBy(fn ($entry) => sprintf('%08d-%s-%012d', $entry['day'], $entry['date'], $entry['id']))->values();
                                $bookingServicesTotal = (float) $serviceTimeline->sum(function ($entry) use ($bookedItemsByQuotationItemId) {
                                    $record = $entry['record'];
                                    if ($entry['kind'] === 'extra') {
                                        return (float) ($record->total ?? 0);
                                    }

                                    $bookedItem = $bookedItemsByQuotationItemId->get($record->id);

                                    return (float) ($bookedItem ? ($bookedItem->total ?? 0) : ($record->total ?? 0));
                                });
                            
                            @endphp
                            <div class="overflow-x-auto">
                                <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="table-header">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Service Date') }}</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Status') }}</th>
                                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Confirmation Number') }}</th>
                                                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Unit Price') }}</th>
                                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Total') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @php $currentServiceDay = null; @endphp
                                        @forelse ($serviceTimeline as $index => $serviceEntry)
                                            @php $entryDayNumber = (int) ($serviceEntry['day'] ?? 0); @endphp
                                            @if ($entryDayNumber > 0 && $entryDayNumber !== $currentServiceDay)
                                                <tr class="bg-gray-50 dark:bg-gray-800/70">
                                                    <td colspan="8" class="px-4 py-2 text-sm font-semibold text-gray-800 dark:text-gray-100">
                                                        {{ ui_phrase('Day :day', ['day' => $entryDayNumber]) }}
                                                    </td>
                                                </tr>
                                                @php $currentServiceDay = $entryDayNumber; @endphp
                                            @endif
                                            @if ($serviceEntry['kind'] === 'extra')
                                                @php
                                                    $extraItem = $serviceEntry['record'];
                                                    $extraLog = $extraItem->latestBookingLog;
                                                    $extraVoucher = $extraItem->voucher;
                                                    $extraIsCancelled = (string) ($extraItem->status ?? '') === \App\Models\BookingItem::STATUS_CANCELLED;
                                                    $extraIsBooked = $extraLog !== null;
                                                    $extraConfirmation = trim((string) ($extraLog?->confirmation_number ?? ''));
                                                    if ($extraConfirmation === '') {
                                                        $extraConfirmation = trim((string) ($extraVoucher?->confirmation_code ?? ''));
                                                    }
                                                @endphp
                                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $index + 1 }}</td>
                                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100"><x-ui.date-display :date="$extraItem->service_date" format="Y-m-d" /></td>
                                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-medium">{{ $extraItem->description }}</span>
                                                            <span class="inline-flex rounded-full bg-primary-100 px-2 py-0.5 text-[10px] font-semibold text-primary-700 dark:bg-primary-900/30 dark:text-primary-300">({{ ui_phrase('Extra Booking') }})</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">
                                                        @if ($extraIsCancelled)
                                                            <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">{{ ui_phrase('Cancelled') }}</span>
                                                        @elseif ($extraIsBooked)
                                                            <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ ui_phrase('Booked') }}</span>
                                                        @else
                                                            <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">{{ ui_phrase('Unbooked') }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $extraConfirmation !== '' ? $extraConfirmation : '-' }}</td>
                                                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ (int) $extraItem->qty }}</td>
                                                    <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="(float) ($extraItem->unit_price ?? 0)" :quotation="$booking->quotation" /></td>
                                                    <td class="px-4 py-3 text-right text-sm font-semibold text-gray-800 dark:text-gray-100"><x-ui.transaction-money :amount="(float) ($extraItem->total ?? 0)" :quotation="$booking->quotation" /></td>
                                                </tr>
                                            @else
                                            @php
                                                $quotationItem = $serviceEntry['record'];
                                            @endphp
                                            @php
                                                $item = $bookedItemsByQuotationItemId->get($quotationItem->id);
                                                $latestBookingLog = $item?->latestBookingLog;
                                                $isCancelled = (string) ($item?->status ?? '') === \App\Models\BookingItem::STATUS_CANCELLED;
                                                $isBooked = $latestBookingLog !== null;
                                                $qty = $isBooked ? (int) ($item->qty ?? 0) : (int) ($quotationItem->qty ?? 0);
                                                $dayNumber = (int) ($quotationItem->day_number ?? 0);
                                                $serviceDate = \App\Support\BookingServiceDateResolver::resolve(
                                                    $booking->travel_date,
                                                    $dayNumber,
                                                    $quotationItem->service_date ?? $latestBookingLog?->service_date
                                                )?->format('Y-m-d') ?? '-';
                                                $serviceable = $quotationItem->serviceable;
                                                $rawItemType = class_basename((string) ($quotationItem->serviceable_type ?? ''));
                                                $itemType = trim((string) (preg_replace('/(?<!^)([A-Z])/', ' $1', $rawItemType) ?: ''));
                                                $vendorName = '';
                                                if ($serviceable && method_exists($serviceable, 'vendor')) {
                                                    $vendorName = trim((string) ($serviceable?->vendor?->name ?? ''));
                                                }
                                                $itemName = trim((string) ($serviceable?->name ?? '')) ?: trim((string) ($quotationItem->description ?? '-'));
                                                $displayDescription = '-';
                                                if ($rawItemType === 'TransportUnit') {
                                                    $itemType = ui_phrase('Transport Unit');
                                                    $brand = trim((string) ($serviceable?->brand ?? ''));
                                                    $transportName = trim((string) ($serviceable?->name ?? ''));
                                                    $transportLabel = trim($brand . ' ' . $transportName);
                                                    $parts = array_values(array_filter([$vendorName, $transportLabel], fn ($value) => $value !== ''));
                                                    $displayDescription = $itemType . ': ' . ($parts !== [] ? implode(' - ', $parts) : '-');
                                                } elseif ($rawItemType === 'HotelRoom') {
                                                    $itemType = ui_phrase('Hotel');
                                                    $hotelName = trim((string) ($serviceable?->hotel?->name ?? ''));
                                                    $roomName = trim((string) ($serviceable?->rooms ?? ''));
                                                    if ($hotelName === '') {
                                                        $descriptionText = trim((string) ($quotationItem->description ?? ''));
                                                        if (preg_match('/Hotel:\s*(.+)$/i', $descriptionText, $matches) === 1) {
                                                            $hotelName = trim((string) ($matches[1] ?? ''));
                                                        }
                                                    }
                                                    if ($roomName !== '') {
                                                        $roomName = preg_replace('/^\s*Day\s+\d+\s*[-:]\s*/i', '', $roomName) ?? $roomName;
                                                        $roomName = preg_replace('/^\s*Hotel\s*:\s*/i', '', $roomName) ?? $roomName;
                                                        if ($hotelName !== '') {
                                                            $roomName = preg_replace('/^\s*' . preg_quote($hotelName, '/') . '\s*[-:|]\s*/i', '', $roomName) ?? $roomName;
                                                        }
                                                        $roomName = trim((string) $roomName);
                                                    }
                                                    $parts = array_values(array_filter([$hotelName, $roomName], fn ($value) => $value !== ''));
                                                    $displayDescription = $itemType . ': ' . ($parts !== [] ? implode(' - ', $parts) : $itemName);
                                                } elseif ($rawItemType === 'Activity') {
                                                    $itemType = ui_phrase('Activity');
                                                    $parts = array_values(array_filter([$vendorName, $itemName], fn ($value) => $value !== ''));
                                                    $displayDescription = $itemType . ': ' . ($parts !== [] ? implode(' - ', $parts) : '-');
                                                } elseif ($rawItemType === 'TouristAttraction') {
                                                    $itemType = ui_phrase('Tourist Attraction');
                                                    $displayDescription = $itemType . ': ' . ($itemName !== '' ? $itemName : '-');
                                                } elseif ($rawItemType === 'FoodBeverage') {
                                                    $itemType = ui_phrase('Food and Beverage');
                                                    $parts = array_values(array_filter([$vendorName, $itemName], fn ($value) => $value !== ''));
                                                    $displayDescription = $itemType . ': ' . ($parts !== [] ? implode(' - ', $parts) : '-');
                                                } elseif ($rawItemType === 'IslandTransfer') {
                                                    $itemType = ui_phrase('Island Transfer');
                                                    $parts = array_values(array_filter([$vendorName, $itemName], fn ($value) => $value !== ''));
                                                    $displayDescription = $itemType . ': ' . ($parts !== [] ? implode(' - ', $parts) : '-');
                                                } else {
                                                    $parts = array_values(array_filter([$vendorName, $itemName], fn ($value) => $value !== ''));
                                                    $displayDescription = ($itemType !== '' ? ($itemType . ': ') : '') . ($parts !== [] ? implode(' - ', $parts) : '-');
                                                }
                                                $providerDisplayName = $rawItemType === 'HotelRoom'
                                                    ? trim((string) ($serviceable?->hotel?->name ?? ''))
                                                    : trim((string) ($vendorName ?? ''));
                                                $baseDisplayName = trim((string) ($serviceable?->name ?? $quotationItem->description ?? '-'));
                                                if ($baseDisplayName === '') {
                                                    $baseDisplayName = '-';
                                                }
                                                if ($rawItemType === 'HotelRoom') {
                                                    $hotelName = trim((string) ($serviceable?->hotel?->name ?? ''));
                                                    $roomName = trim((string) ($serviceable?->rooms ?? ''));
                                                    if ($roomName === '') {
                                                        $roomName = trim((string) ($serviceable?->name ?? $quotationItem->description ?? ''));
                                                    }
                                                    if ($roomName !== '') {
                                                        $roomName = preg_replace('/^\s*Day\s+\d+\s*[-:]\s*/i', '', $roomName) ?? $roomName;
                                                        $roomName = preg_replace('/^\s*Hotel\s*:\s*/i', '', $roomName) ?? $roomName;
                                                        if ($hotelName !== '') {
                                                            $roomName = preg_replace('/^\s*' . preg_quote($hotelName, '/') . '\s*[-:|]\s*/i', '', $roomName) ?? $roomName;
                                                        }
                                                        $roomName = trim((string) $roomName);
                                                    }
                                                    $hotelParts = array_values(array_filter([$hotelName, $roomName], fn ($value) => trim((string) $value) !== ''));
                                                    $baseDisplayName = $hotelParts !== [] ? implode(' - ', $hotelParts) : $baseDisplayName;
                                                    $itemType = ui_phrase('Hotel');
                                                } elseif ($providerDisplayName !== '' && ! str_contains(mb_strtolower($baseDisplayName), mb_strtolower($providerDisplayName))) {
                                                    $baseDisplayName = trim($baseDisplayName . ' | ' . $providerDisplayName);
                                                }
                                                $displayDescription = ($itemType !== '' ? ($itemType . ': ') : '') . $baseDisplayName;
                                                $voucherConfirmation = trim((string) ($latestBookingLog?->confirmation_number ?? ''));
                                                if ($voucherConfirmation === '') {
                                                    $voucherConfirmation = trim((string) ($item?->voucher?->confirmation_code ?? '-'));
                                                }
                                            @endphp
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $index + 1 }}</td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100"><x-ui.date-display :date="$serviceDate" format="Y-m-d" /></td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $displayDescription }}</td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">
                                                    @if ($isCancelled)
                                                        <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">{{ ui_phrase('Cancelled') }}</span>
                                                    @elseif ($isBooked)
                                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">{{ ui_phrase('Booked') }}</span>
                                                    @else
                                                        <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">{{ ui_phrase('Unbooked') }}</span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $voucherConfirmation !== '' ? $voucherConfirmation : '-' }}</td>
                                                <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $qty }}</td>
                                                <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="(float) ($isBooked ? ($item->unit_price ?? 0) : ($quotationItem->unit_price ?? 0))" :quotation="$booking->quotation" /></td>
                                                <td class="px-4 py-3 text-right text-sm font-semibold text-gray-800 dark:text-gray-100"><x-ui.transaction-money :amount="(float) ($isBooked ? ($item->total ?? 0) : ($quotationItem->total ?? 0))" :quotation="$booking->quotation" /></td>
                                            </tr>
        
                                            @endif
                                        @empty
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                                <td colspan="8" class="px-4 py-6 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('No :entity available.', ['entity' => ui_phrase('Items')]) }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <footer class="flex items-center justify-end gap-4 border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Booking Services & Operations Total') }}</span>
                                    <span class="text-base font-bold"><x-ui.transaction-money :amount="$bookingServicesTotal" :quotation="$booking->quotation" /></span>
                                </footer>
                            </section>
                        @php
                            $bookingExtraChargeRows = $booking->adjustments
                                ->filter(fn ($adjustment) => (string) ($adjustment->type ?: $adjustment->adjustment_type) === 'extra_charge'
                                    && data_get($adjustment->metadata, 'source') === 'booking_extras')
                                ->map(fn ($adjustment) => (object) [
                                    'description' => trim((string) ($adjustment->title ?: $adjustment->description ?: '-')),
                                    'qty' => max(1, (int) data_get($adjustment->metadata, 'quantity', 1)),
                                    'unit_price' => (float) data_get($adjustment->metadata, 'unit_price_idr', ((float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0)) / max(1, (int) data_get($adjustment->metadata, 'quantity', 1))),
                                    'total' => (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0),
                                    'metadata' => (array) ($adjustment->metadata ?? []),
                                    'status' => (string) ($adjustment->status ?? 'pending'),
                                    'billable' => in_array((string) ($adjustment->status ?? ''), ['approved', 'applied'], true),
                                ]);
                            $legacyChargeRows = $booking->additionalCharges->map(fn ($charge) => (object) [
                                'description' => $charge->description,
                                'qty' => (int) $charge->qty,
                                'unit_price' => (float) $charge->unit_price,
                                'total' => (float) $charge->total,
                                'metadata' => (array) ($charge->metadata ?? []),
                                'status' => 'active',
                                'billable' => true,
                            ]);
                            $additionalChargeRows = $legacyChargeRows->concat($bookingExtraChargeRows)->values();
                        @endphp
                        @if ($additionalChargeRows->isNotEmpty())
                            @php
                                $additionalChargesByDay = $additionalChargeRows
                                    ->groupBy(fn ($charge) => (int) data_get($charge->metadata, 'day_number', 0))
                                    ->sortKeys();
                                $additionalChargeIndex = 0;
                            @endphp
                            <section id="booking-additional-charges" class="app-card overflow-hidden">
                                <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Additional Services & Charges') }}</h3>
                                </header>
                                <div class="p-4">
                                    <div class="overflow-x-auto">
                                        <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                                            <thead class="table-header">
                                                <tr>
                                                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                                                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                                                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Amount') }}</th>
                                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Total') }}</th>
                                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Status') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                                @foreach ($additionalChargesByDay as $dayNumber => $dayCharges)
                                                    @if ($dayNumber > 0)
                                                        @php
                                                            $dayServiceDate = $dayCharges
                                                                ->map(fn ($charge) => trim((string) data_get($charge->metadata, 'service_date', '')))
                                                                ->first(fn ($date) => $date !== '');
                                                        @endphp
                                                        <tr class="bg-gray-50 dark:bg-gray-800/70">
                                                            <td colspan="6" class="px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                                                                {{ ui_phrase('Day :day', ['day' => $dayNumber]) }}
                                                                @if ($dayServiceDate !== '')
                                                                    <span class="ml-2 text-xs font-normal text-gray-500 dark:text-gray-400">{{ $dayServiceDate }}</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endif
                                                    @foreach ($dayCharges as $charge)
                                                        @php $additionalChargeIndex++; @endphp
                                                        <tr>
                                                            <td class="px-4 py-3 text-center text-sm text-gray-500 dark:text-gray-400">{{ $additionalChargeIndex }}</td>
                                                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-100">{{ $charge->description }}</td>
                                                            <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200">{{ (int) $charge->qty }}</td>
                                                            <td class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-200"><x-ui.transaction-money :amount="(float) $charge->unit_price" :quotation="$booking->quotation" /></td>
                                                            <td class="px-4 py-3 text-right text-sm font-semibold text-gray-800 dark:text-gray-100"><x-ui.transaction-money :amount="(float) $charge->total" :quotation="$booking->quotation" /></td>
                                                        </tr>
                                                    @endforeach
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <footer class="flex items-center justify-end gap-4 border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Additional Services & Charges Total') }}</span>
                                    <span class="text-base font-bold"><x-ui.transaction-money :amount="$booking->additionalCharges->sum(fn ($charge) => (float) ($charge->total ?? 0))" :quotation="$booking->quotation" /></span>
                                </footer>
                            </section>
                        @endif
                    
                </div>
            </div>
            <aside class="module-grid-side">
                @include('partials._audit-info', ['record' => $booking])
                <div id="booking-activity">
                    @include('modules.bookings.partials._timeline', ['lifecycle' => $lifecycle])
                </div>
            </aside>
        </div>
    </div>

@endsection

