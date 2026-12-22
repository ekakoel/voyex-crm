@extends('layouts.master')

@section('page_title', ui_phrase('Invoice Detail'))
@section('page_subtitle', ui_phrase('Review invoice lifecycle and billing breakdown.'))
@section('page_actions')
    @if ($canManageInvoice && $invoice->canBeEdited() || $canManageInvoice && $invoice->canBeIssued() ||  $canRecordInvoicePayment || $canManageInvoice && $invoice->canBeVoided() || $canManageInvoice && $invoice->canBeCancelled())
        @if ($canManageInvoice && $invoice->canBeEdited())
            <a href="{{ route('invoices.edit', $invoice) }}" class="btn-primary">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                <span>{{ ui_phrase('Edit') }}</span>
            </a>
        @endif
        @if ($canManageInvoice && $invoice->canBeIssued())
            <form method="POST" action="{{ route('invoices.issue', $invoice) }}" class="flex flex-wrap items-end gap-2">@csrf
                @if ((string) $invoice->invoice_type === 'final')
                    <label class="text-xs">{{ ui_phrase('Monthly Installments') }}
                        <input type="number" name="installment_count" min="1" max="24" value="{{ old('installment_count', 1) }}" class="app-input mt-1 w-24">
                    </label>
                    <label class="text-xs">{{ ui_phrase('First Due Date') }}
                        <input type="date" name="first_due_date" value="{{ old('first_due_date', optional($invoice->due_date)->format('Y-m-d')) }}" class="app-input mt-1">
                    </label>
                @endif
                <button type="submit" class="btn-secondary">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>{{ ui_phrase('Issue') }}</span>
                </button>
            </form>
        @endif
        @if ($canRecordInvoicePayment)
            <button
                type="button"
                class="btn-primary"
                x-data
                x-on:click="$dispatch('open-modal', 'invoice-record-payment-{{ $invoice->id }}')"
            >
                <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                <span>{{ ui_phrase('Record Payment') }}</span>
            </button>
        @endif
        @if ($canManageInvoice && $invoice->canBeVoided())
            <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="inline">@csrf<button type="submit" class="btn-danger"><i class="fa-solid fa-ban" aria-hidden="true"></i><span>{{ ui_phrase('Void') }}</span></button></form>
        @endif
        @if ($canManageInvoice && $invoice->canBeCancelled())
            <form method="POST" action="{{ route('invoices.cancel', $invoice) }}" class="inline">@csrf<button type="submit" class="btn-ghost"><i class="fa-solid fa-xmark" aria-hidden="true"></i><span>{{ ui_phrase('Cancel Invoice') }}</span></button></form>
        @endif
    @endif
