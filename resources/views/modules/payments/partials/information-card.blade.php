@php
    $detailQuotation = $quotation ?? $payment->invoice?->booking?->quotation;
    $detailInvoice = $invoice ?? $payment->invoice;
    $detailBooking = $detailInvoice?->booking;
    $detailCurrencyCode = strtoupper(trim((string) ($detailQuotation?->currency_code ?? 'IDR'))) ?: 'IDR';
    $detailStorageCurrencyCode = strtoupper(trim((string) ($payment->currency_code ?? 'IDR'))) ?: 'IDR';
    $detailAmountIdr = \App\Support\Currency::resolvePaymentAmountIdr(
        $payment->amount_idr,
        (float) ($payment->amount ?? 0),
        $detailStorageCurrencyCode,
        $payment->exchange_rate_to_idr,
        $detailCurrencyCode,
        $detailQuotation?->exchange_rate_to_idr,
    );
    $detailExchangeRate = \App\Support\Currency::snapshotRate(
        $detailCurrencyCode,
        $detailQuotation?->exchange_rate_to_idr,
    );
    $detailProofUrl = $payment->proof_path ? route('payments.proof', $payment) : null;
    $detailProofExists =
        $payment->proof_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($payment->proof_path);
    $detailProofIsImage =
        $payment->proof_path &&
        in_array(
            strtolower(pathinfo($payment->proof_path, PATHINFO_EXTENSION)),
            ['jpg', 'jpeg', 'png', 'webp', 'gif'],
            true,
        );
    $detailBookingsModuleEnabled = $bookingsModuleEnabled ?? \App\Services\ModuleService::isEnabledStatic('bookings');
@endphp

<x-ui.section-card :title="ui_phrase('Payment Information')">
    <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-2">
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Payment Number') }}</p>
            <p class="font-medium">{{ $payment->payment_number }}</p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Status') }}</p>
            <p><x-ui.status-badge :status="(string) $payment->status" size="xs" /></p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Type') }}</p>
            <p>{{ ui_phrase((string) $payment->payment_type) }}</p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Payment Date') }}</p>
            <p><x-ui.date-display :date="$payment->payment_date" format="Y-m-d" /></p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Amount') }}</p>
            <p><x-ui.transaction-money class="flex-start" :amount="$detailAmountIdr" :quotation="$detailQuotation" dual /></p>
        </div>
        @if ($detailCurrencyCode !== 'IDR')
            <div class="my-2">
                <p class="text-xs text-gray-500">{{ ui_phrase('Exchange Rate') }}</p>
                <p>1 {{ $detailCurrencyCode }} = IDR {{ \App\Support\Currency::formatRate($detailExchangeRate) }}</p>
            </div>
        @endif
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Method') }}</p>
            <p>{{ $payment->method ?: '-' }}</p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Reference Number') }}</p>
            <p class="break-words">{{ $payment->reference_number ?: '-' }}</p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Invoice') }}</p>
            <p>{{ $detailInvoice?->invoice_number ?? '-' }}</p>
        </div>
        @if ($detailBookingsModuleEnabled)
            <div class="my-2">
                <p class="text-xs text-gray-500">{{ ui_phrase('Booking') }}</p>
                <p>{{ $detailBooking?->booking_number ?? '-' }}</p>
            </div>
        @endif
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Customer') }}</p>
            <p>{{ $detailBooking?->quotation?->inquiry?->customer?->name ?? '-' }}</p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Confirmed At') }}</p>
            <p><x-local-time :value="$payment->confirmed_at" /></p>
        </div>
        <div class="my-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Rejected At') }}</p>
            <p><x-local-time :value="$payment->rejected_at" /></p>
        </div>
        <div class="md:col-span-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Notes') }}</p>
            <p class="whitespace-pre-line break-words">{{ $payment->notes ?: '-' }}</p>
        </div>
        <div class="md:col-span-2">
            <p class="text-xs text-gray-500">{{ ui_phrase('Rejection Reason') }}</p>
            <p class="whitespace-pre-line break-words">{{ $payment->rejection_reason ?: '-' }}</p>
        </div>
    </div>
    @if ($detailProofExists)
        <div class="mt-4 border-t border-gray-100 pt-4 text-sm dark:border-gray-700">
            <p class="text-xs text-gray-500">{{ ui_phrase('Payment Proof') }}</p>
            @if ($detailProofIsImage)
                <a href="{{ $detailProofUrl }}" target="_blank" rel="noopener noreferrer"
                    class="mt-2 inline-flex overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
                    <img loading="lazy" src="{{ $detailProofUrl }}" alt="{{ ui_phrase('Payment proof') }}"
                        class="max-h-44 max-w-full object-contain">
                </a>
            @else
                <a href="{{ $detailProofUrl }}" target="_blank" rel="noopener noreferrer"
                    class="mt-2 inline-flex text-primary-600 hover:underline">{{ ui_phrase('View payment proof') }}</a>
            @endif
        </div>
    @endif
</x-ui.section-card>
