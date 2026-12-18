@php
    $activeExtrasTab = in_array(old('kind'), ['scheduled_service', 'additional_charge'], true)
        ? (old('kind') === 'scheduled_service' ? 'add_service' : 'additional_charge')
        : 'add_service';
    $scheduledServiceUnitPrice = old('kind') === 'scheduled_service' ? old('unit_price', 0) : 0;
    $additionalChargeUnitPrice = old('kind') === 'additional_charge' ? old('unit_price', 0) : 0;
    $currencyDecimals = \App\Support\Currency::decimalPlaces($currencyCode);
    $currencyMinimumUnit = 1 / (10 ** $currencyDecimals);
@endphp

<x-modal name="add-booking-extras" focusable maxWidth="4xl">
    <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
        <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Booking Extras') }}</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('Record services and charges added after the original quotation and booking.') }}</p>
            </div>
            <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'add-booking-extras')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="mt-4">
            <x-ui.transaction-currency-context :quotation="$booking->quotation" class="w-full" />
        </div>
        <div class="mt-4 max-h-[75vh] space-y-4 overflow-y-auto pr-1">
    <div class="app-card p-3">
        <div class="app-tabs" role="tablist" aria-label="{{ ui_phrase('Booking extras type') }}">
            <button type="button" id="extras-tab-add-service" class="app-tab {{ $activeExtrasTab === 'add_service' ? 'is-active' : '' }}" role="tab" aria-selected="{{ $activeExtrasTab === 'add_service' ? 'true' : 'false' }}" aria-controls="extras-panel-add-service" tabindex="{{ $activeExtrasTab === 'add_service' ? '0' : '-1' }}" data-extras-tab="add_service">{{ ui_phrase('Add Service') }}</button>
            <button type="button" id="extras-tab-additional-charge" class="app-tab {{ $activeExtrasTab === 'additional_charge' ? 'is-active' : '' }}" role="tab" aria-selected="{{ $activeExtrasTab === 'additional_charge' ? 'true' : 'false' }}" aria-controls="extras-panel-additional-charge" tabindex="{{ $activeExtrasTab === 'additional_charge' ? '0' : '-1' }}" data-extras-tab="additional_charge">{{ ui_phrase('Add Additional Charge') }}</button>
        </div>
    </div>

    <div id="extras-panel-add-service" role="tabpanel" aria-labelledby="extras-tab-add-service" data-extras-panel="add_service" @if ($activeExtrasTab !== 'add_service') hidden @endif>
        <x-ui.section-card :title="ui_phrase('Add Service')" :description="ui_phrase('Choose a booking day, then select an active service or enter a service manually.')">
            <form method="POST" action="{{ route('bookings.extras.store', $booking) }}" class="space-y-4" data-scheduled-service-form data-service-catalog-url="{{ route('bookings.extras.catalog', $booking) }}">
                @csrf
                <input type="hidden" name="kind" value="scheduled_service">
                <input type="hidden" name="service_source" id="add_service_source" value="manual">
                <input type="hidden" name="service_entry" id="add_service_entry" value="{{ old('kind') === 'scheduled_service' ? old('service_entry') : '' }}">
                <input type="hidden" name="catalog_item_id" id="add_service_catalog_item_id" value="{{ old('kind') === 'scheduled_service' ? old('catalog_item_id') : '' }}">
                <input type="hidden" name="vendor_id" id="add_service_vendor_id" value="{{ old('kind') === 'scheduled_service' ? old('vendor_id') : '' }}">
                <fieldset data-extras-fields="add_service" @disabled($activeExtrasTab !== 'add_service') class="min-w-0 space-y-4">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div>
                            <x-input-label for="add_service_day" :value="ui_phrase('Booking Day')" />
                            <select id="add_service_day" name="day_number" class="app-input" required>
                                @foreach ($serviceDayOptions as $dayNumber => $serviceDayDate)
                                    <option value="{{ $dayNumber }}" data-service-date="{{ $serviceDayDate }}" @selected((string) old('day_number', '1') === (string) $dayNumber)>{{ ui_phrase('Day :day', ['day' => $dayNumber]) }} — {{ $serviceDayDate }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="add_service_category" :value="ui_phrase('Service Category')" />
                            <select id="add_service_category" name="service_category" class="app-input" required>
                                <option value="">{{ ui_phrase('Select a category') }}</option>
                                @foreach ($serviceCategories as $key => $label)
                                    <option value="{{ $key }}" @selected(old('kind') === 'scheduled_service' && old('service_category') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <x-input-label for="add_service_selector" :value="ui_phrase('Select Service or Add a New One')" />
                            <div class="relative">
                                <input id="add_service_selector" type="text" class="app-input" maxlength="255" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="add_service_catalog_options" placeholder="{{ ui_phrase('Search by service, vendor, place or region') }}" value="{{ old('kind') === 'scheduled_service' ? old('service_entry') : '' }}" required>
                                <div id="add_service_catalog_options" role="listbox" class="absolute z-30 mt-1 hidden max-h-64 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white p-1 shadow-xl dark:border-gray-700 dark:bg-gray-900"></div>
                            </div>
                            <p id="add_service_catalog_feedback" class="mt-1 text-xs text-gray-500 dark:text-gray-400" aria-live="polite">{{ ui_phrase('Choose a category, then search by service name, vendor, place or region. Select a reference or continue with a new service.') }}</p>
                            <p id="add_service_format_hint" class="mt-1 text-xs font-medium text-indigo-600 dark:text-indigo-300" aria-live="polite">{{ ui_phrase('Select a category to see the recommended service format.') }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <x-input-label for="add_service_description" :value="ui_phrase('Service Name / Description')" />
                            <input id="add_service_description" name="description" class="app-input" maxlength="255" value="{{ old('kind') === 'scheduled_service' ? old('description') : '' }}" placeholder="{{ ui_phrase('Enter the service name or description') }}" required>
                        </div>
                        <div>
                            <x-input-label for="add_service_qty" :value="ui_phrase('Quantity')" />
                            <input id="add_service_qty" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ old('kind') === 'scheduled_service' ? old('qty', 1) : 1 }}" required>
                        </div>
                        <div>
                            <x-input-label for="add_service_unit_price" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" />
                            <x-money-input id="add_service_unit_price" name="unit_price" :value="$scheduledServiceUnitPrice" :currency="$currencyCode" :badge="$currencySymbol" :min="$currencyMinimumUnit" required data-money-skip="1" />
                        </div>
                        <div>
                            <x-input-label for="add_service_provider" :value="ui_phrase('Service Provider / Vendor')" />
                            <input id="add_service_provider" name="vendor_provider_item_name" class="app-input" maxlength="255" value="{{ old('kind') === 'scheduled_service' ? old('vendor_provider_item_name') : '' }}">
                        </div>
                        <div>
                            <x-input-label for="add_service_confirmation" :value="ui_phrase('Confirmation Number (Optional)')" />
                            <input id="add_service_confirmation" name="confirmation_number" class="app-input" maxlength="255" value="{{ old('kind') === 'scheduled_service' ? old('confirmation_number') : '' }}">
                        </div>
                        <div class="md:col-span-2">
                            <x-input-label for="add_service_notes" :value="ui_phrase('Notes')" />
                            <textarea id="add_service_notes" name="notes" rows="2" class="app-input">{{ old('kind') === 'scheduled_service' ? old('notes') : '' }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                                <input type="checkbox" name="service_already_provided" value="1" @checked(old('kind') === 'scheduled_service' && old('service_already_provided')) class="mt-1">
                                <span>{{ ui_phrase('Service Already Provided') }}</span>
                            </label>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Select this when the chosen booking day is in the past and the service has already been delivered.') }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">{{ ui_phrase('Add Service to Booking') }}</button>
                    </div>
                </fieldset>
            </form>
        </x-ui.section-card>
    </div>

    <div id="extras-panel-additional-charge" role="tabpanel" aria-labelledby="extras-tab-additional-charge" data-extras-panel="additional_charge" @if ($activeExtrasTab !== 'additional_charge') hidden @endif>
    <x-ui.section-card :title="ui_phrase('Add Additional Charge')" :description="ui_phrase('Use this for a charge that does not require vendor booking, confirmation, dispatch, or a voucher.')">
        <form method="POST" action="{{ route('bookings.extras.store', $booking) }}" class="space-y-4" data-booking-extra-ajax data-modal="add-booking-extras">
            @csrf
            <input type="hidden" name="kind" value="additional_charge">
            <fieldset data-extras-fields="additional_charge" @disabled($activeExtrasTab !== 'additional_charge') class="min-w-0 space-y-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-input-label for="charge_description" :value="ui_phrase('Description')" />
                    <input id="charge_description" name="description" class="app-input" maxlength="255" value="{{ old('kind') === 'additional_charge' ? old('description') : '' }}" required>
                </div>
                <div>
                    <x-input-label for="charge_day" :value="ui_phrase('Booking Day')" />
                    <select id="charge_day" name="day_number" class="app-input" required>
                        @foreach ($serviceDayOptions as $dayNumber => $serviceDayDate)
                            @if ($serviceDayDate)
                                <option value="{{ $dayNumber }}" @selected((string) old('day_number', '1') === (string) $dayNumber)>{{ ui_phrase('Day :day', ['day' => $dayNumber]) }} — {{ $serviceDayDate }}</option>
                            @endif
                        @endforeach
                    </select>
                    @if ($serviceDayOptions->filter()->isEmpty())
                        <p class="mt-1 text-xs text-red-600">{{ ui_phrase('Booking travel date is required to select a service day.') }}</p>
                    @else
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Select the day when this charge applies.') }}</p>
                    @endif
                </div>
                <div>
                    <x-input-label for="charge_qty" :value="ui_phrase('Quantity')" />
                    <input id="charge_qty" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ old('kind') === 'additional_charge' ? old('qty', 1) : 1 }}" required>
                </div>
                <div>
                    <x-input-label for="charge_unit_price" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" />
                    <x-money-input id="charge_unit_price" name="unit_price" :value="$additionalChargeUnitPrice" :currency="$currencyCode" :badge="$currencySymbol" :min="$currencyMinimumUnit" required />
                </div>
                <div class="md:col-span-2">
                    <x-input-label for="charge_reason" :value="ui_phrase('Reason')" />
                    <textarea id="charge_reason" name="reason" rows="2" class="app-input">{{ old('kind') === 'additional_charge' ? old('reason') : '' }}</textarea>
                </div>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('This charge is recorded immediately and follows the booking invoice workflow.') }}</p>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">{{ ui_phrase('Add Additional Charge') }}</button>
            </div>
            </fieldset>
        </form>
    </x-ui.section-card>
    </div>

        </div>
        <div class="mt-4 flex justify-end border-t border-gray-200 pt-4 dark:border-gray-700">
            <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'add-booking-extras')">{{ ui_phrase('Close') }}</button>
        </div>
    </div>
    @if ($errors->any() && in_array(old('kind'), ['scheduled_service', 'additional_charge'], true))
        <span class="hidden" x-init="$nextTick(() => $dispatch('open-modal', 'add-booking-extras'))"></span>
    @endif
