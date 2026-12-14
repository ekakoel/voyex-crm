@extends('layouts.master')

@section('page_title', ui_phrase('Booking Extras'))
@section('page_subtitle', ui_phrase('Record services and charges added after the original quotation and booking.'))
@section('page_actions')
    <a href="{{ route('bookings.edit', $booking) }}" class="btn-secondary">{{ ui_phrase('Back to Edit Booking') }}</a>
    <a href="{{ route('bookings.show', $booking) }}" class="btn-ghost">{{ ui_phrase('View Booking') }}</a>
@endsection

@section('content')
<div class="app-card-stack module-page">
    <x-ui.section-card :title="ui_phrase('Add Operational Service')" :description="ui_phrase('Use this for an extra service that requires provider confirmation and a voucher.')">
        <form method="POST" action="{{ route('bookings.extras.store', $booking) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="kind" value="operational_service">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-input-label for="service_description" :value="ui_phrase('Service Description')" />
                    <input id="service_description" name="description" class="app-input" maxlength="255" value="{{ old('description') }}" required>
                </div>
                <div>
                    <x-input-label for="service_date" :value="ui_phrase('Service Date')" />
                    <input id="service_date" name="service_date" type="date" class="app-input" value="{{ old('service_date') }}" required>
                </div>
                <div>
                    <x-input-label for="service_qty" :value="ui_phrase('Quantity')" />
                    <input id="service_qty" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ old('qty', 1) }}" required>
                </div>
                <div>
                    <x-input-label for="service_unit_price" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" />
                    <x-money-input id="service_unit_price" name="unit_price" :value="old('unit_price', 0)" :currency="$currencyCode" :badge="$currencySymbol" min="0.01" step="0.01" required />
                </div>
                <div>
                    <x-input-label for="vendor_id" :value="ui_phrase('Vendor (Optional)')" />
                    <select id="vendor_id" name="vendor_id" class="app-input">
                        <option value="">{{ ui_phrase('Not linked') }}</option>
                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor->id }}" @selected((string) old('vendor_id') === (string) $vendor->id)>{{ $vendor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="service_provider" :value="ui_phrase('Service Provider / Vendor')" />
                    <input id="service_provider" name="vendor_provider_item_name" class="app-input" maxlength="255" value="{{ old('vendor_provider_item_name') }}" required>
                </div>
                <div>
                    <x-input-label for="contacted_person_name" :value="ui_phrase('Provider Contact Person')" />
                    <input id="contacted_person_name" name="contacted_person_name" class="app-input" maxlength="255" value="{{ old('contacted_person_name') }}" required>
                </div>
                <div>
                    <x-input-label for="contact_channel" :value="ui_phrase('Contact Channel')" />
                    <select id="contact_channel" name="contact_channel" class="app-input" required>
                        @foreach (['phone', 'email', 'whatsapp', 'other'] as $channel)
                            <option value="{{ $channel }}" @selected(old('contact_channel', 'whatsapp') === $channel)>{{ ui_phrase(ucfirst($channel)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="contact_value" :value="ui_phrase('Provider Contact')" />
                    <input id="contact_value" name="contact_value" class="app-input" maxlength="255" value="{{ old('contact_value') }}">
                </div>
                <div>
                    <x-input-label for="confirmation_number" :value="ui_phrase('Confirmation Number')" />
                    <input id="confirmation_number" name="confirmation_number" class="app-input" maxlength="255" value="{{ old('confirmation_number') }}" required>
                </div>
                <div>
                    <x-input-label for="pax_adult" :value="ui_phrase('Adult Pax')" />
                    <input id="pax_adult" name="pax_adult" type="number" min="0" class="app-input" value="{{ old('pax_adult', 0) }}">
                </div>
                <div>
                    <x-input-label for="pax_child" :value="ui_phrase('Child Pax')" />
                    <input id="pax_child" name="pax_child" type="number" min="0" class="app-input" value="{{ old('pax_child', 0) }}">
                </div>
                <div class="md:col-span-2">
                    <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="service_already_provided" value="1" @checked(old('service_already_provided')) class="mt-1">
                        <span>{{ ui_phrase('Service Already Provided') }}</span>
                    </label>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Required when the service date is in the past. The service and voucher will be recorded as completed and used.') }}</p>
                </div>
                <div class="md:col-span-2">
                    <x-input-label for="service_notes" :value="ui_phrase('Notes')" />
                    <textarea id="service_notes" name="notes" rows="2" class="app-input">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">{{ ui_phrase('Add Operational Service') }}</button>
            </div>
        </form>
    </x-ui.section-card>

    <x-ui.section-card :title="ui_phrase('Add Additional Charge')" :description="ui_phrase('Use this for a charge that does not require vendor booking, confirmation, dispatch, or a voucher.')">
        <form method="POST" action="{{ route('bookings.extras.store', $booking) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="kind" value="additional_charge">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-input-label for="charge_description" :value="ui_phrase('Description')" />
                    <input id="charge_description" name="description" class="app-input" maxlength="255" value="{{ old('kind') === 'additional_charge' ? old('description') : '' }}" required>
                </div>
                <div>
                    <x-input-label for="charge_qty" :value="ui_phrase('Quantity')" />
                    <input id="charge_qty" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ old('kind') === 'additional_charge' ? old('qty', 1) : 1 }}" required>
                </div>
                <div>
                    <x-input-label for="charge_unit_price" :value="ui_phrase('Unit Price') . ' (' . $currencyCode . ')'" />
                    <x-money-input id="charge_unit_price" name="unit_price" :value="old('kind') === 'additional_charge' ? old('unit_price', 0) : 0" :currency="$currencyCode" :badge="$currencySymbol" min="0.01" step="0.01" required />
                </div>
                <div class="md:col-span-2">
                    <x-input-label for="charge_reason" :value="ui_phrase('Reason')" />
                    <textarea id="charge_reason" name="reason" rows="2" class="app-input">{{ old('kind') === 'additional_charge' ? old('reason') : '' }}</textarea>
                </div>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('The charge is saved as a draft adjustment and must pass approval before it affects an invoice.') }}</p>
            <div class="flex justify-end">
                <button type="submit" class="btn-primary">{{ ui_phrase('Add Additional Charge') }}</button>
            </div>
        </form>
    </x-ui.section-card>

    <x-ui.section-card :title="ui_phrase('Operational Services Added After Booking')">
        @if ($extraItems->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('No post-booking operational services have been added.') }}</p>
        @else
            <div class="responsive-data-shell">
                <div class="responsive-data-mobile space-y-3">
                    @foreach ($extraItems as $item)
                        <div class="responsive-item-card app-card p-3 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold text-sm">{{ $item->description }}</div>
                                <x-ui.status-badge :status="$item->status" size="xs" />
                            </div>
                            <div class="text-xs text-gray-500">{{ \App\Support\DateTimeDisplay::date($item->service_date) }} · {{ ui_phrase('Qty') }} {{ $item->qty }}</div>
                            <div class="text-xs text-gray-500">{{ ui_phrase('Vendor') }}: {{ $item->vendor?->name ?: '-' }}</div>
                            <div class="text-xs text-gray-500">{{ ui_phrase('Confirmation Number') }}: {{ $item->latestBookingLog?->confirmation_number ?: '-' }}</div>
                            <x-ui.transaction-money :amount="(float) $item->total" :quotation="$booking->quotation" />
                            @if (! in_array((string) $item->status, ['used', 'cancelled', 'not_used'], true))
                                <form method="POST" action="{{ route('bookings.extras.cancel', [$booking, $item]) }}" class="space-y-2">
                                    @csrf
                                    <input name="reason" class="app-input" placeholder="{{ ui_phrase('Cancellation reason') }}" required>
                                    <div>
                                        <x-input-label :value="ui_phrase('Cancellation Fee')" />
                                        <x-money-input name="cancellation_fee" :value="0" :currency="$currencyCode" :badge="$currencySymbol" min="0" step="0.01" />
                                    </div>
                                    @if ($item->service_date && $item->service_date->lt(today()))
                                        <label class="flex items-center gap-2 text-xs">
                                            <input type="checkbox" name="service_not_provided" value="1" required>
                                            {{ ui_phrase('Service was not provided') }}
                                        </label>
                                    @endif
                                    <button type="submit" class="btn-secondary">{{ ui_phrase('Cancel Extra Service') }}</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="responsive-data-desktop overflow-x-auto">
                    <table class="app-table w-full">
                        <thead class="table-header">
                            <tr>
                                <th class="px-3 py-2 text-left">{{ ui_phrase('Service Date') }}</th>
                                <th class="px-3 py-2 text-left">{{ ui_phrase('Description') }}</th>
                                <th class="px-3 py-2 text-left">{{ ui_phrase('Vendor') }}</th>
                                <th class="px-3 py-2 text-left">{{ ui_phrase('Confirmation Number') }}</th>
                                <th class="px-3 py-2 text-center">{{ ui_phrase('Qty') }}</th>
                                <th class="px-3 py-2 text-right">{{ ui_phrase('Total') }}</th>
                                <th class="px-3 py-2 text-left">{{ ui_phrase('Status') }}</th>
                                <th class="px-3 py-2 text-right">{{ ui_phrase('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($extraItems as $item)
                                <tr>
                                    <td class="px-3 py-2">{{ \App\Support\DateTimeDisplay::date($item->service_date) }}</td>
                                    <td class="px-3 py-2">{{ $item->description }}</td>
                                    <td class="px-3 py-2">{{ $item->vendor?->name ?: '-' }}</td>
                                    <td class="px-3 py-2">{{ $item->latestBookingLog?->confirmation_number ?: '-' }}</td>
                                    <td class="px-3 py-2 text-center">{{ $item->qty }}</td>
                                    <td class="px-3 py-2 text-right"><x-ui.transaction-money :amount="(float) $item->total" :quotation="$booking->quotation" /></td>
                                    <td class="px-3 py-2"><x-ui.status-badge :status="$item->status" size="xs" /></td>
                                    <td class="px-3 py-2 text-right">
                                        @if (! in_array((string) $item->status, ['used', 'cancelled', 'not_used'], true))
                                            <form method="POST" action="{{ route('bookings.extras.cancel', [$booking, $item]) }}" class="flex justify-end gap-2">
                                                @csrf
                                                <input name="reason" class="app-input max-w-48" placeholder="{{ ui_phrase('Cancellation reason') }}" required>
                                                <div class="min-w-36">
                                                    <x-input-label :value="ui_phrase('Cancellation Fee')" />
                                                    <x-money-input name="cancellation_fee" :value="0" :currency="$currencyCode" :badge="$currencySymbol" min="0" step="0.01" />
                                                </div>
                                                @if ($item->service_date && $item->service_date->lt(today()))
                                                    <label class="flex items-center gap-1 text-xs">
                                                        <input type="checkbox" name="service_not_provided" value="1" required>
                                                        {{ ui_phrase('Service was not provided') }}
                                                    </label>
                                                @endif
                                                <button type="submit" class="btn-secondary">{{ ui_phrase('Cancel') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </x-ui.section-card>
</div>
@endsection
