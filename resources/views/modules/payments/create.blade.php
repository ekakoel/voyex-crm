@extends('layouts.master')

@section('page_title', ui_phrase('Record Payment'))
@section('page_subtitle', ui_phrase('Create a payment record for an invoice.'))

@section('content')
    @php
        $bookingsModuleEnabled = \App\Services\ModuleService::isEnabledStatic('bookings');
        $selectedInvoice = $invoice;
        if (! $selectedInvoice && old('invoice_id')) {
            $selectedInvoice = $invoices->firstWhere('id', (int) old('invoice_id'));
        }
        $hasAvailableInvoices = $invoices->isNotEmpty();
        $paymentCurrencyCode = strtoupper((string) ($selectedInvoice?->booking?->quotation?->currency_code ?? 'IDR'));
        $paymentCurrencySymbol = \App\Support\Currency::symbol($paymentCurrencyCode, $selectedInvoice?->booking?->quotation?->currency_symbol);
        $paymentExchangeRate = $paymentCurrencyCode === 'IDR' ? 1 : \App\Support\Currency::snapshotRate($paymentCurrencyCode, $selectedInvoice?->booking?->quotation?->exchange_rate_to_idr);
        $paymentCurrencyDecimals = \App\Support\Currency::decimalPlaces($paymentCurrencyCode);
        $formatInvoiceCurrencyAmount = static fn ($amount) => \App\Support\Currency::formatValue(
            (float) $amount / $paymentExchangeRate,
            $paymentCurrencyCode,
            $paymentCurrencySymbol
        );
    @endphp

    <div class="space-y-6 module-page module-page--payments">
        <x-ui.page-header :title="ui_phrase('Record Payment')" :subtitle="ui_phrase('Capture payment data with invoice balance reference.')">
            <x-slot:actions>
                <a href="{{ route('payments.index') }}" class="btn-ghost">{{ ui_phrase('Back') }}</a>
            </x-slot:actions>
        </x-ui.page-header>

        @if ($selectedInvoice)
            <x-ui.section-card :title="ui_phrase('Invoice Summary')">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-3 text-sm">
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Invoice') }}</p><p id="payment-summary-invoice">{{ $selectedInvoice->invoice_number }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Total') }}</p><p id="payment-summary-total">{{ $formatInvoiceCurrencyAmount($selectedInvoice->total_amount ?? 0) }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Paid') }}</p><p id="payment-summary-paid">{{ $formatInvoiceCurrencyAmount($selectedInvoice->paid_amount ?? 0) }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Balance') }}</p><p id="payment-summary-balance">{{ $formatInvoiceCurrencyAmount($selectedInvoice->balance_amount ?? 0) }}</p></div>
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Exchange Rate') }}</p><p id="payment-summary-exchange-rate">{{ $paymentCurrencySymbol }} {{ $paymentCurrencyCode }} @if ($paymentCurrencyCode !== 'IDR') · 1 {{ $paymentCurrencyCode }} = IDR {{ \App\Support\Currency::formatRate($paymentExchangeRate) }} @endif</p></div>
                    @if ($bookingsModuleEnabled)
                        <div><p class="text-xs text-gray-500">{{ ui_phrase('Booking') }}</p><p id="payment-summary-booking">{{ $selectedInvoice->booking?->booking_number ?? '-' }}</p></div>
                    @endif
                    <div><p class="text-xs text-gray-500">{{ ui_phrase('Customer') }}</p><p id="payment-summary-customer">{{ $selectedInvoice->booking?->quotation?->inquiry?->customer?->name ?? '-' }}</p></div>
                </div>
            </x-ui.section-card>
        @endif

        @unless ($hasAvailableInvoices)
            <x-ui.section-card :title="ui_phrase('No invoices available')">
                <x-ui.empty-state :title="ui_phrase('You do not have any invoices available for payment.')" :description="ui_phrase('Only invoices created by your account can be selected here. Ask the invoice creator to record a payment if the invoice belongs to another user.')" />
            </x-ui.section-card>
        @endunless

        <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-ui.section-card :title="ui_phrase('Payment Form')">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Invoice') }} *</label>
                        <select id="payment-invoice-select" name="invoice_id" class="mt-1 app-input" required @disabled(! $hasAvailableInvoices)>
                            <option value="">{{ ui_phrase('Select invoice') }}</option>
                            @foreach($invoices as $row)
                            <option value="{{ $row->id }}" data-currency="{{ strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')) }}" data-symbol="{{ \App\Support\Currency::symbol(strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')), $row->booking?->quotation?->currency_symbol) }}" data-rate="{{ strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')) === 'IDR' ? 1 : \App\Support\Currency::snapshotRate(strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')), $row->booking?->quotation?->exchange_rate_to_idr) }}" data-decimals="{{ \App\Support\Currency::decimalPlaces((string) ($row->booking?->quotation?->currency_code ?? 'IDR')) }}" data-total="{{ (float) ($row->total_amount ?? 0) }}" data-paid="{{ (float) ($row->paid_amount ?? 0) }}" data-balance="{{ (float) ($row->balance_amount ?? 0) }}" data-invoice-number="{{ $row->invoice_number }}" data-booking-number="{{ $row->booking?->booking_number ?? '-' }}" data-customer-name="{{ $row->booking?->quotation?->inquiry?->customer?->name ?? '-' }}" @selected((string) old('invoice_id', $invoice?->id) === (string) $row->id)>
                                    {{ $row->invoice_number }}
                                    | {{ ui_phrase('Order Number') }}: {{ $row->booking?->quotation?->order_number ?? '-' }}
                                    @if ($bookingsModuleEnabled)
                                        | {{ $row->booking?->booking_number ?? '-' }}
                                    @endif
                                    | {{ ui_phrase('Balance') }}: {{ \App\Support\Currency::formatValue((float) ($row->balance_amount ?? 0) / \App\Support\Currency::snapshotRate(strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')), $row->booking?->quotation?->exchange_rate_to_idr), strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')), trim((string) ($row->booking?->quotation?->currency_symbol ?? '')) ?: null) }} {{ strtoupper((string) ($row->booking?->quotation?->currency_code ?? 'IDR')) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Payment Type') }} *</label>
                        <select name="payment_type" class="mt-1 app-input" required @disabled(! $hasAvailableInvoices)>
                            @foreach(\App\Models\Payment::TYPE_OPTIONS as $type)
                                <option value="{{ $type }}" @selected(old('payment_type', 'full_payment') === $type)>{{ ui_phrase($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Payment Date') }} *</label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="mt-1 app-input" required @disabled(! $hasAvailableInvoices)>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Amount') }} *</label>
                            <x-money-input id="payment-amount" name="amount" :value="old('amount')" :currency="$paymentCurrencyCode" :badge="$paymentCurrencySymbol" :min="1 / (10 ** $paymentCurrencyDecimals)" required :disabled="! $hasAvailableInvoices" class="mt-1 app-input" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Currency') }} *</label>
                        <input id="payment-currency-code" type="text" name="currency_code" value="{{ old('currency_code', $paymentCurrencyCode) }}" class="mt-1 app-input" readonly required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Method') }}</label>
                        <input type="text" name="method" value="{{ old('method') }}" class="mt-1 app-input" @disabled(! $hasAvailableInvoices)>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Reference Number') }}</label>
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="mt-1 app-input" @disabled(! $hasAvailableInvoices)>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Status') }}</label>
                        <select name="status" class="mt-1 app-input" @disabled(! $hasAvailableInvoices)>
                            @foreach(\App\Models\Payment::STATUS_OPTIONS as $status)
                                <option value="{{ $status }}" @selected(old('status', 'pending') === $status)>{{ ui_phrase($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Payment Proof') }}</label>
                        <input type="file" name="proof_file" class="mt-1 app-input" @disabled(! $hasAvailableInvoices)>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Notes') }}</label>
                        <textarea name="notes" rows="4" class="mt-1 app-input" @disabled(! $hasAvailableInvoices)>{{ old('notes') }}</textarea>
                    </div>
                </div>
            </x-ui.section-card>

            <x-ui.action-panel>
                <button type="submit" class="btn-primary" @disabled(! $hasAvailableInvoices)>{{ ui_phrase('Save') }}</button>
                <a href="{{ route('payments.index') }}" class="btn-secondary">{{ ui_phrase('Cancel') }}</a>
            </x-ui.action-panel>
        </form>
    </div>
@endsection
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const invoiceSelect = document.getElementById('payment-invoice-select');
        const currencyInput = document.getElementById('payment-currency-code');
        const amountInput = document.getElementById('payment-amount');
        const amountBadge = amountInput?.parentElement?.querySelector('[data-money-badge]');
        if (!invoiceSelect || !currencyInput || !amountInput) return;

        const formatInvoiceAmount = (value, currency, symbol, rate, decimals = 0) => {
            const safeRate = Number(rate);
            if (!Number.isFinite(safeRate) || safeRate <= 0) return '-';
            const precision = Math.max(0, Number(decimals) || 0);
            const locale = String(currency).toUpperCase() === 'IDR' ? 'id-ID' : 'en-US';
            const formatted = new Intl.NumberFormat(locale, {
                minimumFractionDigits: precision,
                maximumFractionDigits: precision
            }).format((Number(value) || 0) / safeRate);
            return `${symbol} ${formatted}`;
        };

        const syncInvoiceCurrency = (clearAmount = false) => {
            const option = invoiceSelect.selectedOptions[0];
            if (!option || !option.value) {
                currencyInput.value = 'IDR';
                amountInput.dataset.moneyCurrency = 'IDR';
                amountInput.step = '1';
                amountInput.min = '1';
                amountInput.dataset.moneyBadgeDefault = 'Rp';
                if (amountBadge) {
                    amountBadge.textContent = 'Rp';
                    amountBadge.dataset.moneyBadgeDefault = 'Rp';
                }
                if (clearAmount) {
                    amountInput.value = '';
                    amountInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
                ['invoice', 'total', 'paid', 'balance', 'exchange-rate', 'booking', 'customer'].forEach((key) => {
                    const node = document.getElementById(`payment-summary-${key}`);
                    if (node) node.textContent = '-';
                });
                return;
            }
            const currency = String(option.dataset.currency || 'IDR').toUpperCase();
            const symbol = option.dataset.symbol || currency;
            const rate = Number(option.dataset.rate);
            const decimals = Math.max(0, Number(option.dataset.decimals) || 0);
            const amountStep = (1 / (10 ** decimals)).toFixed(decimals);
            amountInput.step = amountStep;
            amountInput.min = amountStep;

            currencyInput.value = currency;
            amountInput.dataset.moneyCurrency = currency;
            amountInput.dataset.moneyBadgeDefault = symbol;
            if (amountBadge) {
                amountBadge.textContent = symbol;
                amountBadge.dataset.moneyBadgeDefault = symbol;
            }
            if (clearAmount) {
                amountInput.value = '';
                amountInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            const summaryValues = {
                invoice: option.dataset.invoiceNumber || '-',
                total: formatInvoiceAmount(option.dataset.total, currency, symbol, rate, option.dataset.decimals),
                paid: formatInvoiceAmount(option.dataset.paid, currency, symbol, rate, option.dataset.decimals),
                balance: formatInvoiceAmount(option.dataset.balance, currency, symbol, rate, option.dataset.decimals),
                'exchange-rate': currency === 'IDR'
                    ? `${symbol} ${currency}`
                    : `${symbol} ${currency} · 1 ${currency} = IDR ${new Intl.NumberFormat('en-US', { maximumFractionDigits: 8 }).format(rate)}`,
                booking: option.dataset.bookingNumber || '-',
                customer: option.dataset.customerName || '-'
            };
            Object.entries(summaryValues).forEach(([key, value]) => {
                const node = document.getElementById(`payment-summary-${key}`);
                if (node) node.textContent = value;
            });
        };
        invoiceSelect.addEventListener('change', () => syncInvoiceCurrency(true));
        syncInvoiceCurrency(false);
    });
</script>
@endpush

