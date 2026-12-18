@php
    $bookingExtraCharges = ($booking->adjustments ?? collect())->filter(
        fn ($adjustment) => (string) $adjustment->type === 'extra_charge'
            && data_get($adjustment->metadata, 'source') === 'booking_extras'
    );
    $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')) ?: 'IDR';
    $currencySymbol = \App\Support\Currency::symbol($currencyCode, $booking->quotation?->currency_symbol);
    $exchangeRate = \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);
    $currencyDecimals = \App\Support\Currency::decimalPlaces($currencyCode);
    $minimumUnit = 1 / (10 ** $currencyDecimals);
@endphp

<section id="booking-additional-charges-workspace" class="app-card overflow-hidden">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
        <div>
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Additional Services & Charges') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Additional services and charges are informational billable items. They do not require vendor booking, confirmation, vouchers, or operational management.') }}</p>
        </div>
        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $bookingExtraCharges->count() }} {{ ui_phrase('Booking Extras charges') }}</span>
    </header>
    <div class="p-4">
        @include('modules.bookings.partials._additional-charges-table', ['booking' => $booking])
    </div>
</section>

@foreach ($bookingExtraCharges as $adjustment)
    @php
        $qty = max(1, (int) data_get($adjustment->metadata, 'quantity', 1));
        $day = (int) data_get($adjustment->metadata, 'day_number', 0);
        $unitPrice = (float) data_get($adjustment->metadata, 'unit_price_idr', (float) ($adjustment->calculated_amount ?? $adjustment->amount) / $qty) / $exchangeRate;
        $includedProformaId = (int) data_get($adjustment->metadata, 'included_in_proforma_id', 0);
        $includedProforma = $includedProformaId > 0
            ? ($booking->invoices ?? collect())->firstWhere('id', $includedProformaId)
            : null;
        $canManageCharge = in_array((string) $adjustment->status, ['approved', 'applied'], true)
            && (! $adjustment->generatedInvoice || ($adjustment->generatedInvoice->isEditable() && ! $adjustment->generatedInvoice->hasActivePayments()))
            && (! $includedProforma || ($includedProforma->isEditable() && ! $includedProforma->hasActivePayments()));
    @endphp

    @if ($canManageCharge)
        <x-modal name="edit-booking-extra-charge-{{ $adjustment->id }}" focusable maxWidth="2xl">
            <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Edit Additional Charge') }}</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $adjustment->title }}</p>
                    </div>
                    <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form method="POST" action="{{ route('bookings.extras.charges.update', [$booking, $adjustment]) }}" class="mt-4 space-y-4" data-booking-extra-ajax data-modal="edit-booking-extra-charge-{{ $adjustment->id }}">
                    @csrf
                    @method('PATCH')
                    <div>
                        <x-input-label for="extra-charge-description-{{ $adjustment->id }}" :value="ui_phrase('Description')" />
                        <input id="extra-charge-description-{{ $adjustment->id }}" name="description" class="app-input" maxlength="255" value="{{ $adjustment->title }}" required>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-input-label for="extra-charge-day-{{ $adjustment->id }}" :value="ui_phrase('Booking Day')" />
                            <select id="extra-charge-day-{{ $adjustment->id }}" name="day_number" class="app-input" required>
                                @foreach ($serviceDayOptions as $dayNumber => $serviceDayDate)
                                    @if ($serviceDayDate)
                                        <option value="{{ $dayNumber }}" @selected((int) $day === (int) $dayNumber)>{{ ui_phrase('Day :day', ['day' => $dayNumber]) }} — {{ $serviceDayDate }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="extra-charge-qty-{{ $adjustment->id }}" :value="ui_phrase('Quantity')" />
                            <input id="extra-charge-qty-{{ $adjustment->id }}" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ $qty }}" required>
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="extra-charge-unit-price-{{ $adjustment->id }}" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" />
                            <x-money-input id="extra-charge-unit-price-{{ $adjustment->id }}" name="unit_price" :value="$unitPrice" :currency="$currencyCode" :badge="$currencySymbol" :min="$minimumUnit" required />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="extra-charge-reason-{{ $adjustment->id }}" :value="ui_phrase('Reason')" />
                            <textarea id="extra-charge-reason-{{ $adjustment->id }}" name="reason" rows="2" class="app-input">{{ $adjustment->reason }}</textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                        <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'edit-booking-extra-charge-{{ $adjustment->id }}')">{{ ui_phrase('Close') }}</button>
                        <button type="submit" class="btn-primary">{{ ui_phrase('Save Changes') }}</button>
                    </div>
                </form>
            </div>
        </x-modal>

        <x-modal name="cancel-booking-extra-charge-{{ $adjustment->id }}" focusable maxWidth="lg">
            <div class="space-y-4 bg-white p-4 dark:bg-gray-900 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Cancel Additional Charge') }}</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $adjustment->title }}</p>
                    </div>
                    <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'cancel-booking-extra-charge-{{ $adjustment->id }}')"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form method="POST" action="{{ route('bookings.extras.charges.cancel', [$booking, $adjustment]) }}" class="space-y-4" data-booking-extra-ajax data-modal="cancel-booking-extra-charge-{{ $adjustment->id }}">
                    @csrf
                    <div>
                        <x-input-label for="extra-charge-cancel-reason-{{ $adjustment->id }}" :value="ui_phrase('Cancellation Reason')" />
                        <textarea id="extra-charge-cancel-reason-{{ $adjustment->id }}" name="reason" rows="3" class="app-input" maxlength="5000" required></textarea>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                        <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'cancel-booking-extra-charge-{{ $adjustment->id }}')">{{ ui_phrase('Keep Charge') }}</button>
                        <button type="submit" class="btn-danger">{{ ui_phrase('Confirm Cancellation') }}</button>
                    </div>
                </form>
            </div>
        </x-modal>
    @endif
