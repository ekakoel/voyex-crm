@php
    $buttonLabel = $buttonLabel ?? ui_phrase('Save');
    $quotations = collect($quotations ?? [])->filter()->values();
    $bookingModel = $booking ?? null;
    $editing = (bool) $bookingModel;
    $itemsReadonly = (bool) ($itemsReadonly ?? false);
    $quotationReadonly = (bool) ($quotationReadonly ?? false);
    $hideItemsSection = (bool) ($hideItemsSection ?? false);
    $readonlyGeneratedFlow = (bool) ($readonlyGeneratedFlow ?? false);
    $selectedQuotationId = old('quotation_id');
    if ($selectedQuotationId === null || $selectedQuotationId === '') {
        $selectedQuotationId = $bookingModel?->quotation_id ?? ($preferredQuotationId ?? request()->integer('quotation_id') ?: null);
    }
    $selectedQuotation = collect($quotations ?? [])->firstWhere('id', (int) $selectedQuotationId);
    if (! $selectedQuotation && $bookingModel?->quotation) {
        $selectedQuotation = $bookingModel->quotation;
        $selectedQuotationId = $bookingModel->quotation_id;
    }
    $existingItems = old('items');
    $existingItemsFromOldInput = is_array($existingItems);
    if (! is_array($existingItems)) {
        $existingItems = $editing && $bookingModel->relationLoaded('items')
            ? $bookingModel->items->map(fn ($item) => [
                'quotation_item_id' => $item->quotation_item_id,
                'description' => $item->description,
                'qty' => (int) $item->qty,
                'unit_price' => (float) $item->unit_price,
                'serviceable_type' => $item->serviceable_type,
                'serviceable_id' => $item->serviceable_id,
                'day_number' => $item->day_number,
            ])->toArray()
            : [];
    }

    $activeCurrencyCode = strtoupper((string) ($selectedQuotation?->currency_code ?? 'IDR'));
    $activeCurrencyLabel = \App\Support\Currency::symbol($activeCurrencyCode, $selectedQuotation?->currency_symbol);
    $activeCurrencyDecimals = \App\Support\Currency::decimalPlaces($activeCurrencyCode);
    $selectedQuotationRate = $activeCurrencyCode === 'IDR' ? 1.0 : \App\Support\Currency::snapshotRate($activeCurrencyCode, $selectedQuotation?->exchange_rate_to_idr);
    $toDisplayMoney = static function ($amount, $exchangeRate = 1, $currencyCode = 'IDR'): float {
        $resolvedRate = \App\Support\Currency::snapshotRate((string) $currencyCode, $exchangeRate);
        return round(
            (float) ($amount ?? 0) / $resolvedRate,
            \App\Support\Currency::decimalPlaces((string) $currencyCode)
        );
    };

    $quotationItemsMap = collect($quotations ?? [])->mapWithKeys(function ($quotation) use ($toDisplayMoney) {
        $quotationCurrencyCode = strtoupper((string) ($quotation->currency_code ?? 'IDR'));
        $items = collect($quotation->items ?? [])->map(fn ($item) => [
            'raw_description' => (string) ($item->description ?? ''),
            'service_name' => (string) ($item->serviceable?->name ?? ''),
            'vendor_name' => (string) ($item->serviceable?->vendor?->name ?? ''),
            'hotel_name' => (string) ($item->serviceable?->hotel?->name ?? ''),
            'id' => (int) $item->id,
            'qty' => (int) ($item->qty ?? 1),
            'unit_price' => $toDisplayMoney((float) ($item->unit_price ?? 0), $quotation->exchange_rate_to_idr, $quotationCurrencyCode),
            'serviceable_type' => $item->serviceable_type,
            'serviceable_id' => $item->serviceable_id,
            'day_number' => $item->day_number,
            'serviceable_meta' => is_array($item->serviceable_meta ?? null) ? $item->serviceable_meta : null,
        ])->map(function (array $row): array {
            $base = trim((string) ($row['service_name'] ?: $row['raw_description'] ?: '-'));
            $provider = trim((string) ($row['hotel_name'] !== '' ? $row['hotel_name'] : $row['vendor_name']));
            if ($provider !== '' && ! str_contains(mb_strtolower($base), mb_strtolower($provider))) {
                $base = trim($base . ' | ' . $provider);
            }
            $row['description'] = $base;
            unset($row['raw_description'], $row['service_name'], $row['vendor_name'], $row['hotel_name']);

            return $row;
        })->values()->all();

        return [(string) $quotation->id => $items];
    })->all();
    $quotationTravelDateMap = collect($quotations ?? [])->mapWithKeys(function ($quotation) {
        $serviceDate = $quotation->service_date instanceof \Illuminate\Support\Carbon
            ? $quotation->service_date->format('Y-m-d')
            : (is_string($quotation->service_date ?? null) ? (string) $quotation->service_date : '');

        return [(string) $quotation->id => $serviceDate];
    })->all();
    $quotationOrderNumberMap = collect($quotations ?? [])->mapWithKeys(function ($quotation) {
        return [(string) $quotation->id => (string) ($quotation->order_number ?? '')];
    })->all();
    $quotationCustomerNameMap = collect($quotations ?? [])->mapWithKeys(function ($quotation) {
        $customer = $quotation->inquiry?->customer;
        $name = (string) ($customer?->company_name ?: $customer?->name ?: '');
        return [(string) $quotation->id => $name];
    })->all();
    $quotationPaxAdultMap = collect($quotations ?? [])->mapWithKeys(function ($quotation) {
        return [(string) $quotation->id => (int) ($quotation->pax_adult ?? 0)];
    })->all();
    $quotationPaxChildMap = collect($quotations ?? [])->mapWithKeys(function ($quotation) {
        return [(string) $quotation->id => (int) ($quotation->pax_child ?? 0)];
    })->all();
    $currencyQuotationRows = collect($quotations ?? [])->push($selectedQuotation)->filter()->unique('id')->values();
    $quotationCurrencyMap = $currencyQuotationRows->mapWithKeys(function ($quotation): array {
        $code = strtoupper((string) ($quotation->currency_code ?? 'IDR'));
        $symbol = \App\Support\Currency::symbol($code, $quotation->currency_symbol);
        return [(string) $quotation->id => [
            'code' => $code,
            'symbol' => $symbol,
            'rate' => $code === 'IDR' ? 1 : \App\Support\Currency::snapshotRate($code, $quotation->exchange_rate_to_idr),
            'decimals' => \App\Support\Currency::decimalPlaces($code),
        ]];
    })->all();
