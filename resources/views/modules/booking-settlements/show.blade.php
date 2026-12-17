@extends('layouts.master')

@section('page_title', ui_phrase('Settlement Review'))
@section('page_subtitle', ui_phrase('Review settlement gate before closing booking.'))

@section('page_actions')
    <a href="{{ route('bookings.show', $booking) }}" class="btn-ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>{{ ui_phrase('Back to Booking') }}</span></a>
@endsection

@section('content')
    <div class="space-y-6 module-page">
        @php
            $settlementCurrencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
            $settlementCurrencySymbol = \App\Support\Currency::symbol($settlementCurrencyCode, $booking->quotation?->currency_symbol);
            $settlementExchangeRate = $settlementCurrencyCode === 'IDR' ? 1 : \App\Support\Currency::snapshotRate($settlementCurrencyCode, $booking->quotation?->exchange_rate_to_idr);
            $canMutateSettlement = ! $booking->isLockedForChanges();
        @endphp
        <section class="app-card overflow-hidden">
            <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700"><h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Booking Summary') }}</h3></header>
            <div class="p-4"><div class="grid grid-cols-1 gap-4 sm:grid-cols-5">
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Booking No') }}</p><p>{{ $booking->booking_number }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Status') }}</p><p><x-status-badge :status="(string) ($booking->status ?? 'confirmed')" size="xs" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Settlement Status') }}</p><p><x-status-badge :status="(string) ($settlement?->status ?? 'pending_review')" size="xs" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Quotation Currency') }}</p><p>{{ $settlementCurrencySymbol }} {{ $settlementCurrencyCode }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Exchange Rate') }}</p><p>1 {{ $settlementCurrencyCode }} = IDR {{ rtrim(rtrim(number_format($settlementExchangeRate, 8, '.', ','), '0'), '.') }}</p></div>
            </div>
        </div>
        </section>

        <section class="app-card overflow-hidden">
            <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Settlement Checklist') }}</h3>
            </header>
            <div class="space-y-4 p-4">
            @php
                $checks = [
                    'Service Completed' => !in_array('service_not_completed', $blockers, true),
                    'All Services Reconciled' => !in_array('services_unreconciled', $blockers, true),
                    'Final Invoice Generated' => !in_array('final_invoice_missing', $blockers, true),
                    'Quotation Eligible' => !in_array('quotation_missing_or_ineligible', $blockers, true),
                    'Inquiry Eligible' => !in_array('inquiry_missing_or_ineligible', $blockers, true),
                    'Invoice Balance Clear' => !in_array('outstanding_balance', $blockers, true),
                    'Pending Payment Clear' => !in_array('pending_payment', $blockers, true),
                    'Pending Adjustment Clear' => !in_array('pending_adjustment', $blockers, true),
                    'Overpayment Resolved' => !in_array('overpayment_unresolved', $blockers, true),
                ];
            @endphp
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach($checks as $label => $passed)
                    <div class="rounded border p-3 {{ $passed ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700' }}">
                        <p class="text-xs font-semibold uppercase">{{ ui_phrase($label) }}</p>
                        <p class="text-sm">{{ $passed ? ui_phrase('PASS') : ui_phrase('BLOCKED') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-5">
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Total Invoice') }}</p><p><x-ui.money :amount="(float) ($summary['total_invoice_amount'] ?? 0)" currency="IDR" :target-currency="strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'))" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="\App\Support\Currency::snapshotRate(strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')), $booking->quotation?->exchange_rate_to_idr)" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Credits') }}</p><p>{{ \App\Support\Currency::formatValue((float) ($summary['total_credit_amount'] ?? 0) / $settlementExchangeRate, $settlementCurrencyCode, $settlementCurrencySymbol) }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Total Paid') }}</p><p><x-ui.money :amount="(float) ($summary['total_paid_amount'] ?? 0)" currency="IDR" :target-currency="strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'))" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="\App\Support\Currency::snapshotRate(strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')), $booking->quotation?->exchange_rate_to_idr)" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Outstanding') }}</p><p><x-ui.money :amount="(float) ($summary['outstanding_amount'] ?? 0)" currency="IDR" :target-currency="strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'))" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="\App\Support\Currency::snapshotRate(strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')), $booking->quotation?->exchange_rate_to_idr)" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Overpaid') }}</p><p><x-ui.money :amount="(float) ($summary['overpaid_amount'] ?? 0)" currency="IDR" :target-currency="strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'))" :target-symbol="$booking->quotation?->currency_symbol" :exchange-rate="\App\Support\Currency::snapshotRate(strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')), $booking->quotation?->exchange_rate_to_idr)" /></p></div>
            </div>

            @if($blockers !== [])
                <div class="rounded border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                    <p class="font-semibold">{{ ui_phrase('Complete these items before closing:') }}</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach($blockers as $blocker)
                            <li>{{ ui_phrase(match ($blocker) {
                                'service_not_completed' => 'Services have not been marked completed.',
                                'services_unreconciled' => 'One or more services still need a used / not used decision.',
                                'final_invoice_missing' => 'Final invoice has not been generated.',
                                'quotation_missing_or_ineligible' => 'Linked quotation is missing or has not reached an eligible status.',
                                'inquiry_missing_or_ineligible' => 'Linked inquiry is missing or has not reached an eligible status.',
                                'outstanding_balance' => 'Invoice still has an outstanding balance.',
                                'pending_payment' => 'One or more payments are awaiting confirmation.',
                                'pending_adjustment' => 'One or more booking adjustments are still pending.',
                                'overpayment_unresolved' => 'Overpayment or refund still needs to be resolved.',
                                default => str_replace('_', ' ', ucfirst($blocker)),
                            }) }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($canMutateSettlement)
                @can('booking_settlements.review')
                    <form method="POST" action="{{ route('bookings.settlement.review', $booking) }}" class="space-y-2">
                        @csrf
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Settlement Notes') }}</label>
                        <textarea name="settlement_notes" rows="3" class="app-input">{{ old('settlement_notes', (string) ($settlement?->settlement_notes ?? '')) }}</textarea>
                        <button type="submit" class="btn-secondary">{{ ui_phrase('Review / Recalculate') }}</button>
                    </form>
                @endcan

                <footer class="flex flex-wrap gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                    @can('booking_settlements.mark_settled')
                        @if ($blockers === [] && (string) ($settlement?->status ?? '') !== 'settled')
                            <form method="POST" action="{{ route('bookings.settlement.mark-settled', $booking) }}">
                                @csrf
                                <button type="submit" class="btn-primary">{{ ui_phrase('Mark Settled') }}</button>
                            </form>
                        @endif
                    @endcan
                    @can('booking_settlements.close_booking')
                        @if ((string) ($settlement?->status ?? '') === 'settled' && $blockers === [])
                            <form method="POST" action="{{ route('bookings.settlement.close', $booking) }}">
                                @csrf
                                <button type="submit" class="btn-danger">{{ ui_phrase('Close Booking') }}</button>
                            </form>
                        @endif
                    @endcan
                </footer>
            @else
                <x-ui.lock-alert :title="ui_phrase('Booking is final and cannot be edited.')" :message="ui_phrase('This booking is read-only because it has reached a terminal status.')" type="warning" />
            @endif
            </div>
        </section>
    </div>
@endsection