</x-modal>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const extrasTabs = Array.from(document.querySelectorAll('[data-extras-tab]'));
    const extrasPanels = Array.from(document.querySelectorAll('[data-extras-panel]'));
    const activateExtrasTab = (key) => {
        extrasTabs.forEach((tab) => {
            const active = tab.dataset.extrasTab === key;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
        });
        extrasPanels.forEach((panel) => {
            const active = panel.dataset.extrasPanel === key;
            panel.hidden = !active;
            const fieldset = panel.querySelector('[data-extras-fields]');
            if (fieldset) fieldset.disabled = !active;
        });
    };
    extrasTabs.forEach((tab) => tab.addEventListener('click', () => activateExtrasTab(tab.dataset.extrasTab)));

    const scheduledForm = document.querySelector('[data-scheduled-service-form]');
    if (scheduledForm) {
        const category = document.getElementById('add_service_category');
        const selector = document.getElementById('add_service_selector');
        const source = document.getElementById('add_service_source');
        const serviceEntry = document.getElementById('add_service_entry');
        const results = document.getElementById('add_service_catalog_options');
        const feedback = document.getElementById('add_service_catalog_feedback');
        const formatHint = document.getElementById('add_service_format_hint');
        const itemId = document.getElementById('add_service_catalog_item_id');
        const vendorId = document.getElementById('add_service_vendor_id');
        const description = document.getElementById('add_service_description');
        const provider = document.getElementById('add_service_provider');
        const unitPrice = document.getElementById('add_service_unit_price');
        const day = document.getElementById('add_service_day');
        let scheduledCatalogItems = [];
        let scheduledDebounce;
        let scheduledRequest;
        let selectedCatalogItem = null;
        let manualDescriptionTouched = false;

        const setScheduledFeedback = (message) => { feedback.textContent = message; };
        const updateFormatHint = () => {
            const formats = {
                hotels: @json(ui_phrase('Format: Hotel name · Room name · Region')),
                activities: @json(ui_phrase('Format: Vendor · Activity name · Region')),
                island_transfers: 'Format: Vendor · Source – Destination · Transfer type',
                food_beverages: @json(ui_phrase('Format: Vendor · Menu/Package · Meal period · Region')),
                transports: @json(ui_phrase('Format: Brand · Transport name · Vendor')),
                tourist_attractions: @json(ui_phrase('Format: Place name · Region')),
            };
            formatHint.textContent = formats[category.value] || @json(ui_phrase('Select a category to see the recommended service format.'));
        };
        const clearScheduledSelection = () => {
            itemId.value = '';
            vendorId.value = '';
            selectedCatalogItem = null;
            description.value = '';
            provider.value = '';
            unitPrice.value = '';
        };
        const hideCatalogResults = () => {
            results.classList.add('hidden');
            selector.setAttribute('aria-expanded', 'false');
        };
        const renderCatalogResults = (items) => {
            results.replaceChildren();
            items.forEach((item) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.setAttribute('role', 'option');
                option.className = 'flex w-full flex-col gap-1 rounded-md px-3 py-2 text-left transition hover:bg-gray-50 focus:bg-gray-50 focus:outline-none dark:hover:bg-gray-800 dark:focus:bg-gray-800';
                const title = document.createElement('span');
                title.className = 'text-sm font-semibold text-gray-800 dark:text-gray-100';
                title.textContent = item.label;
                const details = document.createElement('span');
                details.className = 'text-xs text-gray-500 dark:text-gray-400';
                details.textContent = [item.category === 'hotels' ? '' : item.vendor_name, item.location].filter(Boolean).join(' · ') || @json(ui_phrase('Reference service'));
                const price = document.createElement('span');
                price.className = 'text-xs font-medium text-gray-600 dark:text-gray-300';
                price.textContent = Number(item.default_price) > 0
                    ? `${item.currency_code} ${new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(Number(item.default_price))}`
                    : @json(ui_phrase('Price to be entered'));
                option.append(title, details, price);
                option.addEventListener('click', () => selectCatalogItem(item));
                results.append(option);
            });
            if (items.length) {
                const hint = document.createElement('p');
                hint.className = 'border-t border-gray-100 px-3 py-2 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400';
                hint.textContent = @json(ui_phrase('Select a reference above, or keep typing to add a new service.'));
                results.append(hint);
                results.classList.remove('hidden');
                selector.setAttribute('aria-expanded', 'true');
            } else {
                hideCatalogResults();
            }
        };
        const selectCatalogItem = (item) => {
            selectedCatalogItem = item;
            source.value = 'catalog';
            itemId.value = item.id;
            vendorId.value = item.vendor_id || '';
            serviceEntry.value = [item.label, item.vendor_name, item.location].filter(Boolean).join(', ');
            selector.value = serviceEntry.value;
            description.value = item.label;
            description.readOnly = true;
            provider.value = item.vendor_name || '';
            unitPrice.value = item.default_price > 0 ? item.default_price : '';
            setScheduledFeedback(@json(ui_phrase('Reference selected. Service details and reference price have been filled in.')));
            hideCatalogResults();
        };
        const loadScheduledServices = async (restoreId = '') => {
            const selectedCategory = category.value;
            scheduledCatalogItems = [];
            if (!selectedCategory) {
                clearScheduledSelection();
                hideCatalogResults();
                setScheduledFeedback(@json(ui_phrase('Choose a service category to search its references.')));
                return;
            }

            scheduledRequest?.abort();
            scheduledRequest = new AbortController();
            const params = new URLSearchParams({ category: selectedCategory, q: selector.value.trim() });
            const serviceDate = day.selectedOptions[0]?.dataset.serviceDate;
            if (serviceDate) params.set('service_date', serviceDate);
            if (selector.value.trim().length < 2) {
                hideCatalogResults();
                setScheduledFeedback(@json(ui_phrase('Type at least two characters to search the service catalog.')));
                return;
            }
            setScheduledFeedback(@json(ui_phrase('Searching matching services...')));

            try {
                const response = await fetch(`${scheduledForm.dataset.serviceCatalogUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: scheduledRequest.signal,
                });
                if (!response.ok) throw new Error('catalog');
                const payload = await response.json();
                scheduledCatalogItems = Array.isArray(payload.items) ? payload.items : [];
                renderCatalogResults(scheduledCatalogItems);
                setScheduledFeedback(scheduledCatalogItems.length
                    ? @json(ui_phrase('References found. Choose the closest match or continue typing to create a new service.'))
                    : @json(ui_phrase('No matching reference found. You can continue with a new service entry.')));
                if (restoreId) {
                    const restored = scheduledCatalogItems.find((item) => String(item.id) === String(restoreId));
                    if (restored) selectCatalogItem(restored);
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    hideCatalogResults();
                    setScheduledFeedback(@json(ui_phrase('Unable to load service references. Please try again.')));
                }
            }
        };

        const updateManualSelection = () => {
            selectedCatalogItem = null;
            source.value = 'manual';
            itemId.value = '';
            vendorId.value = '';
            serviceEntry.value = selector.value.trim();
            description.readOnly = false;
            if (!manualDescriptionTouched) {
                description.value = selector.value.trim();
            }
            provider.value = '';
            unitPrice.value = '';
        };
        selector.addEventListener('input', () => {
            updateManualSelection();
            clearTimeout(scheduledDebounce);
            scheduledDebounce = setTimeout(() => loadScheduledServices(), 300);
        });
        selector.addEventListener('focus', () => {
            if (scheduledCatalogItems.length) renderCatalogResults(scheduledCatalogItems);
        });
        selector.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') hideCatalogResults();
        });
        document.addEventListener('click', (event) => {
            if (!results.contains(event.target) && event.target !== selector) hideCatalogResults();
        });
        description.addEventListener('input', () => {
            if (source.value === 'manual') manualDescriptionTouched = true;
        });
        category.addEventListener('change', () => {
            updateFormatHint();
            selector.value = '';
            manualDescriptionTouched = false;
            clearScheduledSelection();
            hideCatalogResults();
            loadScheduledServices();
        });
        day.addEventListener('change', () => {
            if (category.value === 'hotels' && selectedCatalogItem) loadScheduledServices(itemId.value);
        });
        scheduledForm.addEventListener('submit', (event) => {
            if (!description.value.trim()) {
                event.preventDefault();
                setScheduledFeedback(@json(ui_phrase('Enter a service name before continuing.')));
                selector.focus();
            }
        });

        updateFormatHint();
        if (selector.value && !itemId.value) updateManualSelection();
        if (category.value && selector.value.trim().length >= 2) {
            loadScheduledServices(@json(old('kind') === 'scheduled_service' ? old('catalog_item_id', '') : ''));
        }
    }


});
</script>
@endpush
