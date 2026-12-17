@extends('layouts.master')

@section('page_title', ui_phrase('Booking Adjustment Detail'))
@section('content')
@php
    $descriptionText = trim(preg_replace('/\\s+/u', ' ', strip_tags(html_entity_decode((string) $adjustment->description, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    $reasonText = trim(preg_replace('/\\s+/u', ' ', strip_tags(html_entity_decode((string) $adjustment->reason, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    $adjustmentQuoteCurrency = strtoupper((string) ($adjustment->booking?->quotation?->currency_code ?? data_get($adjustment->metadata, 'quotation_currency_code') ?? 'IDR')) ?: 'IDR';
    $adjustmentQuoteRate = \App\Support\Currency::snapshotRate(
        $adjustmentQuoteCurrency,
        data_get($adjustment->metadata, 'quotation_exchange_rate_to_idr')
            ?? $adjustment->booking?->quotation?->exchange_rate_to_idr
    );
    $adjustmentStorageCurrency = strtoupper((string) data_get($adjustment->metadata, 'amount_storage_currency', $adjustment->currency_code ?? 'IDR')) ?: 'IDR';
    $adjustmentAmount = (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0);
@endphp
<div class="module-page space-y-4">
    <div class="module-card p-6 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">{{ $adjustment->adjustment_number }}</h2>
            <x-status-badge :status="(string) $adjustment->status" />
        </div>
        <p class="text-sm text-gray-600">{{ $adjustment->title }}</p>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div><span class="text-xs text-gray-500">{{ ui_phrase('Type') }}</span><p>{{ ui_phrase($adjustment->adjustment_type) }}</p></div>
            <div><span class="text-xs text-gray-500">{{ ui_phrase('Impact Type') }}</span><p>{{ ui_phrase($adjustment->impact_type) }}</p></div>
            @if (data_get($adjustment->metadata, 'day_number') || data_get($adjustment->metadata, 'service_date'))
                <div><span class="text-xs text-gray-500">{{ ui_phrase('Booking Day') }}</span><p>{{ data_get($adjustment->metadata, 'day_number') ? ui_phrase('Day :day', ['day' => (int) data_get($adjustment->metadata, 'day_number')]) : '-' }}</p></div>
                <div><span class="text-xs text-gray-500">{{ ui_phrase('Service Date') }}</span><p>{{ data_get($adjustment->metadata, 'service_date') ? \\App\\Support\\DateTimeDisplay::date(data_get($adjustment->metadata, 'service_date')) : '-' }}</p></div>
            @endif
            <div>
                <span class="text-xs text-gray-500">{{ ui_phrase('Amount') }}</span>
                <p>
                    @if ($adjustmentStorageCurrency === 'IDR')
                        <x-ui.money :amount="$adjustmentAmount" currency="IDR" :target-currency="$adjustmentQuoteCurrency" :target-symbol="$adjustment->booking?->quotation?->currency_symbol" :exchange-rate="$adjustmentQuoteRate" />
                    @else
                        <x-money :amount="$adjustmentAmount" :currency="$adjustmentStorageCurrency" :target-currency="$adjustmentStorageCurrency" :exchange-rate="1" />
                    @endif
                </p>
            </div>
            <div><span class="text-xs text-gray-500">{{ ui_phrase('Booking') }}</span><p><a class="text-primary-600" href="{{ route('bookings.show', $adjustment->booking) }}">{{ $adjustment->booking->booking_number ?? '-' }}</a></p></div>
            <div>
                <span class="text-xs text-gray-500">{{ ui_phrase('Quotation Currency') }}</span>
                <p>{{ trim((string) ($adjustment->booking?->quotation?->currency_symbol ?? '')) ?: strtoupper((string) ($adjustment->booking?->quotation?->currency_code ?? 'IDR')) }} {{ strtoupper((string) ($adjustment->booking?->quotation?->currency_code ?? 'IDR')) }}</p>
            </div>
            <div>
                <span class="text-xs text-gray-500">{{ ui_phrase('Exchange Rate') }}</span>
                <p>1 {{ $adjustmentQuoteCurrency }} = IDR {{ rtrim(rtrim(number_format($adjustmentQuoteRate, 8, '.', ','), '0'), '.') }}</p>
            </div>
        </div>
        @if ($descriptionText !== '')
            <div><span class="text-xs text-gray-500">{{ ui_phrase('Description') }}</span><p class="whitespace-pre-line">{{ $descriptionText }}</p></div>
        @endif
        @if ($reasonText !== '')
            <div><span class="text-xs text-gray-500">{{ ui_phrase('Reason') }}</span><p class="whitespace-pre-line">{{ $reasonText }}</p></div>
        @endif
        @if ($adjustment->generatedInvoice)
            <div><span class="text-xs text-gray-500">{{ ui_phrase('Generated Invoice') }}</span><p><a class="text-primary-600" href="{{ route('invoices.show', $adjustment->generatedInvoice) }}">{{ $adjustment->generatedInvoice->invoice_number }}</a></p></div>
        @endif

        <div class="flex flex-wrap gap-2 pt-2 border-t">
            @if ($adjustment->isApplied())
                <span class="text-sm text-green-700">{{ ui_phrase('Adjustment applied to booking') }}</span>
            @endif
        </div>
    </div>
</div>
@endsection
