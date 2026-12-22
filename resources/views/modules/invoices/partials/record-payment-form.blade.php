@php
    $paymentCurrencyCode = strtoupper((string) ($sourceQuotation?->currency_code ?? 'IDR'));
    $paymentCurrencySymbol = \App\Support\Currency::symbol($paymentCurrencyCode, $sourceQuotation?->currency_symbol);
    $paymentCurrencyDecimals = \App\Support\Currency::decimalPlaces($paymentCurrencyCode);
    $paymentModalName = 'invoice-record-payment-' . $invoice->id;
@endphp

<x-modal
    name="{{ $paymentModalName }}"
    :show="$errors->any() && (string) old('invoice_id') === (string) $invoice->id"
    focusable
    maxWidth="2xl"
>
    <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
        <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Record Payment') }}</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('New payment records remain pending until confirmed by an authorized user.') }}</p>
            </div>
            <button
                type="button"
                class="btn-ghost"
                x-on:click="$dispatch('close-modal', '{{ $paymentModalName }}')"
            >
                {{ ui_phrase('Close') }}
            </button>
        </div>

        <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="invoice-payment-type" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Type') }}</label>
                    <select id="invoice-payment-type" name="payment_type" class="mt-1 app-input" required>
                        @foreach (\App\Models\Payment::TYPE_OPTIONS as $type)
                            <option value="{{ $type }}" @selected(old('payment_type', 'full_payment') === $type)>{{ ui_phrase($type) }}</option>
                        @endforeach
                    </select>
                    @error('payment_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="invoice-payment-date" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Payment Date') }}</label>
                    <input id="invoice-payment-date" type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}" class="mt-1 app-input" required>
                    @error('payment_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="invoice-payment-amount" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Amount') }}</label>
                    <x-money-input id="invoice-payment-amount" name="amount" :value="old('amount')" :currency="$paymentCurrencyCode" :badge="$paymentCurrencySymbol" :min="1 / (10 ** $paymentCurrencyDecimals)" required class="mt-1 app-input" />
                    @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="invoice-payment-method" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Method') }}</label>
                    <input id="invoice-payment-method" type="text" name="method" value="{{ old('method') }}" class="mt-1 app-input" placeholder="{{ ui_phrase('Ex: Bank Transfer') }}">
                    @error('method')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="invoice-payment-reference" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Reference Number') }}</label>
                    <input id="invoice-payment-reference" type="text" name="reference_number" value="{{ old('reference_number') }}" class="mt-1 app-input">
                    @error('reference_number')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="invoice-payment-proof" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Payment Proof') }}</label>
                    <input id="invoice-payment-proof" type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf,.webp" class="mt-1 app-input">
                    @error('proof_file')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="invoice-payment-notes" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Notes') }}</label>
                    <textarea id="invoice-payment-notes" name="notes" rows="3" class="mt-1 app-input">{{ old('notes') }}</textarea>
                    @error('notes')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
            <input type="hidden" name="currency_code" value="{{ $paymentCurrencyCode }}">

            @error('payment')
                <p class="text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', '{{ $paymentModalName }}')">
                    {{ ui_phrase('Cancel') }}
                </button>
                <button type="submit" class="btn-primary">{{ ui_phrase('Save Payment') }}</button>
            </div>
        </form>
    </div>
</x-modal>