@endphp

<div class="space-y-5 module-form">
    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Quotation') }} <span class="text-rose-600">*</span></label>
        <div class="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center">
            <select id="booking-quotation-id" name="quotation_id" class="app-input" required>
                <option value="">{{ ui_phrase('Select quotation') }}</option>
                @foreach ($quotations as $quotation)
                    <option value="{{ $quotation->id }}" @selected((string) $selectedQuotationId === (string) $quotation->id)>
                        {{ $quotation->order_number ?: '-' }}
                        | {{ ui_phrase((string) ($quotation->status ?? '-')) }}
                        | {{ collect($quotation->items ?? [])->count() }} {{ ui_phrase('Items') }}
                    </option>
                @endforeach
            </select>
            @if ($quotationReadonly)
                <input type="hidden" name="quotation_id" value="{{ $selectedQuotationId }}">
                <p class="text-xs text-amber-700 dark:text-amber-300">{{ ui_phrase('Quotation is locked because booking service and voucher history already exists.') }}</p>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const quotationSelect = document.getElementById('booking-quotation-id');
                        if (quotationSelect) {
                            quotationSelect.setAttribute('disabled', 'disabled');
                        }
                    });
                </script>
            @endif
            @if (! $itemsReadonly || $readonlyGeneratedFlow)
                <button type="button" id="booking-generate-items" class="btn-outline-sm min-h-[42px] w-full sm:w-auto">
                    {{ ui_phrase('Generate') }}
                </button>
            @endif
        </div>
        @error('quotation_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
        <p id="booking-currency-rate-summary" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            {{ ui_phrase('Currency') }}: {{ $activeCurrencyLabel }} {{ $activeCurrencyCode }} @if ($activeCurrencyCode !== 'IDR') · {{ ui_phrase('Exchange Rate') }}: 1 {{ $activeCurrencyCode }} = IDR {{ \App\Support\Currency::formatRate($selectedQuotationRate) }} @endif
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Order Number') }}</label>
            <input
                id="booking-order-number"
                type="text"
                value="{{ old('order_number', (string) ($selectedQuotation?->order_number ?? '')) }}"
                class="mt-1 app-input bg-gray-50 dark:bg-gray-900/30"
                readonly
            >
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Tour / Name') }}</label>
            <input
                id="booking-customer-name"
                type="text"
                value="{{ old('customer_name', (string) ($selectedQuotation?->inquiry?->customer?->company_name ?: $selectedQuotation?->inquiry?->customer?->name ?: '')) }}"
                class="mt-1 app-input bg-gray-50 dark:bg-gray-900/30"
                readonly
            >
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Pax Adult') }}</label>
            <input
                id="booking-pax-adult"
                type="text"
                value="{{ old('pax_adult', (string) ($bookingModel?->pax_adult ?? $selectedQuotation?->pax_adult ?? '0')) }}"
                class="mt-1 app-input bg-gray-50 dark:bg-gray-900/30"
                readonly
            >
            <input
                id="booking-pax-adult-hidden"
                name="pax_adult"
                type="hidden"
                value="{{ old('pax_adult', (string) ($bookingModel?->pax_adult ?? $selectedQuotation?->pax_adult ?? '0')) }}"
            >
            @error('pax_adult')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Pax Child') }}</label>
            <input
                id="booking-pax-child"
                type="text"
                value="{{ old('pax_child', (string) ($bookingModel?->pax_child ?? $selectedQuotation?->pax_child ?? '0')) }}"
                class="mt-1 app-input bg-gray-50 dark:bg-gray-900/30"
                readonly
            >
            <input
                id="booking-pax-child-hidden"
                name="pax_child"
                type="hidden"
                value="{{ old('pax_child', (string) ($bookingModel?->pax_child ?? $selectedQuotation?->pax_child ?? '0')) }}"
            >
            @error('pax_child')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Travel Date') }} <span class="text-rose-600">*</span></label>
            @if ($readonlyGeneratedFlow)
                <input
                    id="booking-travel-date-display"
                    type="text"
                    value="{{ old('travel_date', $bookingModel?->travel_date?->format('Y-m-d') ?? '') }}"
                    class="mt-1 app-input bg-gray-50 dark:bg-gray-900/30"
                    readonly
                >
                <input
                    id="booking-travel-date"
                    name="travel_date"
                    type="hidden"
                    value="{{ old('travel_date', $bookingModel?->travel_date?->format('Y-m-d') ?? '') }}"
                    required
                >
            @else
                <input
                    id="booking-travel-date"
                    name="travel_date"
                    type="date"
                    value="{{ old('travel_date', $bookingModel?->travel_date?->format('Y-m-d') ?? '') }}"
                    class="mt-1 app-input"
                    required
                >
            @endif
            @error('travel_date')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

    </div>

    @if (! $hideItemsSection)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <div class="mb-3 flex items-center justify-between">
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Items') }} <span class="text-rose-600">*</span></p>
                <p id="booking-items-summary" class="text-xs text-gray-500 dark:text-gray-400"></p>
            </div>
            <div class="overflow-x-auto">
                <table class="app-table w-full text-sm">
                    <thead>
                        <tr>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Description') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Qty') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Rate') }}</th>
                            <th class="px-3 py-2 text-left">{{ ui_phrase('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody id="booking-items-body">
                        @forelse ($existingItems as $i => $item)
                            @php
                                $qty = max(1, (int) ($item['qty'] ?? 1));
                                $unitPrice = ($existingItemsFromOldInput && $readonlyGeneratedFlow)
                                    ? max(0, (float) ($item['unit_price'] ?? 0))
                                    : $toDisplayMoney(max(0, (float) ($item['unit_price'] ?? 0)), $selectedQuotationRate);
                            @endphp
                            <tr class="booking-item-row">
                                <td class="px-3 py-2">
                                    <input type="hidden" name="items[{{ $i }}][quotation_item_id]" value="{{ $item['quotation_item_id'] ?? '' }}">
                                    <input type="hidden" name="items[{{ $i }}][serviceable_type]" value="{{ $item['serviceable_type'] ?? '' }}">
                                    <input type="hidden" name="items[{{ $i }}][serviceable_id]" value="{{ $item['serviceable_id'] ?? '' }}">
                                    <input type="hidden" name="items[{{ $i }}][day_number]" value="{{ $item['day_number'] ?? '' }}">
                                    <input type="hidden" name="items[{{ $i }}][serviceable_meta]" value="{{ isset($item['serviceable_meta']) ? json_encode($item['serviceable_meta']) : '' }}">
                                    <input type="text" name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" class="app-input" required @readonly($itemsReadonly)>
                                </td>
                                <td class="px-3 py-2"><input type="number" min="1" name="items[{{ $i }}][qty]" value="{{ $qty }}" class="app-input booking-item-qty" required @readonly($itemsReadonly)></td>
                                <td class="px-3 py-2">
                                    <x-money-input
                                        name="items[{{ $i }}][unit_price]"
                                        :value="number_format($unitPrice, $activeCurrencyDecimals, '.', '')"
                                        :currency="$activeCurrencyCode"
                                        :badge="$activeCurrencyLabel"
                                        type="text"
                                        input-class="booking-item-rate"
                                        required
                                        :readonly="$itemsReadonly"
                                        compact
                                    />
                                </td>
                                <td class="px-3 py-2">
                                    <x-money-input
                                        :value="number_format($qty * $unitPrice, $activeCurrencyDecimals, '.', '')"
                                        :currency="$activeCurrencyCode"
                                        :badge="$activeCurrencyLabel"
                                        type="text"
                                        input-class="booking-item-rate booking-item-total booking-item-total-value bg-gray-50 dark:bg-gray-900/30"
                                        readonly
                                        compact
                                    />
                                </td>
                            </tr>
                        @empty
                            <tr id="booking-items-empty">
                                <td colspan="4" class="px-3 py-3 text-sm text-gray-500">{{ ui_phrase('No :entity available.', ['entity' => ui_phrase('Items')]) }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @error('items')
                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    @else
        <div id="booking-items-body" class="hidden">
            @foreach ($existingItems as $i => $item)
                <input type="hidden" name="items[{{ $i }}][quotation_item_id]" value="{{ $item['quotation_item_id'] ?? '' }}">
                <input type="hidden" name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}">
                <input type="hidden" name="items[{{ $i }}][qty]" value="{{ max(1, (int) ($item['qty'] ?? 1)) }}">
                {{-- Hidden booking edit payload stays canonical IDR; the controller persists it without currency conversion. --}}
                <input type="hidden" name="items[{{ $i }}][unit_price]" value="{{ max(0, (float) ($item['unit_price'] ?? 0)) }}">
                <input type="hidden" name="items[{{ $i }}][serviceable_type]" value="{{ $item['serviceable_type'] ?? '' }}">
                <input type="hidden" name="items[{{ $i }}][serviceable_id]" value="{{ $item['serviceable_id'] ?? '' }}">
                <input type="hidden" name="items[{{ $i }}][day_number]" value="{{ $item['day_number'] ?? '' }}">
                <input type="hidden" name="items[{{ $i }}][serviceable_meta]" value="{{ isset($item['serviceable_meta']) ? json_encode($item['serviceable_meta']) : '' }}">
            @endforeach
        </div>
    @endif

    <template id="booking-item-rate-input-template">
        <x-money-input
            :currency="$activeCurrencyCode"
            :badge="$activeCurrencyLabel"
            type="text"
            input-class="booking-item-rate"
            required
            :readonly="$readonlyGeneratedFlow"
            compact
        />
    </template>
    <template id="booking-item-total-input-template">
        <x-money-input
            :currency="$activeCurrencyCode"
            :badge="$activeCurrencyLabel"
            type="text"
            input-class="booking-item-rate booking-item-total booking-item-total-value bg-gray-50 dark:bg-gray-900/30"
            readonly
            compact
        />
    </template>

    <div class="flex items-center gap-2">
        <button type="submit"  class="btn-primary">
            {{ $buttonLabel }}
        </button>
        <a href="{{ route('bookings.index') }}"  class="btn-secondary">
            {{ ui_phrase('Cancel') }}
        </a>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (() => {
                const quotationItemsMap = @json($quotationItemsMap);
                const quotationTravelDateMap = @json($quotationTravelDateMap);
                const quotationOrderNumberMap = @json($quotationOrderNumberMap);
                const quotationCustomerNameMap = @json($quotationCustomerNameMap);
                const quotationPaxAdultMap = @json($quotationPaxAdultMap);
                const quotationPaxChildMap = @json($quotationPaxChildMap);
                const quotationCurrencyMap = @json($quotationCurrencyMap);
                let activeCurrencyCode = @json($activeCurrencyCode);
                let activeCurrencyLabel = @json($activeCurrencyLabel);
                let activeCurrencyRate = @json($selectedQuotationRate);
                let activeCurrencyDecimals = @json($activeCurrencyDecimals);
                const currencyText = @json(ui_phrase('Currency'));
                const exchangeRateText = @json(ui_phrase('Exchange Rate'));
                const tbody = document.getElementById('booking-items-body');
                const select = document.getElementById('booking-quotation-id');
                const generateBtn = document.getElementById('booking-generate-items');
                const summary = document.getElementById('booking-items-summary');
                const travelDateInput = document.getElementById('booking-travel-date');
                const orderNumberInput = document.getElementById('booking-order-number');
                const customerNameInput = document.getElementById('booking-customer-name');
                const paxAdultInput = document.getElementById('booking-pax-adult');
                const paxChildInput = document.getElementById('booking-pax-child');
                const paxAdultHiddenInput = document.getElementById('booking-pax-adult-hidden');
                const paxChildHiddenInput = document.getElementById('booking-pax-child-hidden');
                const travelDateDisplayInput = document.getElementById('booking-travel-date-display');
                const readonlyGeneratedFlow = @json($readonlyGeneratedFlow);
                const isEditingBooking = @json($editing);
                const selectedQuotationIdOnLoad = @json((string) ($selectedQuotationId ?? ''));
                const hasExistingItems = @json(!empty($existingItems));
                if (!tbody || !select) return;

                const syncBookingCurrencyContext = () => {
                    const context = quotationCurrencyMap[String(select.value || '')] || null;
                    if (context) {
                        activeCurrencyCode = String(context.code || 'IDR').toUpperCase();
                        activeCurrencyLabel = String(context.symbol || activeCurrencyCode);
                        activeCurrencyRate = Number(context.rate);
                        activeCurrencyDecimals = Math.max(0, Number(context.decimals || 0));
                    } else {
                        activeCurrencyCode = 'IDR';
                        activeCurrencyLabel = 'Rp';
                        activeCurrencyRate = 1;
                        activeCurrencyDecimals = 0;
                    }
                    const rateSummary = document.getElementById('booking-currency-rate-summary');
                    if (rateSummary) {
                        const formattedRate = new Intl.NumberFormat('en-US', { maximumFractionDigits: 8 }).format(activeCurrencyRate);
                        rateSummary.textContent = activeCurrencyCode === 'IDR'
                            ? `${currencyText}: ${activeCurrencyLabel} ${activeCurrencyCode}`
                            : `${currencyText}: ${activeCurrencyLabel} ${activeCurrencyCode} · ${exchangeRateText}: 1 ${activeCurrencyCode} = IDR ${formattedRate}`;
                    }
                    const moneyInputStep = activeCurrencyDecimals > 0 ? (1 / (10 ** activeCurrencyDecimals)).toFixed(activeCurrencyDecimals) : '1';
                    tbody.querySelectorAll('.booking-item-rate').forEach((input) => {
                        input.dataset.moneyCurrency = activeCurrencyCode;
                        input.step = moneyInputStep;
                        input.dataset.moneyBadgeDefault = activeCurrencyLabel;
                        const badge = input.closest('.input-with-left-affix')?.querySelector('[data-money-badge="1"], .input-left-affix');
                        if (badge) {
                            badge.dataset.moneyBadgeDefault = activeCurrencyLabel;
                            badge.textContent = activeCurrencyLabel;
                        }
                    });
                };

                const recalcTotals = () => {
                    let grandTotal = 0;
                    const rows = Array.from(tbody.querySelectorAll('.booking-item-row'));
                    rows.forEach((row) => {
                        const qty = Math.max(1, parseInt(row.querySelector('.booking-item-qty')?.value || '1', 10));
                        const rate = parseIdrNumber(row.querySelector('.booking-item-rate')?.value || '0');
                        const total = qty * rate;
                        const totalInput = row.querySelector('.booking-item-total');
                        if (totalInput) totalInput.value = formatThousands(total);
                        grandTotal += total;
                    });
                    if (summary) summary.textContent = `{{ ui_phrase('Total') }}: ${formatMoney(grandTotal)} | {{ ui_phrase('Items') }}: ${rows.length}`;
                };

                const bindRowEvents = () => {
                    tbody.querySelectorAll('.booking-item-qty, .booking-item-rate').forEach((input) => {
                        input.addEventListener('input', recalcTotals);
                    });
                };

                const clearRows = () => {
                    tbody.innerHTML = '';
                };

                const addRow = (idx, item) => {
                    const qty = Math.max(1, parseInt(item.qty || 1, 10));
                    const unitPrice = Math.max(0, parseFloat(item.unit_price || 0));
                    const tr = document.createElement('tr');
                    tr.className = 'booking-item-row';
                    tr.innerHTML = `
                        <td class="px-3 py-2">
                            <input type="hidden" name="items[${idx}][quotation_item_id]" value="${item.id || ''}">
                            <input type="hidden" name="items[${idx}][serviceable_type]" value="${item.serviceable_type || ''}">
                            <input type="hidden" name="items[${idx}][serviceable_id]" value="${item.serviceable_id || ''}">
                            <input type="hidden" name="items[${idx}][day_number]" value="${item.day_number || ''}">
                            <input type="hidden" name="items[${idx}][serviceable_meta]" value='${JSON.stringify(item.serviceable_meta || null)}'>
                            <input type="text" name="items[${idx}][description]" value="${(item.description || '').replace(/"/g, '&quot;')}" class="app-input" required ${readonlyGeneratedFlow ? 'readonly' : ''}>
                        </td>
                        <td class="px-3 py-2"><input type="number" min="1" name="items[${idx}][qty]" value="${qty}" class="app-input booking-item-qty" required ${readonlyGeneratedFlow ? 'readonly' : ''}></td>
                        <td class="px-3 py-2" data-booking-rate-cell></td>
                        <td class="px-3 py-2" data-booking-total-cell></td>
                    `;
                    const rateCell = tr.querySelector('[data-booking-rate-cell]');
                    const rateTemplate = document.getElementById('booking-item-rate-input-template');
                    const rateWrapper = rateTemplate?.content?.firstElementChild?.cloneNode(true);
                    const rateInput = rateWrapper?.querySelector('input[data-money-input="1"]');
                    if (rateInput) {
                        rateInput.name = `items[${idx}][unit_price]`;
                        rateInput.value = formatThousands(unitPrice);
                        rateInput.dataset.moneyCurrency = activeCurrencyCode;
                        rateInput.dataset.moneyBadgeDefault = activeCurrencyLabel;
                        rateInput.required = true;
                        rateInput.readOnly = Boolean(readonlyGeneratedFlow);
                        rateCell?.appendChild(rateWrapper);
                    }
                    const totalCell = tr.querySelector('[data-booking-total-cell]');
                    const totalTemplate = document.getElementById('booking-item-total-input-template');
                    const totalWrapper = totalTemplate?.content?.firstElementChild?.cloneNode(true);
                    const totalInput = totalWrapper?.querySelector('input[data-money-input="1"]');
                    if (totalInput) {
                        totalInput.value = formatThousands(qty * unitPrice);
                        totalInput.dataset.moneyCurrency = activeCurrencyCode;
                        totalInput.dataset.moneyBadgeDefault = activeCurrencyLabel;
                        totalCell?.appendChild(totalWrapper);
                    }
                    tbody.appendChild(tr);
                };

                const generateFromQuotation = () => {
                    const quotationId = String(select.value || '');
                    if (!quotationId) return;
                    const items = quotationItemsMap[quotationId] || [];
                    clearRows();
                    if (!Array.isArray(items) || items.length === 0) {
                        tbody.innerHTML = `<tr id="booking-items-empty"><td colspan="4" class="px-3 py-3 text-sm text-gray-500">{{ ui_phrase('No items in selected quotation.') }}</td></tr>`;
                        if (summary) summary.textContent = '';
                        return;
                    }
                    items.forEach((item, idx) => addRow(idx, item));
                    bindRowEvents();
                    recalcTotals();
                };

                const applyTravelDateFromQuotation = () => {
                    if (!travelDateInput) return;
                    const quotationId = String(select.value || '');
                    if (!quotationId) return;
                    const serviceDate = String(quotationTravelDateMap[quotationId] || '').trim();
                    if (serviceDate !== '') {
                        travelDateInput.value = serviceDate;
                        if (travelDateDisplayInput) {
                            travelDateDisplayInput.value = serviceDate;
                        }
                    }
                };

                const applyOrderNumberFromQuotation = () => {
                    if (!orderNumberInput) return;
                    const quotationId = String(select.value || '');
                    if (!quotationId) {
                        orderNumberInput.value = '';
                        return;
                    }
                    orderNumberInput.value = String(quotationOrderNumberMap[quotationId] || '');
                };

                const applyBookingMetaFromQuotation = () => {
                    const quotationId = String(select.value || '');
                    if (customerNameInput) {
                        customerNameInput.value = quotationId ? String(quotationCustomerNameMap[quotationId] || '') : '';
                    }
                    if (paxAdultInput) {
                        paxAdultInput.value = quotationId ? String(quotationPaxAdultMap[quotationId] ?? 0) : '0';
                    }
                    if (paxAdultHiddenInput) {
                        paxAdultHiddenInput.value = quotationId ? String(quotationPaxAdultMap[quotationId] ?? 0) : '0';
                    }
                    if (paxChildInput) {
                        paxChildInput.value = quotationId ? String(quotationPaxChildMap[quotationId] ?? 0) : '0';
                    }
                    if (paxChildHiddenInput) {
                        paxChildHiddenInput.value = quotationId ? String(quotationPaxChildMap[quotationId] ?? 0) : '0';
                    }
                };

                function parseIdrNumber(value) {
                    let normalized = String(value || '').trim().replace(/[^0-9,.-]/g, '');
                    if (String(activeCurrencyCode).toUpperCase() === 'IDR') {
                        normalized = normalized.replace(/\./g, '').replace(',', '.');
                    } else {
                        normalized = normalized.replace(/,/g, '');
                    }
                    const number = Number(normalized);
                    return Number.isFinite(number) ? Math.max(0, number) : 0;
                }

                function formatThousands(value) {
                    const locale = String(activeCurrencyCode).toUpperCase() === 'IDR' ? 'id-ID' : 'en-US';
                    const precision = Math.max(0, Number(activeCurrencyDecimals) || 0);
                    return new Intl.NumberFormat(locale, {
                        minimumFractionDigits: precision,
                        maximumFractionDigits: precision
                    }).format(Math.max(0, Number(value) || 0));
                }

                function formatMoney(value) {
                    const normalized = formatThousands(value);
                    const needsSpace = /[A-Za-z]/u.test(String(activeCurrencyLabel || ''));
                    return `${activeCurrencyLabel}${needsSpace ? ' ' : ''}${normalized}`;
                }

                if (generateBtn) {
                    generateBtn.addEventListener('click', generateFromQuotation);
                }
                select.addEventListener('change', () => {
                    syncBookingCurrencyContext();
                    applyTravelDateFromQuotation();
                    applyOrderNumberFromQuotation();
                    applyBookingMetaFromQuotation();
                    generateFromQuotation();
                });
                syncBookingCurrencyContext();
                bindRowEvents();
                // On edit, keep the booking snapshot values rendered by Blade.
                // Quotation defaults are applied only when creating a booking or changing its quotation.
                if (!isEditingBooking) {
                    applyTravelDateFromQuotation();
                    applyOrderNumberFromQuotation();
                    applyBookingMetaFromQuotation();
                }
                if (selectedQuotationIdOnLoad !== '' && (!hasExistingItems || readonlyGeneratedFlow)) {
                    generateFromQuotation();
                }
                recalcTotals();

                if (!@json($itemsReadonly)) {
                    tbody.addEventListener('blur', (event) => {
                    if (!(event.target instanceof HTMLInputElement)) return;
                    if (!event.target.classList.contains('booking-item-rate')) return;
                    event.target.value = formatThousands(parseIdrNumber(event.target.value));
                    recalcTotals();
                    }, true);
                }
            })();
        </script>
    @endpush
@endonce
