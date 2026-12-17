@extends('layouts.master')

@section('page_title', ui_phrase('Booking Extras'))
@section('page_subtitle', ui_phrase('Record services and charges added after the original quotation and booking.'))
@section('page_actions')
    <a href="{{ route('bookings.edit', $booking) }}" class="btn-secondary">{{ ui_phrase('Back to Edit Booking') }}</a>
    <a href="{{ route('bookings.show', $booking) }}" class="btn-ghost">{{ ui_phrase('View Booking') }}</a>
@endsection

@section('content')
@php
    $activeExtrasTab = in_array(old('kind'), ['scheduled_service', 'additional_charge'], true)
        ? (old('kind') === 'scheduled_service' ? 'add_service' : 'additional_charge')
        : 'add_service';
    $scheduledServiceUnitPrice = old('kind') === 'scheduled_service' ? old('unit_price', 0) : 0;
    $additionalChargeUnitPrice = old('kind') === 'additional_charge' ? old('unit_price', 0) : 0;
    $bookingExchangeRate = \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);
    $currencyDecimals = \App\Support\Currency::decimalPlaces($currencyCode);
    $currencyMinimumUnit = 1 / (10 ** $currencyDecimals);
@endphp
<div class="app-card-stack module-page">
    <div class="mb-3"><x-ui.transaction-currency-context :quotation="$booking->quotation" class="w-full" /></div>
    <x-ui.section-card :title="ui_phrase('Services Added')">
        @if ($extraItems->isEmpty())
            <x-ui.empty-state :title="ui_phrase('No services added yet.')" :description="ui_phrase('Services added to this booking will appear here.')" />
        @else
            <div class="responsive-data-shell">
                <div class="responsive-data-mobile space-y-3">
                    @foreach ($extraItems as $item)
                        <div class="responsive-item-card app-card p-3 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold text-sm">{{ $item->description }}</div>
                                <x-ui.status-badge :status="$item->status" size="xs" />
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ \App\Support\DateTimeDisplay::date($item->service_date) }} ? {{ ui_phrase('Qty') }} {{ $item->qty }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Vendor') }}: {{ $item->vendor?->name ?: '-' }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Confirmation Number') }}: {{ $item->latestBookingLog?->confirmation_number ?: '-' }}</div>
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.transaction-money :amount="(float) $item->total" :quotation="$booking->quotation" />
                                @if (! in_array((string) $item->status, ['used', 'cancelled', 'not_used'], true))
                                    <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Cancel Extra Service') }}" aria-label="{{ ui_phrase('Cancel Extra Service') }}" x-on:click="$dispatch('open-modal', 'cancel-extra-service-{{ $item->id }}')"><i class="fa-solid fa-ban text-rose-600"></i></button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="responsive-data-desktop overflow-x-auto">
                    <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="table-header">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Service Date') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Description') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Vendor') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Confirmation Number') }}</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Qty') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Total') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Status') }}</th>
                                <th class="actions-compact px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">{{ ui_phrase('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($extraItems as $item)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-3 text-sm">{{ \App\Support\DateTimeDisplay::date($item->service_date) }}</td>
                                    <td class="px-4 py-3 text-sm font-medium">{{ $item->description }}</td>
                                    <td class="px-4 py-3 text-sm">{{ $item->vendor?->name ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm">{{ $item->latestBookingLog?->confirmation_number ?: '-' }}</td>
                                    <td class="px-4 py-3 text-center text-sm">{{ $item->qty }}</td>
                                    <td class="px-4 py-3 text-right text-sm"><x-ui.transaction-money :amount="(float) $item->total" :quotation="$booking->quotation" /></td>
                                    <td class="px-4 py-3"><x-ui.status-badge :status="$item->status" size="xs" /></td>
                                    <td class="actions-compact px-4 py-3 text-right">
                                        @if (! in_array((string) $item->status, ['used', 'cancelled', 'not_used'], true))
                                            <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Cancel Extra Service') }}" aria-label="{{ ui_phrase('Cancel Extra Service') }}" x-on:click="$dispatch('open-modal', 'cancel-extra-service-{{ $item->id }}')"><i class="fa-solid fa-ban text-rose-600"></i></button>
                                        @else
                                            <span class="text-gray-400">?</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @foreach ($extraItems as $item)
                @if (! in_array((string) $item->status, ['used', 'cancelled', 'not_used'], true))
                    <x-modal name="cancel-extra-service-{{ $item->id }}" focusable maxWidth="2xl">
                        <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                            <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                                <div>
                                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Cancel Extra Service') }}</h2>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $item->description }}</p>
                                </div>
                                <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'cancel-extra-service-{{ $item->id }}')"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <form method="POST" action="{{ route('bookings.extras.cancel', [$booking, $item]) }}" class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <x-input-label for="cancel-extra-reason-{{ $item->id }}" :value="ui_phrase('Cancellation reason')" />
                                    <textarea id="cancel-extra-reason-{{ $item->id }}" name="reason" rows="3" class="app-input" required></textarea>
                                </div>
                                <div>
                                    <x-input-label for="cancel-extra-fee-{{ $item->id }}" :value="ui_phrase('Cancellation Fee')" />
                                    <x-money-input id="cancel-extra-fee-{{ $item->id }}" name="cancellation_fee" :value="0" :currency="$currencyCode" :badge="$currencySymbol" min="0" />
                                </div>
                                @if ($item->service_date && $item->service_date->lt(today()))
                                    <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                                        <input type="checkbox" name="service_not_provided" value="1" required class="mt-1">
                                        <span>{{ ui_phrase('Service was not provided') }}</span>
                                    </label>
                                @endif
                                <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                                    <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'cancel-extra-service-{{ $item->id }}')">{{ ui_phrase('Close') }}</button>
                                    <button type="submit" class="btn-danger">{{ ui_phrase('Cancel Extra Service') }}</button>
                                </div>
                            </form>
                        </div>
                    </x-modal>
                @endif
            @endforeach
        @endif
    </x-ui.section-card>
    @if ($extraCharges->isNotEmpty())
        <x-ui.section-card :title="ui_phrase('Additional Charges')" :description="ui_phrase('Review and edit additional charges while the booking remains open.')">
            <div class="responsive-data-shell">
                <div class="responsive-data-mobile space-y-3">
                    @foreach ($extraCharges as $charge)
                        <div class="responsive-item-card app-card p-3 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-semibold text-sm">{{ $charge->title }}</p>
                                <x-ui.status-badge :status="$charge->status" size="xs" />
                            </div>
                            <p class="text-xs text-gray-500">{{ ui_phrase('Booking Day') }}: {{ data_get($charge->metadata, 'day_number') ? ui_phrase('Day :day', ['day' => (int) data_get($charge->metadata, 'day_number')]) : '-' }} · {{ data_get($charge->metadata, 'service_date') ? \App\Support\DateTimeDisplay::date(data_get($charge->metadata, 'service_date')) : '-' }}</p>
                            <p class="text-xs text-gray-500">{{ ui_phrase('Qty') }} {{ (int) data_get($charge->metadata, 'quantity', 1) }} · {{ $charge->reason }}</p>
                            <div class="flex items-center justify-between">
                                <x-ui.transaction-money :amount="(float) ($charge->calculated_amount ?? $charge->amount)" :quotation="$booking->quotation" />
                                @if (! $charge->generatedInvoice || $charge->generatedInvoice->isEditable())
                                    <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Edit Additional Charge') }}" aria-label="{{ ui_phrase('Edit Additional Charge') }}" x-on:click="$dispatch('open-modal', 'edit-extra-charge-{{ $charge->id }}')"><i class="fa-solid fa-pen"></i></button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="responsive-data-desktop overflow-x-auto">
                    <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="table-header"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase">{{ ui_phrase('Booking Day') }}</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">{{ ui_phrase('Description') }}</th><th class="px-4 py-3 text-center text-xs font-semibold uppercase">{{ ui_phrase('Qty') }}</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase">{{ ui_phrase('Total') }}</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase">{{ ui_phrase('Status') }}</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase">{{ ui_phrase('Actions') }}</th></tr></thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($extraCharges as $charge)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-3 text-sm"><span class="font-medium">{{ data_get($charge->metadata, 'day_number') ? ui_phrase('Day :day', ['day' => (int) data_get($charge->metadata, 'day_number')]) : '-' }}</span><span class="mt-1 block text-xs text-gray-500">{{ data_get($charge->metadata, 'service_date') ? \App\Support\DateTimeDisplay::date(data_get($charge->metadata, 'service_date')) : '-' }}</span></td>
                                    <td class="px-4 py-3 text-sm"><span class="font-medium">{{ $charge->title }}</span><span class="mt-1 block text-xs text-gray-500">{{ $charge->reason }}</span></td>
                                    <td class="px-4 py-3 text-center text-sm">{{ (int) data_get($charge->metadata, 'quantity', 1) }}</td>
                                    <td class="px-4 py-3 text-right text-sm"><x-ui.transaction-money :amount="(float) ($charge->calculated_amount ?? $charge->amount)" :quotation="$booking->quotation" /></td>
                                    <td class="px-4 py-3"><x-ui.status-badge :status="$charge->status" size="xs" /></td>
                                    <td class="px-4 py-3 text-right">
                                        @if (! $charge->generatedInvoice || $charge->generatedInvoice->isEditable())
                                            <button type="button" class="btn-ghost-sm" title="{{ ui_phrase('Edit Additional Charge') }}" aria-label="{{ ui_phrase('Edit Additional Charge') }}" x-on:click="$dispatch('open-modal', 'edit-extra-charge-{{ $charge->id }}')"><i class="fa-solid fa-pen"></i></button>
                                        @else
                                            <span class="text-xs text-gray-500">{{ ui_phrase('Invoiced') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @foreach ($extraCharges as $charge)
                @if (! $charge->generatedInvoice || $charge->generatedInvoice->isEditable())
                    @php
                        $chargeQuantity = max(1, (int) data_get($charge->metadata, 'quantity', 1));
                        $chargeDayNumber = (int) data_get($charge->metadata, 'day_number', 0);
                        $chargeDayDate = $serviceDayOptions->get($chargeDayNumber);
                        $chargeUnitPrice = (float) data_get($charge->metadata, 'unit_price_idr', (float) ($charge->calculated_amount ?? $charge->amount) / $chargeQuantity) / max($bookingExchangeRate, 0.00000001);
                    @endphp
                    <x-modal name="edit-extra-charge-{{ $charge->id }}" focusable maxWidth="2xl">
                        <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                            <div class="flex items-start justify-between border-b border-gray-200 pb-4 dark:border-gray-700">
                                <div><h2 class="text-lg font-semibold">{{ ui_phrase('Edit Additional Charge') }}</h2><p class="mt-1 text-sm text-gray-500">{{ $charge->title }}</p></div>
                                <button type="button" class="btn-ghost-sm" aria-label="{{ ui_phrase('Close') }}" x-on:click="$dispatch('close-modal', 'edit-extra-charge-{{ $charge->id }}')"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                            <form method="POST" action="{{ route('bookings.extras.charges.update', [$booking, $charge]) }}" class="mt-4 space-y-4">
                                @csrf
                                @method('PATCH')
                                <div><x-input-label for="extra-charge-description-{{ $charge->id }}" :value="ui_phrase('Description')" /><input id="extra-charge-description-{{ $charge->id }}" name="description" class="app-input" maxlength="255" value="{{ $charge->title }}" required></div>
                                <div>
                                    <x-input-label for="extra-charge-day-{{ $charge->id }}" :value="ui_phrase('Booking Day')" />
                                    <select id="extra-charge-day-{{ $charge->id }}" name="day_number" class="app-input" required>
                                        <option value="" @selected(! $chargeDayDate)>{{ ui_phrase('Select a booking day') }}</option>
                                        @foreach ($serviceDayOptions as $dayNumber => $serviceDayDate)
                                            @if ($serviceDayDate)
                                                <option value="{{ $dayNumber }}" @selected($chargeDayNumber === (int) $dayNumber)>{{ ui_phrase('Day :day', ['day' => $dayNumber]) }} — {{ $serviceDayDate }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div><x-input-label for="extra-charge-qty-{{ $charge->id }}" :value="ui_phrase('Quantity')" /><input id="extra-charge-qty-{{ $charge->id }}" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ $chargeQuantity }}" required></div>
                                    <div><x-input-label for="extra-charge-price-{{ $charge->id }}" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" /><x-money-input id="extra-charge-price-{{ $charge->id }}" name="unit_price" :value="$chargeUnitPrice" :currency="$currencyCode" :badge="$currencySymbol" :min="$currencyMinimumUnit" required /></div>
                                </div>
                                <div><x-input-label for="extra-charge-reason-{{ $charge->id }}" :value="ui_phrase('Reason')" /><textarea id="extra-charge-reason-{{ $charge->id }}" name="reason" rows="2" class="app-input">{{ $charge->reason }}</textarea></div>
                                <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700"><button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'edit-extra-charge-{{ $charge->id }}')">{{ ui_phrase('Close') }}</button><button type="submit" class="btn-primary">{{ ui_phrase('Save Changes') }}</button></div>
                            </form>
                        </div>
                    </x-modal>
                @endif
            @endforeach
        </x-ui.section-card>
    @endif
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
                            <input id="add_service_selector" type="text" class="app-input" maxlength="255" autocomplete="off" list="add_service_catalog_options" placeholder="{{ ui_phrase('Service name, vendor, location') }}" value="{{ old('kind') === 'scheduled_service' ? old('service_entry') : '' }}" required>
                            <datalist id="add_service_catalog_options"></datalist>
                            <p id="add_service_catalog_feedback" class="mt-1 text-xs text-gray-500 dark:text-gray-400" aria-live="polite">{{ ui_phrase('Type service name, vendor, and location separated by commas. Matching services will appear as references.') }}</p>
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
        <form method="POST" action="{{ route('bookings.extras.store', $booking) }}" class="space-y-4">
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
@endsection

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
        const clearScheduledSelection = () => {
            itemId.value = '';
            vendorId.value = '';
            selectedCatalogItem = null;
            description.value = '';
            provider.value = '';
            unitPrice.value = '';
        };
        const loadScheduledServices = async (restoreId = '') => {
            const selectedCategory = category.value;
            results.innerHTML = '';
            scheduledCatalogItems = [];
            if (!selectedCategory) {
                clearScheduledSelection();
                setScheduledFeedback(@json(ui_phrase('Choose a category to load active services.')));
                return;
            }

            scheduledRequest?.abort();
            scheduledRequest = new AbortController();
            const parsedEntry = selector.value.split(',').map((part) => part.trim()).filter(Boolean);
            const params = new URLSearchParams({ category: selectedCategory, q: parsedEntry[0] || '' });
            const serviceDate = day.selectedOptions[0]?.dataset.serviceDate;
            if (serviceDate) params.set('service_date', serviceDate);
            setScheduledFeedback(@json(ui_phrase('Loading services...')));

            try {
                const response = await fetch(`${scheduledForm.dataset.serviceCatalogUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: scheduledRequest.signal,
                });
                if (!response.ok) throw new Error('catalog');
                const payload = await response.json();
                scheduledCatalogItems = Array.isArray(payload.items) ? payload.items : [];
                scheduledCatalogItems.forEach((item) => {
                    const vendorSuffix = item.vendor_name ? `, ${item.vendor_name}` : '';
                    const priceSuffix = Number(item.default_price) > 0
                        ? ` · ${item.currency_code} ${new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(Number(item.default_price))}`
                        : '';
                    const locationSuffix = item.location ? `, ${item.location}` : '';
                    const entryLabel = `${item.label}${vendorSuffix}${locationSuffix}`;
                    const option = new Option(entryLabel);
                    option.dataset.serviceId = String(item.id);
                    option.dataset.price = String(item.default_price || '');
                    option.dataset.vendorId = String(item.vendor_id || '');
                    option.dataset.vendorName = item.vendor_name || '';
                    results.append(option);
                });
                setScheduledFeedback(scheduledCatalogItems.length
                    ? @json(ui_phrase('Matching active services are shown as references. If none match, the typed service will be added to this booking.'))
                    : @json(ui_phrase('No matching active service. The typed service will be added to this booking.')));
                if (restoreId && scheduledCatalogItems.some((item) => String(item.id) === String(restoreId))) {
                    const restored = scheduledCatalogItems.find((item) => String(item.id) === String(restoreId));
                    selector.value = [restored.label, restored.vendor_name, restored.location].filter(Boolean).join(', ');
                }
                updateSelection();
            } catch (error) {
                if (error.name !== 'AbortError') setScheduledFeedback(@json(ui_phrase('Unable to load services. Try again.')));
            }
        };

        const updateSelection = () => {
            const entry = selector.value.split(',').map((part) => part.trim()).filter(Boolean);
            const normalizedEntry = entry.map((part) => part.toLocaleLowerCase());
            const matchedOption = Array.from(results.options).find((option) => {
                const optionParts = option.value.split(',').map((part) => part.trim().toLocaleLowerCase());
                return normalizedEntry.length > 0
                    && normalizedEntry[0] === optionParts[0]
                    && (!normalizedEntry[1] || normalizedEntry[1] === optionParts[1])
                    && (!normalizedEntry[2] || optionParts.slice(2).join(', ') === normalizedEntry.slice(2).join(', '));
            });
            const selected = matchedOption
                ? scheduledCatalogItems.find((item) => String(item.id) === matchedOption.dataset.serviceId)
                : null;
            selectedCatalogItem = selected || null;
            source.value = selected ? 'catalog' : 'manual';
            serviceEntry.value = selector.value.trim();
            itemId.value = selected?.id || '';
            vendorId.value = selected?.vendor_id || '';
            description.readOnly = Boolean(selected);
            if (selected || !manualDescriptionTouched) {
                description.value = selected ? selected.label : (entry[0] || '');
            }
            if (selected) manualDescriptionTouched = false;
            provider.value = selected ? (selected.vendor_name || entry[1] || '') : (entry[1] || '');
            unitPrice.value = selected && selected.default_price > 0 ? selected.default_price : '';
            if (! selected && entry.length) {
                setScheduledFeedback(@json(ui_phrase('No matching catalog item. The service details will be saved with this booking.')));
            }
        };
        selector.addEventListener('input', () => {
            updateSelection();
            clearTimeout(scheduledDebounce);
            scheduledDebounce = setTimeout(() => loadScheduledServices(itemId.value), 250);
        });
        selector.addEventListener('change', updateSelection);
        description.addEventListener('input', () => {
            if (source.value === 'manual') manualDescriptionTouched = true;
        });
        category.addEventListener('change', () => {
            selector.value = '';
            manualDescriptionTouched = false;
            clearScheduledSelection();
            loadScheduledServices();
        });
        day.addEventListener('change', () => {
            if (category.value === 'hotels') loadScheduledServices(itemId.value);
        });
        scheduledForm.addEventListener('submit', (event) => {
            if (!description.value.trim()) {
                event.preventDefault();
                setScheduledFeedback(@json(ui_phrase('Enter a service name before continuing.')));
                selector.focus();
            }
        });

        if (selector.value) updateSelection();
        if (category.value) {
            loadScheduledServices(@json(old('kind') === 'scheduled_service' ? old('catalog_item_id', '') : ''));
        }
    }


});
</script>
@endpush
