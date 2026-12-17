@php
    $paymentCurrencyCode = strtoupper((string) ($sourceQuotation?->currency_code ?? 'IDR'));
    $paymentCurrencySymbol = \App\Support\Currency::symbol($paymentCurrencyCode, $sourceQuotation?->currency_symbol);
    $paymentCurrencyDecimals = \App\Support\Currency::decimalPlaces($paymentCurrencyCode);
@endphp
<x-ui.section-card id="invoice-payment-form" :title="ui_phrase('Record Payment')" :description="ui_phrase('New payment records remain pending until confirmed by an authorized user.')">
    <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="block text-sm font-medium">{{ ui_phrase('Payment Type') }} *</label>
                <select name="payment_type" class="mt-1 app-input" required>
                    @foreach(\App\Models\Payment::TYPE_OPTIONS as $type)
                        <option value="{{ $type }}" @selected(old('payment_type', 'full_payment') === $type)>{{ ui_phrase($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">{{ ui_phrase('Payment Date') }} *</label>
                <input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="mt-1 app-input" required>
            </div>
            <div>
                <label class="block text-sm font-medium">{{ ui_phrase('Amount') }} *</label>
                <x-money-input name="amount" :value="old('amount')" :currency="$paymentCurrencyCode" :badge="$paymentCurrencySymbol" :min="1 / (10 ** $paymentCurrencyDecimals)" required class="mt-1 app-input" />
            </div>
            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
            <input type="hidden" name="currency_code" value="{{ $paymentCurrencyCode }}">
            <div>
                <label class="block text-sm font-medium">{{ ui_phrase('Method') }}</label>
                <input type="text" name="method" value="{{ old('method') }}" class="mt-1 app-input">
            </div>
            <div>
                <label class="block text-sm font-medium">{{ ui_phrase('Reference Number') }}</label>
                <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="mt-1 app-input">
            </div>
            <div>
                <label class="block text-sm font-medium">{{ ui_phrase('Payment Proof') }}</label>
                <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf,.webp" class="mt-1 app-input">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium">{{ ui_phrase('Notes') }}</label>
                <textarea name="notes" rows="3" class="mt-1 app-input">{{ old('notes') }}</textarea>
            </div>
        </div>
        @error('payment')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <button type="submit" class="btn-primary">{{ ui_phrase('Save Payment') }}</button>
    </form>
</x-ui.section-card>