@endforeach

@foreach ($bookingExtraCharges as $adjustment)
    @php
        $detailQty = max(1, (int) data_get($adjustment->metadata, 'quantity', 1));
        $detailDay = (int) data_get($adjustment->metadata, 'day_number', 0);
        $detailUnitPrice = (float) data_get($adjustment->metadata, 'unit_price_idr', (float) ($adjustment->calculated_amount ?? $adjustment->amount) / $detailQty);
        $detailServiceDate = trim((string) data_get($adjustment->metadata, 'service_date', ''));
    @endphp
    <x-modal name="booking-extra-charge-detail-{{ $adjustment->id }}" maxWidth="2xl">
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-3 dark:border-gray-700">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $adjustment->adjustment_number }}</h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $adjustment->title }}</p>
                </div>
                <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'booking-extra-charge-detail-{{ $adjustment->id }}')"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Status') }}</p><p>{{ ui_phrase((string) $adjustment->status) }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Booking Day') }}</p><p>{{ $detailDay > 0 ? ui_phrase('Day :day', ['day' => $detailDay]) : '-' }}{{ $detailServiceDate !== '' ? ' — '.$detailServiceDate : '' }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Quantity') }}</p><p>{{ $detailQty }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Unit Price') }}</p><p><x-ui.transaction-money :amount="$detailUnitPrice" :quotation="$booking->quotation" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Total') }}</p><p class="font-semibold"><x-ui.transaction-money :amount="(float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0)" :quotation="$booking->quotation" /></p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Impact Type') }}</p><p>{{ ui_phrase((string) $adjustment->impact_type) }}</p></div>
                <div class="sm:col-span-2"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Reason') }}</p><p class="whitespace-pre-line">{{ $adjustment->reason ?: '-' }}</p></div>
                @if (data_get($adjustment->metadata, 'cancel_reason'))
                    <div class="sm:col-span-2"><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Cancellation Reason') }}</p><p class="whitespace-pre-line">{{ data_get($adjustment->metadata, 'cancel_reason') }}</p></div>
                @endif
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Created By') }}</p><p>{{ $adjustment->creator?->name ?? '-' }}</p></div>
                <div><p class="text-xs uppercase text-gray-500">{{ ui_phrase('Generated Invoice') }}</p><p>{{ $adjustment->generatedInvoice?->invoice_number ?? '-' }}</p></div>
            </div>
            <div class="flex justify-end border-t border-gray-200 pt-3 dark:border-gray-700">
                <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'booking-extra-charge-detail-{{ $adjustment->id }}')">{{ ui_phrase('Close') }}</button>
            </div>
        </div>
    </x-modal>
@endforeach

@push('scripts')
<script>
document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-booking-extra-ajax]');
    if (!form) return;

    event.preventDefault();
    if (form.dataset.submitting === '1') return;

    const submitButton = form.querySelector('[type="submit"]');
    const originalButtonText = submitButton?.innerHTML;
    const errors = form.querySelector('[data-booking-extra-errors]') || (() => {
        const element = document.createElement('div');
        element.dataset.bookingExtraErrors = '';
        element.className = 'hidden rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300';
        form.prepend(element);
        return element;
    })();

    form.dataset.submitting = '1';
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.dataset.originalHtml = originalButtonText || '';
        submitButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>';
    }
    errors.classList.add('hidden');
    errors.textContent = '';

    try {
        const response = await fetch(form.action, {
            method: form.method.toUpperCase(),
            body: new FormData(form),
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const payload = await response.json();

        if (!response.ok) {
            const messages = Object.values(payload.errors || {}).flat();
            errors.textContent = messages.join(' ');
            errors.classList.remove('hidden');
            return;
        }

        if (form.dataset.modal) {
            form.dispatchEvent(new CustomEvent('close-modal', { bubbles: true, detail: form.dataset.modal }));
        }

        const workspace = document.getElementById('booking-additional-charges-workspace');
        if (workspace && payload.html) {
            const template = document.createElement('template');
            template.innerHTML = payload.html.trim();
            const replacement = template.content.firstElementChild;
            if (replacement) workspace.replaceWith(replacement);
        }
        const updatedWorkspace = document.getElementById('booking-additional-charges-workspace');
        if (updatedWorkspace) {
            const notice = document.createElement('p');
            notice.className = 'mb-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300';
            notice.setAttribute('role', 'status');
            notice.textContent = payload.message || '';
            updatedWorkspace.querySelector('.p-4')?.prepend(notice);
        }
    } catch (error) {
        errors.textContent = @json(ui_phrase('Unable to save changes. Please try again.'));
        errors.classList.remove('hidden');
    } finally {
        delete form.dataset.submitting;
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.innerHTML = submitButton.dataset.originalHtml || originalButtonText || '';
            delete submitButton.dataset.originalHtml;
        }
    }
});
</script>
@endpush