@endsection
@section('content')
    @php
        $bookingsModuleEnabled = \App\Services\ModuleService::isEnabledStatic('bookings');
        $invoiceStepperSteps = [
            ['key' => 'draft', 'label' => ui_phrase('Draft')],
            ['key' => 'issued', 'label' => ui_phrase('Issued')],
            ['key' => 'partially_paid', 'label' => ui_phrase('Partially Paid')],
            ['key' => 'paid', 'label' => ui_phrase('Paid')],
        ];
        $invoiceCurrentStep = in_array((string) ($invoice->status ?? ''), ['overpaid'], true) ? 'paid' : (string) ($invoice->status ?? 'draft');
        $invoiceIsLocked = in_array((string) ($invoice->status ?? ''), ['paid', 'overpaid', 'void', 'cancelled'], true);
        $sourceQuotation = $invoice->booking?->quotation;
        $invoiceAdditionalCharges = $invoice->booking?->additionalCharges ?? collect();
        $invoiceBookingExtraCharges = ($invoice->booking?->adjustments ?? collect())
            ->filter(function ($adjustment) use ($invoice): bool {
                if ((string) ($adjustment->type ?? '') !== 'extra_charge'
                    || data_get($adjustment->metadata, 'source') !== 'booking_extras'
                    || ! in_array((string) ($adjustment->status ?? ''), ['approved', 'applied'], true)) {
                    return false;
                }

                if ((string) $invoice->invoice_type === 'final') {
                    return true;
                }

                return (int) ($adjustment->generated_invoice_id ?? 0) === (int) $invoice->id
                    || (int) data_get($adjustment->metadata, 'included_in_proforma_id', 0) === (int) $invoice->id;
            })
            ->sortBy(fn ($adjustment) => (string) data_get($adjustment->metadata, 'service_date', '9999-12-31'))
            ->values();
    @endphp

    <div class="space-y-6 module-page module-page--invoices">
        <x-ui.workflow-stepper :steps="$invoiceStepperSteps" :current="$invoiceCurrentStep" :title="ui_phrase('Invoice Workflow')" />
        @if ($invoiceIsLocked)
            <x-ui.lock-alert :title="ui_phrase('Locked Invoice')" :message="ui_phrase('This invoice is locked. Use adjustment or credit note for subsequent changes.')" type="warning" />
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <x-ui.section-card class="lg:col-span-2" :title="ui_phrase('Invoice Information')">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 text-sm">
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Invoice Number') }}</p><p>{{ $invoice->invoice_number }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Status') }}</p><p><x-ui.status-badge :status="(string) $invoice->status" size="xs" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Invoice Type') }}</p><p><x-ui.status-badge :status="(string) ($invoice->invoice_type ?? 'proforma')" size="xs" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Generated By') }}</p><p>{{ $invoice->generatedBy->name ?? '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Issue Date') }}</p><p><x-ui.date-display :date="$invoice->invoice_date" format="Y-m-d" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Due Date') }}</p><p><x-ui.date-display :date="$invoice->due_date" format="Y-m-d" /></p></div>
                    @if ($bookingsModuleEnabled)
                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Booking') }}</p><p>{{ $invoice->booking->booking_number ?? '-' }}</p></div>
                    @endif
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Quotation') }}</p><p>{{ $invoice->booking->quotation->quotation_number ?? '-' }}</p></div>
                    <div class="md:col-span-2"><p class="text-xs text-gray-500">{{ ui_phrase('Customer') }}</p><p>{{ $invoice->booking?->quotation?->inquiry?->customer?->name ?? '-' }}</p></div>
                    
                </div>
            </x-ui.section-card>
            <x-ui.section-card :title="ui_phrase('Financial Summary')">
                <div class="md:col-span-2">
                    <x-ui.transaction-currency-context :quotation="$sourceQuotation" class="w-full my-3" />
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Subtotal') }}</span><x-ui.transaction-money :amount="$invoice->subtotal ?? 0" :quotation="$sourceQuotation" /></div>
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Discount') }}</span><x-ui.transaction-money :amount="$invoice->discount_amount ?? 0" :quotation="$sourceQuotation" /></div>
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Tax') }}</span><x-ui.transaction-money :amount="$invoice->tax_amount ?? 0" :quotation="$sourceQuotation" /></div>
                    <div class="flex items-center justify-between font-semibold"><span>{{ ui_phrase('Total') }}</span><x-ui.transaction-money :amount="$invoice->total_amount ?? 0" :quotation="$sourceQuotation" /></div>
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Paid') }}</span><x-ui.transaction-money :amount="$invoice->paid_amount ?? 0" :quotation="$sourceQuotation" /></div>
                    @if ((float) ($invoice->credit_applied_amount ?? 0) > 0)
                        <div class="flex items-center justify-between text-xs text-gray-500"><span>{{ ui_phrase('Payment Credit from Initial Invoice') }}</span><x-ui.transaction-money :amount="$invoice->credit_applied_amount" :quotation="$sourceQuotation" /></div>
                    @endif
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Balance') }}</span><x-ui.transaction-money :amount="$invoice->balance_amount ?? 0" :quotation="$sourceQuotation" /></div>
                </div>
            </x-ui.section-card>
            @if ($invoice->installments->isNotEmpty())
                <x-ui.section-card  class="lg:col-span-2" :title="ui_phrase('Payment Schedule')" :description="ui_phrase('Monthly obligations are paid in order; confirmed payments reduce the earliest unpaid installment.')">
                    <div class="responsive-data-shell">
                        <div class="responsive-data-mobile space-y-3">
                            @foreach ($invoice->installments as $installment)
                                <article class="responsive-item-card rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Installment :number', ['number' => $installment->installment_number]) }}</p>
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Due Date') }}: <x-ui.date-display :date="$installment->due_date" format="Y-m-d" /></p>
                                        </div>
                                        <x-ui.status-badge :status="$installment->status" size="xs" />
                                    </div>
                                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                        <div>
                                            <p class="text-xs text-gray-500">{{ ui_phrase('Amount') }}</p>
                                            <p class="mt-1 font-medium"><x-ui.transaction-money :amount="$installment->amount_idr" :quotation="$sourceQuotation" /></p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">{{ ui_phrase('Paid') }}</p>
                                            <p class="mt-1 font-medium"><x-ui.transaction-money :amount="$installment->paid_amount_idr" :quotation="$sourceQuotation" /></p>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <div class="responsive-data-desktop overflow-x-auto">
                            <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="table-header"><tr><th class="px-4 py-3 text-left">{{ ui_phrase('Installment') }}</th><th class="px-4 py-3 text-left">{{ ui_phrase('Due Date') }}</th><th class="px-4 py-3 text-right">{{ ui_phrase('Amount') }}</th><th class="px-4 py-3 text-right">{{ ui_phrase('Paid') }}</th><th class="px-4 py-3 text-left">{{ ui_phrase('Status') }}</th></tr></thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach ($invoice->installments as $installment)
                                        <tr><td class="px-4 py-3">{{ ui_phrase('Installment :number', ['number' => $installment->installment_number]) }}</td><td class="px-4 py-3"><x-ui.date-display :date="$installment->due_date" format="Y-m-d" /></td><td class="px-4 py-3 text-right"><x-ui.transaction-money :amount="$installment->amount_idr" :quotation="$sourceQuotation" /></td><td class="px-4 py-3 text-right"><x-ui.transaction-money :amount="$installment->paid_amount_idr" :quotation="$sourceQuotation" /></td><td class="px-4 py-3"><x-ui.status-badge :status="$installment->status" size="xs" /></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-ui.section-card>
            @endif
            @if ($bookingsModuleEnabled && $invoice->booking?->items?->isNotEmpty())
                @php
                    $invoiceType = (string) ($invoice->invoice_type ?? '');
                    $isAdjustmentInvoice = in_array($invoiceType, ['adjustment', 'credit_note', 'cancellation_fee', 'additional_charge', 'refund'], true);
    
                    if ($isAdjustmentInvoice) {
                        $invoiceScheduleItems = $invoice->booking->items
                            ->filter(fn ($item) => $item->adjustments->contains(
                                fn ($adjustment) => (int) ($adjustment->generated_invoice_id ?? 0) === (int) $invoice->id
                            ));
                    } else {
                        $preservedCancelledItemIds = $invoice->booking->adjustments
                            ->filter(fn ($adjustment) => (int) ($adjustment->invoice_id ?? 0) === (int) $invoice->id
                                && in_array((string) $adjustment->adjustment_type, ['refund', 'cancellation_fee', 'cancel_item'], true))
                            ->pluck('booking_item_id')
                            ->filter()
                            ->map(fn ($id) => (int) $id);
    
                        $invoiceScheduleItems = $invoice->booking->items
                            ->reject(fn ($item) => (string) ($item->status ?? '') === 'not_used')
                            ->reject(fn ($item) => (string) ($item->status ?? '') === 'cancelled'
                                && ! $preservedCancelledItemIds->contains((int) $item->id))
                            ->reject(fn ($item) => $item->adjustments->contains(
                                fn ($adjustment) => (string) ($adjustment->adjustment_type ?? '') === 'additional_service'
                                    && data_get($adjustment->metadata, 'source') === 'booking_extras'
                                    && (
                                        (int) ($adjustment->invoice_id ?? 0) === (int) $invoice->id
                                        || (
                                            (string) $invoice->invoice_type === 'final'
                                            && ! empty($adjustment->invoice_id)
                                            && in_array((string) ($adjustment->status ?? ''), ['draft', 'pending_approval', 'approved', 'applied'], true)
                                        )
                                        || ! empty($adjustment->generated_invoice_id)
                                    )
                            ));
                    }
    
                    $invoiceScheduleItems = $invoiceScheduleItems
                        ->sortBy(fn ($item) => (string) (\App\Support\DateTimeDisplay::date($item->service_date) ?? optional($invoice->booking->travel_date)->format('Y-m-d') ?? '9999-12-31'));
                @endphp
                @if ($invoiceScheduleItems->isNotEmpty())
                    <x-ui.section-card class="lg:col-span-2" :title="ui_phrase('Service Schedule')" :description="ui_phrase('Booked service details, schedule, and prices from the linked quotation.')">
                        <div class="responsive-data-shell">
                            <div class="responsive-data-mobile space-y-3">
                                @foreach ($invoiceScheduleItems as $bookingItem)
                                    @php
                                        $scheduleServiceName = trim((string) ($bookingItem->serviceable?->name ?? ''));
                                        $scheduleDescription = trim((string) ($bookingItem->description ?: $bookingItem->quotationItem?->description ?: ''));
                                        $scheduleVendorName = trim((string) ($bookingItem->vendor?->name ?? ''));
                                    @endphp
                                    <article class="responsive-item-card rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $scheduleServiceName !== '' ? $scheduleServiceName : ($scheduleDescription !== '' ? $scheduleDescription : ui_phrase('Service')) }}</p>
                                                @if ($scheduleDescription !== '' && $scheduleDescription !== $scheduleServiceName)
                                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $scheduleDescription }}</p>
                                                @endif
                                            </div>
                                            <span class="shrink-0 text-xs text-gray-500">{{ (int) ($bookingItem->day_number ?? 0) > 0 ? ui_phrase('Day') . ' ' . (int) $bookingItem->day_number : '-' }}</span>
                                        </div>
                                        <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                            <div><p class="text-xs text-gray-500">{{ ui_phrase('Service Date') }}</p><p><x-ui.date-display :date="$bookingItem->service_date ?? $invoice->booking->travel_date" format="Y-m-d" /></p></div>
                                            <div><p class="text-xs text-gray-500">{{ ui_phrase('Vendor') }}</p><p>{{ $scheduleVendorName !== '' ? $scheduleVendorName : '-' }}</p></div>
                                            <div><p class="text-xs text-gray-500">{{ ui_phrase('Qty') }}</p><p>{{ (int) ($bookingItem->qty ?? 0) }}</p></div>
                                            <div><p class="text-xs text-gray-500">{{ ui_phrase('Unit Price') }}</p><x-ui.transaction-money :amount="$bookingItem->unit_price ?? 0" :quotation="$sourceQuotation" /></div>
                                            <div class="col-span-2 border-t border-gray-100 pt-2 dark:border-gray-700"><p class="text-xs text-gray-500">{{ ui_phrase('Total') }}</p><x-ui.transaction-money :amount="$bookingItem->total ?? 0" :quotation="$sourceQuotation" /></div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
    
                            <div class="responsive-data-desktop overflow-x-auto">
                                <table class="app-table w-full">
                                    <thead>
                                        <tr>
                                            <th class="px-3 py-2 text-left">{{ ui_phrase('Day') }}</th>
                                            <th class="px-3 py-2 text-left">{{ ui_phrase('Service Date') }}</th>
                                            <th class="px-3 py-2 text-left">{{ ui_phrase('Service') }}</th>
                                            {{-- <th class="px-3 py-2 text-left">{{ ui_phrase('Description') }}</th> --}}
                                            <th class="px-3 py-2 text-left">{{ ui_phrase('Vendor') }}</th>
                                            <th class="px-3 py-2 text-right">{{ ui_phrase('Qty') }}</th>
                                            <th class="px-3 py-2 text-right">{{ ui_phrase('Unit Price') }}</th>
                                            <th class="px-3 py-2 text-right">{{ ui_phrase('Total') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($invoiceScheduleItems as $bookingItem)
                                            @php
                                                $scheduleServiceName = trim((string) ($bookingItem->serviceable?->name ?? ''));
                                                $scheduleDescription = trim((string) ($bookingItem->description ?: $bookingItem->quotationItem?->description ?: ''));
                                                $scheduleVendorName = trim((string) ($bookingItem->vendor?->name ?? ''));
                                            @endphp
                                            <tr>
                                                <td class="px-3 py-2">{{ (int) ($bookingItem->day_number ?? 0) > 0 ? ui_phrase('Day') . ' ' . (int) $bookingItem->day_number : '-' }}</td>
                                                <td class="px-3 py-2"><x-ui.date-display :date="$bookingItem->service_date ?? $invoice->booking->travel_date" format="m/d/Y" /></td>
                                                <td class="px-3 py-2 font-medium">{{ $scheduleServiceName !== '' ? $scheduleServiceName : ($scheduleDescription !== '' ? $scheduleDescription : '-') }}</td>
                                                {{-- <td class="px-3 py-2">{{ $scheduleDescription !== '' ? $scheduleDescription : '-' }}</td> --}}
                                                <td class="px-3 py-2">{{ $scheduleVendorName !== '' ? $scheduleVendorName : '-' }}</td>
                                                <td class="px-3 py-2 text-right">{{ (int) ($bookingItem->qty ?? 0) }}</td>
                                                <td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="$bookingItem->unit_price ?? 0" :quotation="$sourceQuotation" /></td>
                                                <td class="px-3 py-2 text-right font-semibold"><x-ui.transaction-money :amount="$bookingItem->total ?? 0" :quotation="$sourceQuotation" /></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </x-ui.section-card>
                @endif
            @endif

            @if ($bookingsModuleEnabled && $invoiceAdditionalCharges->isNotEmpty())
                <x-ui.section-card class="lg:col-span-2" :title="ui_phrase('Additional Services & Charges')" :description="ui_phrase('Additional services and charges billed from the linked quotation.')">
                    <div class="responsive-data-shell">
                        <div class="responsive-data-mobile space-y-3">
                            @foreach ($invoiceAdditionalCharges as $charge)
                                <article class="responsive-item-card rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $charge->description ?: '-' }}</p>
                                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                        <div>
                                            <p class="text-xs text-gray-500">{{ ui_phrase('Qty') }}</p>
                                            <p class="mt-1 font-medium">{{ (int) ($charge->qty ?? 0) }}</p>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">{{ ui_phrase('Unit Price') }}</p>
                                            <p class="mt-1 font-medium"><x-ui.transaction-money :amount="$charge->unit_price ?? 0" :quotation="$sourceQuotation" /></p>
                                        </div>
                                        <div class="col-span-2 border-t border-gray-100 pt-2 dark:border-gray-700">
                                            <p class="text-xs text-gray-500">{{ ui_phrase('Total') }}</p>
                                            <p class="mt-1 font-semibold"><x-ui.transaction-money :amount="$charge->total ?? 0" :quotation="$sourceQuotation" /></p>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-3 text-sm font-semibold dark:border-gray-700 dark:bg-gray-800">
                                <span>{{ ui_phrase('Additional Services & Charges Total') }}</span>
                                <span class="font-bold">
                                    <x-ui.transaction-money
                                        :amount="$invoiceAdditionalCharges->sum(fn ($charge) => (float) ($charge->total ?? 0))"
                                        :quotation="$sourceQuotation"
                                    />
                                </span>
                            </div>
                        </div>
                        <div class="responsive-data-desktop overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th class="px-3 py-2 text-left">{{ ui_phrase('Description') }}</th>
                                        <th class="px-3 py-2 text-right">{{ ui_phrase('Qty') }}</th>
                                        <th class="px-3 py-2 text-right">{{ ui_phrase('Unit Price') }}</th>
                                        <th class="px-3 py-2 text-right">{{ ui_phrase('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($invoiceAdditionalCharges as $charge)
                                        <tr>
                                            <td class="px-3 py-2 font-medium text-gray-800 dark:text-gray-100">{{ $charge->description ?: '-' }}</td>
                                            <td class="px-3 py-2 text-right">{{ (int) ($charge->qty ?? 0) }}</td>
                                            <td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="$charge->unit_price ?? 0" :quotation="$sourceQuotation" /></td>
                                            <td class="px-3 py-2 text-right font-semibold"><x-ui.transaction-money :amount="$charge->total ?? 0" :quotation="$sourceQuotation" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <td colspan="3" class="px-3 py-2 text-right font-semibold">{{ ui_phrase('Additional Services & Charges Total') }}</td>
                                        <td class="px-3 py-2 text-right font-bold">
                                            <x-ui.transaction-money
                                                :amount="$invoiceAdditionalCharges->sum(fn ($charge) => (float) ($charge->total ?? 0))"
                                                :quotation="$sourceQuotation"
                                            />
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </x-ui.section-card>
            @endif
            @if ($bookingsModuleEnabled && $invoiceBookingExtraCharges->isNotEmpty())
                <x-ui.section-card class="lg:col-span-2" :title="ui_phrase('Booking Extra Charges')" :description="ui_phrase('Post-booking charges with their assigned service day and date.')">
                    <div class="responsive-data-shell">
                        <div class="responsive-data-mobile space-y-3">
                            @foreach ($invoiceBookingExtraCharges as $charge)
                                <article class="responsive-item-card rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                    <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $charge->title }}</div>
                                    <div class="mt-2 grid grid-cols-2 gap-3 text-sm">
                                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Booking Day') }}</p><p>{{ data_get($charge->metadata, 'day_number') ? ui_phrase('Day :day', ['day' => (int) data_get($charge->metadata, 'day_number')]) : '-' }}</p></div>
                                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Service Date') }}</p><p>{{ data_get($charge->metadata, 'service_date') ? \App\Support\DateTimeDisplay::date(data_get($charge->metadata, 'service_date')) : '-' }}</p></div>
                                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Qty') }}</p><p>{{ (int) data_get($charge->metadata, 'quantity', 1) }}</p></div>
                                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Total') }}</p><x-ui.transaction-money :amount="(float) ($charge->calculated_amount ?? $charge->amount ?? 0)" :quotation="$sourceQuotation" /></div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <div class="responsive-data-desktop overflow-x-auto">
                            <table class="app-table w-full">
                                <thead>
                                    <tr>
                                        <th class="px-3 py-2 text-left">{{ ui_phrase('Booking Day') }}</th>
                                        <th class="px-3 py-2 text-left">{{ ui_phrase('Service Date') }}</th>
                                        <th class="px-3 py-2 text-left">{{ ui_phrase('Description') }}</th>
                                        <th class="px-3 py-2 text-right">{{ ui_phrase('Qty') }}</th>
                                        <th class="px-3 py-2 text-right">{{ ui_phrase('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invoiceBookingExtraCharges as $charge)
                                        <tr>
                                            <td class="px-3 py-2">{{ data_get($charge->metadata, 'day_number') ? ui_phrase('Day :day', ['day' => (int) data_get($charge->metadata, 'day_number')]) : '-' }}</td>
                                            <td class="px-3 py-2">{{ data_get($charge->metadata, 'service_date') ? \App\Support\DateTimeDisplay::date(data_get($charge->metadata, 'service_date')) : '-' }}</td>
                                            <td class="px-3 py-2 font-medium">{{ $charge->title }}</td>
                                            <td class="px-3 py-2 text-right">{{ (int) data_get($charge->metadata, 'quantity', 1) }}</td>
                                            <td class="px-3 py-2 text-right font-semibold"><x-ui.transaction-money :amount="(float) ($charge->calculated_amount ?? $charge->amount ?? 0)" :quotation="$sourceQuotation" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-ui.section-card>
            @endif
            @php
                $invoicePaymentRows = $invoice->payments->map(function ($payment) use ($sourceQuotation): array {
                    $paymentCurrencyCode = strtoupper((string) ($payment->currency_code ?? 'IDR')) ?: 'IDR';
    
                    return [
                        'payment' => $payment,
                        'amount_idr' => \App\Support\Currency::resolvePaymentAmountIdr(
                            $payment->amount_idr,
                            (float) ($payment->amount ?? 0),
                            $paymentCurrencyCode,
                            $payment->exchange_rate_to_idr,
                            strtoupper((string) ($sourceQuotation?->currency_code ?? 'IDR')),
                            $sourceQuotation?->exchange_rate_to_idr
                        ),
                    ];
                });
            @endphp
    
            <x-ui.section-card class="lg:col-span-2" :title="ui_phrase('Payment History')">
                <div class="responsive-data-shell">
                    <div class="responsive-data-mobile space-y-3">
                        @forelse ($invoicePaymentRows as $paymentRow)
                            @php($payment = $paymentRow['payment'])
                            <article class="responsive-item-card rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $payment->payment_number }}</p>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400"><x-ui.date-display :date="$payment->payment_date" format="Y-m-d" /> · {{ ui_phrase((string) ($payment->payment_type ?? 'full_payment')) }}</p>
                                    </div>
                                    <x-ui.status-badge :status="(string) ($payment->status ?? 'pending')" size="xs" />
                                </div>
                                <div class="mt-3 grid grid-cols-2 gap-3 text-sm">
                                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Amount') }}</p><x-ui.transaction-money :amount="$paymentRow['amount_idr']" :quotation="$sourceQuotation" /></div>
                                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Method') }}</p><p>{{ $payment->method ?: '-' }}</p></div>
                                    <div class="col-span-2"><p class="text-xs text-gray-500">{{ ui_phrase('Reference Number') }}</p><p class="break-words">{{ $payment->reference_number ?: '-' }}</p></div>
                                    <div class="col-span-2 border-t border-gray-100 pt-2 dark:border-gray-700">
                                        <p class="text-xs text-gray-500">{{ ui_phrase('Notes') }}</p>
                                        <p class="mt-1 whitespace-pre-line break-words">{{ $payment->notes ?: '-' }}</p>
                                        @if (filled($payment->rejection_reason))
                                            <p class="mt-2 text-xs font-medium text-rose-600 dark:text-rose-400">{{ ui_phrase('Rejection Reason') }}: {{ $payment->rejection_reason }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-3 flex justify-end border-t border-gray-100 pt-3 dark:border-gray-700">
                                    <button type="button" class="btn-secondary-sm" x-on:click="$dispatch('open-modal', 'invoice-payment-detail-{{ $payment->id }}')">{{ ui_phrase('Detail') }}</button>
                                </div>
                            </article>
                        @empty
                            <x-ui.empty-state :title="ui_phrase('No payments recorded yet.')" :description="ui_phrase('Record payment to update invoice payment status.')" />
                        @endforelse
                    </div>
    
                    <div class="responsive-data-desktop overflow-x-auto">
                        <x-ui.data-table>
                            <x-slot:head>
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Payment Number') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Payment Date') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Type') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Method') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Reference Number') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Notes') }}</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase">{{ ui_phrase('Amount') }}</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase">{{ ui_phrase('Status') }}</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase">{{ ui_phrase('Actions') }}</th>
                                </tr>
                            </x-slot:head>
    
                            @forelse ($invoicePaymentRows as $paymentRow)
                                @php($payment = $paymentRow['payment'])
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $payment->payment_number }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap"><x-ui.date-display :date="$payment->payment_date" format="Y-m-d" /></td>
                                    <td class="px-3 py-2">{{ ui_phrase((string) ($payment->payment_type ?? 'full_payment')) }}</td>
                                    <td class="px-3 py-2">{{ $payment->method ?: '-' }}</td>
                                    <td class="px-3 py-2 min-w-36 break-words">{{ $payment->reference_number ?: '-' }}</td>
                                    <td class="px-3 py-2 min-w-56">
                                        <p class="whitespace-pre-line break-words">{{ $payment->notes ?: '-' }}</p>
                                        @if (filled($payment->rejection_reason))
                                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ ui_phrase('Rejection Reason') }}: {{ $payment->rejection_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap"><x-ui.transaction-money :amount="$paymentRow['amount_idr']" :quotation="$sourceQuotation" /></td>
                                    <td class="px-3 py-2"><x-ui.status-badge :status="(string) ($payment->status ?? 'pending')" size="xs" /></td>
                                    <td class="px-3 py-2 text-right"><button type="button" class="btn-secondary-sm" x-on:click="$dispatch('open-modal', 'invoice-payment-detail-{{ $payment->id }}')">{{ ui_phrase('Detail') }}</button></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-3 py-4">
                                        <x-ui.empty-state :title="ui_phrase('No payments recorded yet.')" :description="ui_phrase('Record payment to update invoice payment status.')" />
                                    </td>
                                </tr>
                            @endforelse
                        </x-ui.data-table>
                    </div>
                </div>
            </x-ui.section-card>
            @foreach ($invoice->payments as $payment)
                <x-modal name="invoice-payment-detail-{{ $payment->id }}" maxWidth="3xl">
                    <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                        <div class="mb-4 flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">{{ ui_phrase('Payment Details') }}</p>
                                <h2 class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $payment->payment_number }}</h2>
                            </div>
                            <button type="button" class="btn-ghost" x-on:click="$dispatch('close-modal', 'invoice-payment-detail-{{ $payment->id }}')">{{ ui_phrase('Close') }}</button>
                        </div>
                        @if (filled($sourceQuotation?->order_number))
                            <div class="mb-4 rounded-lg border border-primary-200 bg-primary-50/60 p-3 dark:border-primary-900 dark:bg-primary-950/30">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ ui_phrase('Order Number') }}</p>
                                <p class="mt-1 break-words text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $sourceQuotation->order_number }}</p>
                            </div>
                        @endif
                        @include('modules.payments.partials.information-card', ['payment' => $payment, 'invoice' => $invoice, 'quotation' => $sourceQuotation])
                    </div>
                </x-modal>
            @endforeach
    
            @includeWhen($canRecordInvoicePayment, 'modules.invoices.partials.record-payment-form')
        </div>
    </div>
@endsection
