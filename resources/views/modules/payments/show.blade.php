@extends('layouts.master')

@section('page_title', ui_phrase('Payment Detail'))
@section('page_subtitle', ui_phrase('Review payment and invoice impact.'))

@section('content')
    @php
        $quotation = $payment->invoice?->booking?->quotation;
        $invoiceCurrencyCode = strtoupper(trim((string) ($quotation?->currency_code ?? 'IDR'))) ?: 'IDR';
        $invoiceCurrencySymbol = \App\Support\Currency::symbol($invoiceCurrencyCode, $quotation?->currency_symbol);
        $paymentCurrencyCode = strtoupper(trim((string) ($payment->currency_code ?? 'IDR'))) ?: 'IDR';
        $paymentCurrencySymbol = \App\Support\Currency::symbol($paymentCurrencyCode, $payment->currency_symbol ?: $quotation?->currency_symbol);
        $paymentExchangeRate = \App\Support\Currency::snapshotRate($paymentCurrencyCode, $payment->exchange_rate_to_idr ?? $quotation?->exchange_rate_to_idr);
        $paymentAmountIdr = $payment->amount_idr !== null
            ? (float) $payment->amount_idr
            : (float) ($payment->amount ?? 0) * $paymentExchangeRate;
        $invoiceExchangeRate = \App\Support\Currency::snapshotRate($invoiceCurrencyCode, $quotation?->exchange_rate_to_idr);
        $proofUrl = $payment->proof_path ? route('payments.proof', $payment) : null;
        $proofExists = $payment->proof_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($payment->proof_path);
        $proofIsImage = $payment->proof_path && in_array(strtolower(pathinfo($payment->proof_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
        $linkedInvoice = $payment->invoice;
        $linkedBooking = $linkedInvoice?->booking;
    @endphp
    @php
        $bookingsModuleEnabled = \App\Services\ModuleService::isEnabledStatic('bookings');
    @endphp
    <div class="space-y-6 module-page module-page--payments">
        <x-ui.page-header :title="ui_phrase('Payment Detail')" :subtitle="ui_phrase('Track payment approval and invoice impact in one place.')">
            <x-slot:actions>
                @can('payments.confirm')
                    @if ($payment->canBeConfirmed())
                        <form method="POST" action="{{ route('payments.confirm', $payment) }}" class="inline">@csrf<button type="submit" class="btn-primary">{{ ui_phrase('Confirm Payment') }}</button></form>
                    @endif
                @endcan
                @can('payments.reject')
                    @if ($payment->canBeRejected())
                        <form method="POST" action="{{ route('payments.reject', $payment) }}" class="inline">@csrf<button type="submit" class="btn-danger">{{ ui_phrase('Reject Payment') }}</button></form>
                    @endif
                @endcan
                @can('payments.cancel')
                    @if ($payment->isCancellable())
                        <form method="POST" action="{{ route('payments.cancel', $payment) }}" class="inline">@csrf<button type="submit" class="btn-ghost">{{ ui_phrase('Cancel Payment') }}</button></form>
                    @endif
                @endcan
                @if ($canRecordRefund ?? false)
                    <a href="#payment-refund-form" class="btn-secondary">{{ ui_phrase('Record Refund') }}</a>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <x-ui.section-card class="lg:col-span-2" :title="ui_phrase('Payment Information')">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 text-sm">
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Payment Number') }}</p><p>{{ $payment->payment_number }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Status') }}</p><p><x-ui.status-badge :status="(string) $payment->status" size="xs" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Payment Type') }}</p><p>{{ ui_phrase((string) $payment->payment_type) }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Payment Date') }}</p><p><x-ui.date-display :date="$payment->payment_date" format="Y-m-d" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Amount') }}</p><p><x-ui.money :amount="(float) ($payment->amount ?? 0)" :currency="$paymentCurrencyCode" :target-currency="$paymentCurrencyCode" :target-symbol="$paymentCurrencySymbol" :exchange-rate="1" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Exchange Rate') }}</p><p>1 {{ $paymentCurrencyCode }} = {{ \App\Support\Currency::formatValue($paymentExchangeRate, 'IDR', 'Rp') }} IDR</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Amount in IDR') }}</p><p><x-ui.money :amount="$paymentAmountIdr" currency="IDR" target-currency="IDR" target-symbol="Rp" :exchange-rate="1" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Method') }}</p><p>{{ $payment->method ?? '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Reference Number') }}</p><p>{{ $payment->reference_number ?? '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Invoice') }}</p><p>{{ $payment->invoice?->invoice_number ?? '-' }}</p></div>
                    @if ($bookingsModuleEnabled)
                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Booking') }}</p><p>{{ $payment->invoice?->booking?->booking_number ?? '-' }}</p></div>
                    @endif
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Customer') }}</p><p>{{ $payment->invoice?->booking?->quotation?->inquiry?->customer?->name ?? '-' }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Confirmed At') }}</p><p><x-local-time :value="$payment->confirmed_at" /></p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Rejected At') }}</p><p><x-local-time :value="$payment->rejected_at" /></p></div>
                    <div class="md:col-span-2"><p class="text-xs text-gray-500">{{ ui_phrase('Rejection Reason') }}</p><p>{{ $payment->rejection_reason ?? '-' }}</p></div>
                </div>
            </x-ui.section-card>

            <x-ui.section-card :title="ui_phrase('Invoice Impact')">
                @php
                    $inv = $payment->invoice;
                @endphp
                <div class="space-y-2 text-sm">
                        <div class="flex items-center justify-between"><span>{{ ui_phrase('Invoice Total') }}</span><x-ui.transaction-money :amount="$inv->total_amount ?? 0" :quotation="$quotation" /></div>
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Paid') }}</span><x-ui.transaction-money :amount="$inv->paid_amount ?? 0" :quotation="$quotation" /></div>
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Balance') }}</span><x-ui.transaction-money :amount="$inv->balance_amount ?? 0" :quotation="$quotation" /></div>
                    <div class="mt-2 border-t border-gray-200 pt-2 text-xs text-gray-500 dark:border-gray-700"><span>{{ ui_phrase('Invoice Exchange Rate') }}:</span> 1 {{ $invoiceCurrencyCode }} = {{ \App\Support\Currency::formatValue($invoiceExchangeRate, 'IDR', 'Rp') }} IDR</div>
                    <div class="flex items-center justify-between"><span>{{ ui_phrase('Invoice Status') }}</span><x-ui.status-badge :status="(string) ($inv->status ?? 'draft')" size="xs" /></div>
                    <div class="pt-2">
                        <x-ui.transaction-currency-context :quotation="$payment->invoice?->booking?->quotation" class="w-full" />
                    </div>
                    <div class="flex flex-wrap gap-2 border-t border-gray-200 pt-3 dark:border-gray-700">
                        @if ($linkedInvoice)
                            <button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'payment-invoice-detail-{{ $payment->id }}')">{{ ui_phrase('View Invoice Details') }}</button>
                        @endif
                        @if ($bookingsModuleEnabled && $linkedBooking)
                            <button type="button" class="btn-secondary" x-on:click="$dispatch('open-modal', 'payment-booking-services-{{ $payment->id }}')">{{ ui_phrase('View Booking Services') }}</button>
                        @endif
                    </div>
                </div>
                @if ($payment->proof_path)
                    <div class="mt-4 text-sm">
                        <p class="text-xs text-gray-500">{{ ui_phrase('Payment Proof') }}</p>
                        @if (! $proofExists)
                            <p class="mt-2 text-sm text-rose-600">{{ ui_phrase('Payment proof file is missing from storage.') }}</p>
                        @elseif ($proofIsImage)
                            <button type="button" class="mt-2 block overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700" x-data x-on:click="$dispatch('open-modal', 'payment-proof-{{ $payment->id }}')" aria-label="{{ ui_phrase('View payment proof in detail') }}">
                                <img src="{{ $proofUrl }}" alt="{{ ui_phrase('Payment proof') }}" class="max-h-40 max-w-[220px] object-cover transition hover:scale-[1.03]">
                            </button>
                            <x-modal name="payment-proof-{{ $payment->id }}" maxWidth="4xl">
                                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                                    <h2 class="font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Payment Proof') }}</h2>
                                    <button type="button" class="btn-ghost" x-on:click="$dispatch('close-modal', 'payment-proof-{{ $payment->id }}')">{{ ui_phrase('Close') }}</button>
                                </div>
                                <div class="flex min-h-0 flex-1 items-center justify-center overflow-auto bg-gray-100 p-3 dark:bg-gray-950">
                                    <img src="{{ $proofUrl }}" alt="{{ ui_phrase('Payment proof detail') }}" class="max-h-[75vh] max-w-full object-contain">
                                </div>
                            </x-modal>
                        @else
                            <a href="{{ $proofUrl }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex text-primary-600 hover:underline">{{ ui_phrase('View payment proof') }}</a>
                        @endif
                    </div>
                @else
                    <div class="mt-4 text-sm">
                        <p class="text-xs text-gray-500">{{ ui_phrase('Payment Proof') }}</p>
                        <p class="mt-2 text-sm text-gray-500">{{ ui_phrase('No payment proof was uploaded.') }}</p>
                    </div>
                @endif
            </x-ui.section-card>
        </div>

        @if ($linkedInvoice)
            <x-modal name="payment-invoice-detail-{{ $payment->id }}" maxWidth="4xl">
                <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">{{ ui_phrase('Invoice Details') }}</p>
                            <h2 class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $linkedInvoice->invoice_number }}</h2>
                        </div>
                        <button type="button" class="btn-ghost" x-on:click="$dispatch('close-modal', 'payment-invoice-detail-{{ $payment->id }}')">{{ ui_phrase('Close') }}</button>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Invoice Type') }}</p><p class="mt-1 font-medium">{{ ui_phrase((string) $linkedInvoice->invoice_type) }}</p></div>
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Status') }}</p><div class="mt-1"><x-ui.status-badge :status="(string) $linkedInvoice->status" size="xs" /></div></div>
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Invoice Date') }}</p><p class="mt-1 font-medium"><x-ui.date-display :date="$linkedInvoice->invoice_date" format="Y-m-d" /></p></div>
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Due Date') }}</p><p class="mt-1 font-medium"><x-ui.date-display :date="$linkedInvoice->due_date" format="Y-m-d" /></p></div>
                        @if ($linkedBooking)
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Booking Number') }}</p><a class="mt-1 inline-block font-medium text-primary-600 hover:underline" href="{{ route('bookings.show', $linkedBooking) }}">{{ $linkedBooking->booking_number }}</a></div>
                        @endif
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Customer') }}</p><p class="mt-1 font-medium">{{ $linkedBooking?->quotation?->inquiry?->customer?->name ?? '-' }}</p></div>
                    </div>
                    <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table class="app-table w-full">
                            <tbody>
                                <tr><th class="px-3 py-2 text-left">{{ ui_phrase('Subtotal') }}</th><td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $linkedInvoice->subtotal" :quotation="$linkedBooking?->quotation" /></td></tr>
                                <tr><th class="px-3 py-2 text-left">{{ ui_phrase('Discount') }}</th><td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $linkedInvoice->discount_amount" :quotation="$linkedBooking?->quotation" /></td></tr>
                                <tr><th class="px-3 py-2 text-left">{{ ui_phrase('Tax') }}</th><td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $linkedInvoice->tax_amount" :quotation="$linkedBooking?->quotation" /></td></tr>
                                <tr><th class="px-3 py-2 text-left">{{ ui_phrase('Invoice Total') }}</th><td class="px-3 py-2 text-right font-semibold"><x-ui.transaction-money :amount="(float) $linkedInvoice->total_amount" :quotation="$linkedBooking?->quotation" /></td></tr>
                                <tr><th class="px-3 py-2 text-left">{{ ui_phrase('Paid') }}</th><td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $linkedInvoice->paid_amount" :quotation="$linkedBooking?->quotation" /></td></tr>
                                <tr><th class="px-3 py-2 text-left">{{ ui_phrase('Balance') }}</th><td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $linkedInvoice->balance_amount" :quotation="$linkedBooking?->quotation" /></td></tr>
                            </tbody>
                        </table>
                    </div>
                    @if (filled($linkedInvoice->notes))
                        <div class="mt-4 rounded-lg border border-gray-200 p-3 dark:border-gray-700"><p class="text-xs text-gray-500">{{ ui_phrase('Invoice Notes / Breakdown') }}</p><p class="mt-1 whitespace-pre-line text-sm">{{ $linkedInvoice->notes }}</p></div>
                    @endif
                    @if ($linkedInvoice->payments->isNotEmpty())
                        <div class="mt-5">
                            <h3 class="mb-2 text-sm font-semibold">{{ ui_phrase('Payments Applied to Invoice') }}</h3>
                            <div class="overflow-x-auto">
                                <table class="app-table w-full">
                                    <thead class="table-header"><tr><th class="px-3 py-2 text-left">{{ ui_phrase('Payment Number') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Date') }}</th><th class="px-3 py-2 text-right">{{ ui_phrase('Amount') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Status') }}</th></tr></thead>
                                    <tbody>@foreach ($linkedInvoice->payments as $invoicePayment)@php $rowCurrencyCode = strtoupper(trim((string) ($invoicePayment->currency_code ?? 'IDR'))) ?: 'IDR'; $rowCurrencySymbol = \App\Support\Currency::symbol($rowCurrencyCode, $invoicePayment->currency_symbol); @endphp<tr><td class="px-3 py-2"><a href="{{ route('payments.show', $invoicePayment) }}" class="text-primary-600 hover:underline">{{ $invoicePayment->payment_number }}</a></td><td class="px-3 py-2"><x-ui.date-display :date="$invoicePayment->payment_date" format="Y-m-d" /></td><td class="px-3 py-2 text-right"><x-ui.money :amount="(float) $invoicePayment->amount" :currency="$rowCurrencyCode" :target-currency="$rowCurrencyCode" :target-symbol="$rowCurrencySymbol" :exchange-rate="1" /></td><td class="px-3 py-2"><x-ui.status-badge :status="(string) $invoicePayment->status" size="xs" /></td></tr>@endforeach</tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </x-modal>
        @endif

        @if ($bookingsModuleEnabled && $linkedBooking)
            @php
                $paymentBookingServices = $linkedBooking->items->sortBy(fn ($serviceItem) => sprintf('%08d-%s-%012d', (int) ($serviceItem->day_number ?? 0), optional($serviceItem->service_date)->format('Y-m-d') ?? '9999-12-31', (int) $serviceItem->id))->values();
            @endphp
            <x-modal name="payment-booking-services-{{ $payment->id }}" maxWidth="4xl">
                <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">{{ ui_phrase('Booking Service Details') }}</p>
                            <h2 class="mt-1 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $linkedBooking->booking_number }}</h2>
                            <p class="mt-1 text-sm text-gray-500">{{ $linkedBooking->quotation?->order_number ?? '-' }} · {{ $linkedBooking->quotation?->inquiry?->customer?->name ?? '-' }}</p>
                        </div>
                        <button type="button" class="btn-ghost" x-on:click="$dispatch('close-modal', 'payment-booking-services-{{ $payment->id }}')">{{ ui_phrase('Close') }}</button>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Booking Status') }}</p><div class="mt-1"><x-ui.status-badge :status="(string) $linkedBooking->status" size="xs" /></div></div>
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Travel Date') }}</p><p class="mt-1 font-medium"><x-ui.date-display :date="$linkedBooking->travel_date" format="Y-m-d" /></p></div>
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800"><p class="text-xs text-gray-500">{{ ui_phrase('Quotation') }}</p><p class="mt-1 font-medium">{{ $linkedBooking->quotation?->quotation_number ?? '-' }}</p></div>
                    </div>
                    @if ($paymentBookingServices->isNotEmpty())
                        <div class="mt-5 overflow-x-auto">
                            <table class="app-table w-full">
                                <thead class="table-header"><tr><th class="px-3 py-2 text-left">{{ ui_phrase('Day / Date') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Service') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Provider / Confirmation') }}</th><th class="px-3 py-2 text-right">{{ ui_phrase('Qty') }}</th><th class="px-3 py-2 text-right">{{ ui_phrase('Unit Price') }}</th><th class="px-3 py-2 text-right">{{ ui_phrase('Total') }}</th><th class="px-3 py-2 text-left">{{ ui_phrase('Status / Voucher') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($paymentBookingServices as $serviceItem)
                                        @php
                                            $serviceLog = $serviceItem->latestBookingLog;
                                            $serviceSnapshot = data_get($serviceItem->serviceable_meta, 'catalog_snapshot', []);
                                            $serviceProvider = trim((string) ($serviceLog?->vendor_provider_item_name ?? '')) ?: trim((string) ($serviceItem->vendor?->name ?? ''));
                                            $serviceLocation = trim((string) data_get($serviceSnapshot, 'location', ''));
                                        @endphp
                                        <tr>
                                            <td class="px-3 py-2 text-sm">@if ($serviceItem->day_number)<span class="block text-xs font-semibold">{{ ui_phrase('Day :day', ['day' => (int) $serviceItem->day_number]) }}</span>@endif<x-ui.date-display :date="$serviceItem->service_date" format="Y-m-d" /></td>
                                            <td class="px-3 py-2 text-sm"><span class="font-medium">{{ $serviceItem->description }}</span>@if ($serviceLocation !== '')<span class="mt-1 block text-xs text-gray-500">{{ ui_phrase('Location') }}: {{ $serviceLocation }}</span>@endif</td>
                                            <td class="px-3 py-2 text-sm">{{ $serviceProvider ?: '-' }}<span class="mt-1 block text-xs text-gray-500">{{ $serviceLog?->confirmation_number ?: '-' }}</span></td>
                                            <td class="px-3 py-2 text-right text-sm">{{ (int) $serviceItem->qty }}</td>
                                            <td class="px-3 py-2 text-right text-sm"><x-ui.transaction-money :amount="(float) $serviceItem->unit_price" :quotation="$linkedBooking->quotation" /></td>
                                            <td class="px-3 py-2 text-right text-sm"><x-ui.transaction-money :amount="(float) $serviceItem->total" :quotation="$linkedBooking->quotation" /></td>
                                            <td class="px-3 py-2 text-sm"><x-ui.status-badge :status="(string) $serviceItem->status" size="xs" />@if ($serviceItem->voucher)<span class="mt-1 block text-xs text-gray-500">{{ ui_phrase('Voucher') }}: {{ ui_phrase((string) $serviceItem->voucher->status) }}</span>@endif</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <x-ui.empty-state class="mt-4" :title="ui_phrase('No booking services found.')" />
                    @endif
                    <div class="mt-4 flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700"><a href="{{ route('bookings.show', $linkedBooking) }}" class="btn-secondary">{{ ui_phrase('Open Booking Detail') }}</a></div>
                </div>
            </x-modal>
        @endif

        @if ($canRecordRefund ?? false)
            @php
                $refundCurrencyCode = strtoupper((string) ($payment->invoice?->booking?->quotation?->currency_code ?? 'IDR'));
                $refundCurrencySymbol = \App\Support\Currency::symbol($refundCurrencyCode, $payment->invoice?->booking?->quotation?->currency_symbol);
                $refundRate = \App\Support\Currency::snapshotRate($refundCurrencyCode, $payment->invoice?->booking?->quotation?->exchange_rate_to_idr);
            @endphp
            <x-ui.section-card id="payment-refund-form" :title="ui_phrase('Record Customer Refund')" :description="ui_phrase('Refunds are recorded as pending payments and must be confirmed. The original payment and invoice remain unchanged.')">
                <form method="POST" action="{{ route('payments.refunds.store', $payment) }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium">{{ ui_phrase('Refund Amount') }} *</label>
                        <x-money-input name="amount" :value="old('amount')" :currency="$refundCurrencyCode" :badge="$refundCurrencySymbol" min="0.01" step="0.01" required class="mt-1 app-input" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium">{{ ui_phrase('Refund Date') }} *</label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="mt-1 app-input" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">{{ ui_phrase('Method') }}</label>
                        <input type="text" name="method" value="{{ old('method') }}" class="mt-1 app-input">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">{{ ui_phrase('Reference Number') }}</label>
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="mt-1 app-input">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">{{ ui_phrase('Refund Proof') }}</label>
                        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf,.webp" class="mt-1 app-input">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium">{{ ui_phrase('Notes') }}</label>
                        <textarea name="notes" rows="3" class="mt-1 app-input">{{ old('notes') }}</textarea>
                    </div>
                    @error('amount')<p class="text-sm text-red-600 md:col-span-2">{{ $message }}</p>@enderror
                    @error('refund')<p class="text-sm text-red-600 md:col-span-2">{{ $message }}</p>@enderror
                    <div class="md:col-span-2">
                <p class="mb-3 text-xs text-gray-500">{{ ui_phrase('Refundable overpaid balance') }}: {{ \App\Support\Currency::formatValue((float) ($settlementSummary['refundable_amount'] ?? 0) / $refundRate, $refundCurrencyCode, $refundCurrencySymbol) }} {{ $refundCurrencyCode }}</p>
                        <button type="submit" class="btn-primary">{{ ui_phrase('Save Refund as Pending') }}</button>
                    </div>
                </form>
            </x-ui.section-card>
        @endif
    </div>
@endsection
