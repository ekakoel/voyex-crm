                @foreach ($bookingExtraItems as $extraItem)
                    @php
                        $extraLog = $extraItem->latestBookingLog;
                        $extraVoucher = $extraItem->voucher;
                        $extraSnapshot = data_get($extraItem->serviceable_meta, 'catalog_snapshot', []);
                        $extraProvider = trim((string) ($extraLog?->vendor_provider_item_name ?? '')) ?: trim((string) ($extraItem->vendor?->name ?? ''));
                        $extraLocation = trim((string) data_get($extraSnapshot, 'location', ''));
                        $extraCategoryLabel = match ((string) data_get($extraSnapshot, 'category', '')) {
                            'hotels' => ui_phrase('Hotel'),
                            'activities' => ui_phrase('Activity'),
                            'island_transfers' => ui_phrase('Island Transfer'),
                            'food_beverages' => ui_phrase('Food & Beverage'),
                            'transports' => ui_phrase('Transport'),
                            'tourist_attractions' => ui_phrase('Tourist Attraction'),
                            default => ui_phrase('Service'),
                        };
                        $extraAdultCount = (int) ($extraLog?->pax_adult ?? $defaultPaxAdult);
                        $extraChildCount = (int) ($extraLog?->pax_child ?? $defaultPaxChild);
                        $extraServiceDescription = $extraCategoryLabel . ': ' . trim((string) $extraItem->description)
                            . ' - ' . ($extraProvider !== '' ? $extraProvider : '-')
                            . ' - ' . ui_phrase('Adult') . ': ' . $extraAdultCount
                            . ' / ' . ui_phrase('Children') . ': ' . $extraChildCount;
                        $extraServiceAdjustment = $extraItem->adjustments
                            ->where('adjustment_type', 'additional_service')
                            ->whereIn('status', ['approved', 'applied'])
                            ->sortByDesc('id')
                            ->first();
                        $extraAdjustmentInvoice = $extraServiceAdjustment?->generatedInvoice;
                        $extraCanCancel = ! in_array((string) $extraItem->status, [\App\Models\BookingItem::STATUS_USED, \App\Models\BookingItem::STATUS_CANCELLED, \App\Models\BookingItem::STATUS_NOT_USED], true);
                        $extraCanEdit = $extraCanCancel && (! $extraAdjustmentInvoice || $extraAdjustmentInvoice->isEditable());
                    @endphp
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $quotationItems->count() + $loop->iteration }}</td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-semibold">{{ $extraItem->day_number ? ui_phrase('Day :day', ['day' => (int) $extraItem->day_number]) : '-' }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ \App\Support\DateTimeDisplay::date($extraItem->service_date) }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{ $extraServiceDescription }}</span>
                                <x-ui.status-badge :status="'Booking Extra'" size="xs" />
                            </div>
                            <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                @if ($extraProvider !== '') <span>{{ ui_phrase('Service Provider / Vendor') }}: {{ $extraProvider }}</span> @endif
                                @if ($extraLocation !== '') <span>{{ ui_phrase('Location') }}: {{ $extraLocation }}</span> @endif
                                <span>{{ ui_phrase('Unit Price') }}: <x-ui.transaction-money :amount="(float) $extraItem->unit_price" :quotation="$booking->quotation" /></span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm"><x-ui.status-badge :status="(string) $extraItem->status" size="xs" /></td>
                        <td class="px-4 py-3 text-sm">{{ $extraLog?->confirmation_number ?: $extraVoucher?->confirmation_code ?: '-' }}</td>
                        <td class="px-4 py-3 text-sm">{{ (int) $extraItem->qty }}</td>
                        <td class="px-4 py-3 text-right text-sm actions-compact">
                            <div class="flex flex-nowrap items-center justify-end gap-2 whitespace-nowrap">
                                @if ($extraVoucher)
                                    <x-ui.status-badge :status="(string) $extraVoucher->status" size="xs" />
                                    <a href="{{ route('booking-items.voucher.pdf', $extraItem) }}" target="_blank" rel="noopener" class="btn-outline-sm" title="{{ ui_phrase('Preview Voucher PDF') }}" aria-label="{{ ui_phrase('Preview Voucher PDF') }}"><i class="fa-solid fa-file-pdf"></i></a>
                                    @if (in_array((string) $extraVoucher->status, [\App\Models\BookingItemVoucher::STATUS_GENERATED, \App\Models\BookingItemVoucher::STATUS_REISSUED], true) && ! in_array((string) $extraItem->status, [\App\Models\BookingItem::STATUS_USED, \App\Models\BookingItem::STATUS_CANCELLED, \App\Models\BookingItem::STATUS_NOT_USED], true))
                                        <form method="POST" action="{{ route('booking-items.voucher.send', $extraItem) }}" class="inline" onsubmit="window.open('{{ route('booking-items.voucher.pdf', $extraItem) }}', '_blank', 'noopener');">
                                            @csrf
                                            <button type="submit" class="btn-outline-sm" title="{{ ui_phrase('Send Voucher') }}" aria-label="{{ ui_phrase('Send Voucher') }}"><i class="fa-solid fa-paper-plane"></i></button>
                                        </form>
                                    @endif
                                @elseif ((string) $extraItem->status === \App\Models\BookingItem::STATUS_BOOKED)
                                    <form method="POST" action="{{ route('booking-items.voucher.generate', $extraItem) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-outline-sm" title="{{ ui_phrase('Generate Voucher') }}" aria-label="{{ ui_phrase('Generate Voucher') }}"><i class="fa-solid fa-ticket"></i></button>
                                    </form>
                                @else
                                    <x-ui.status-badge :status="'unavailable'" size="xs" />
                                @endif
                                @if ($extraCanCancel)
                                    @if ($extraCanEdit)
                                        <button type="button" class="btn-outline-sm" title="{{ ui_phrase('Edit Booking Service') }}" aria-label="{{ ui_phrase('Edit Booking Service') }}" x-on:click="$dispatch('open-modal', 'edit-extra-service-{{ $extraItem->id }}')"><i class="fa-solid fa-pen"></i></button>
                                    @endif
                                    <button type="button" class="btn-outline-sm border-rose-300 text-rose-700" title="{{ ui_phrase('Cancel Extra Service') }}" aria-label="{{ ui_phrase('Cancel Extra Service') }}" x-on:click="$dispatch('open-modal', 'cancel-extra-service-edit-{{ $extraItem->id }}')"><i class="fa-solid fa-ban"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @if ($extraCanEdit && ! in_array((string) $extraItem->status, [\App\Models\BookingItem::STATUS_USED, \App\Models\BookingItem::STATUS_CANCELLED, \App\Models\BookingItem::STATUS_NOT_USED], true))
                        @php
                            $extraCategory = (string) data_get($extraSnapshot, 'category', '');
                            if ($extraCategory === '') {
                                $extraCategory = match (class_basename((string) ($extraItem->serviceable_type ?? ''))) {
                                    'HotelRoom' => 'hotels',
                                    'Activity' => 'activities',
                                    'IslandTransfer' => 'island_transfers',
                                    'FoodBeverage' => 'food_beverages',
                                    'TransportUnit' => 'transports',
                                    'TouristAttraction' => 'tourist_attractions',
                                    default => 'activities',
                                };
                            }
                            $extraCatalogId = (int) data_get($extraSnapshot, 'catalog_id', data_get($extraSnapshot, 'room_id', $extraItem->serviceable_id ?? 0));
                            $extraEntry = implode(', ', array_filter([
                                (string) data_get($extraSnapshot, 'label', $extraItem->description),
                                $extraProvider,
                                $extraLocation,
                            ], fn ($value) => trim((string) $value) !== ''));
                            $extraPrice = round((float) $extraItem->unit_price / $bookingExchangeRate, $activeCurrencyDecimals);
                        @endphp
                        <x-modal name="edit-extra-service-{{ $extraItem->id }}" focusable maxWidth="4xl">
                            <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                                <div class="mb-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Edit Booking Extra Service') }}</h2>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ ui_phrase('Update the service, schedule, price, and vendor details. Its voucher will be reissued to reflect the changes.') }}</p>
                                </div>
                                <form method="POST" action="{{ route('bookings.extras.services.update', [$booking, $extraItem]) }}" class="space-y-4" data-extra-edit-form data-service-catalog-url="{{ route('bookings.extras.catalog', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="kind" value="scheduled_service">
                                    <input type="hidden" name="service_source" value="{{ $extraCatalogId > 0 ? 'catalog' : 'manual' }}" data-edit-source>
                                    <input type="hidden" name="service_entry" value="{{ $extraEntry }}" data-edit-entry>
                                    <input type="hidden" name="catalog_item_id" value="{{ $extraCatalogId > 0 ? $extraCatalogId : '' }}" data-edit-catalog-id>
                                    <input type="hidden" name="vendor_id" value="{{ $extraItem->vendor_id ?: '' }}" data-edit-vendor-id>
                                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                        <div>
                                            <x-input-label :for="'edit-extra-day-'.$extraItem->id" :value="ui_phrase('Booking Day')" />
                                            <select id="{{ 'edit-extra-day-'.$extraItem->id }}" name="day_number" class="app-input" required data-edit-day>
                                                @for ($day = 1; $day <= $bookingDurationDays; $day++)
                                                    @php $editServiceDate = \App\Support\BookingServiceDateResolver::resolve($booking->travel_date, $day); @endphp
                                                    <option value="{{ $day }}" data-service-date="{{ $editServiceDate?->toDateString() }}" @selected((int) ($extraItem->day_number ?: 1) === $day)>{{ ui_phrase('Day :day', ['day' => $day]) }} — {{ $editServiceDate?->toDateString() }}</option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-category-'.$extraItem->id" :value="ui_phrase('Service Category')" />
                                            <select id="{{ 'edit-extra-category-'.$extraItem->id }}" name="service_category" class="app-input" required data-edit-category>
                                                @foreach ($extraServiceCategories as $key => $label)
                                                    <option value="{{ $key }}" @selected($extraCategory === $key)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="md:col-span-2">
                                            <x-input-label :for="'edit-extra-selector-'.$extraItem->id" :value="ui_phrase('Select Service or Add a New One')" />
                                            <input id="{{ 'edit-extra-selector-'.$extraItem->id }}" type="text" class="app-input" maxlength="765" autocomplete="off" list="{{ 'edit-extra-options-'.$extraItem->id }}" value="{{ $extraEntry }}" required data-edit-selector>
                                            <datalist id="{{ 'edit-extra-options-'.$extraItem->id }}" data-edit-options></datalist>
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" aria-live="polite" data-edit-feedback>{{ ui_phrase('Select a matching service or enter a new service name, vendor, and location separated by commas.') }}</p>
                                        </div>
                                        <div class="md:col-span-2">
                                            <x-input-label :for="'edit-extra-description-'.$extraItem->id" :value="ui_phrase('Service Name / Description')" />
                                            <input id="{{ 'edit-extra-description-'.$extraItem->id }}" name="description" class="app-input" maxlength="255" value="{{ $extraItem->description }}" required data-edit-description>
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-qty-'.$extraItem->id" :value="ui_phrase('Quantity')" />
                                            <input id="{{ 'edit-extra-qty-'.$extraItem->id }}" name="qty" type="number" min="1" max="100000" class="app-input" value="{{ (int) $extraItem->qty }}" required>
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-price-'.$extraItem->id" :value="ui_phrase('Unit Price') . ' (' . $activeCurrencyCode . ')'" />
                                            <x-money-input :id="'edit-extra-price-'.$extraItem->id" name="unit_price" :value="$extraPrice" :currency="$activeCurrencyCode" :badge="$cancelFeeCurrencyBadge" :min="1 / (10 ** $activeCurrencyDecimals)" required />
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-provider-'.$extraItem->id" :value="ui_phrase('Service Provider / Vendor')" />
                                            <input id="{{ 'edit-extra-provider-'.$extraItem->id }}" name="vendor_provider_item_name" class="app-input" maxlength="255" value="{{ $extraProvider }}" data-edit-provider>
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-contact-channel-'.$extraItem->id" :value="ui_phrase('Contact Channel')" />
                                            <select id="{{ 'edit-extra-contact-channel-'.$extraItem->id }}" name="contact_channel" class="app-input" required>
                                                @foreach (['phone' => 'Phone', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'other' => 'Other'] as $channel => $channelLabel)
                                                    <option value="{{ $channel }}" @selected((string) ($extraLog?->contact_channel ?? 'other') === $channel)>{{ ui_phrase($channelLabel) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-contact-value-'.$extraItem->id" :value="ui_phrase('Contact Details')" />
                                            <input id="{{ 'edit-extra-contact-value-'.$extraItem->id }}" name="contact_value" class="app-input" maxlength="255" value="{{ $extraLog?->contact_value }}">
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-contact-person-'.$extraItem->id" :value="ui_phrase('Contacted Person')" />
                                            <input id="{{ 'edit-extra-contact-person-'.$extraItem->id }}" name="contacted_person_name" class="app-input" maxlength="255" value="{{ $extraLog?->contacted_person_name }}">
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-confirmation-'.$extraItem->id" :value="ui_phrase('Confirmation Number (Optional)')" />
                                            <input id="{{ 'edit-extra-confirmation-'.$extraItem->id }}" name="confirmation_number" class="app-input" maxlength="255" value="{{ $extraLog?->confirmation_number }}">
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-adults-'.$extraItem->id" :value="ui_phrase('Adults')" />
                                            <input id="{{ 'edit-extra-adults-'.$extraItem->id }}" name="pax_adult" type="number" min="0" max="100000" class="app-input" value="{{ (int) ($extraLog?->pax_adult ?? $defaultPaxAdult) }}">
                                        </div>
                                        <div>
                                            <x-input-label :for="'edit-extra-children-'.$extraItem->id" :value="ui_phrase('Children')" />
                                            <input id="{{ 'edit-extra-children-'.$extraItem->id }}" name="pax_child" type="number" min="0" max="100000" class="app-input" value="{{ (int) ($extraLog?->pax_child ?? $defaultPaxChild) }}">
                                        </div>
                                        <div class="md:col-span-2">
                                            <x-input-label :for="'edit-extra-notes-'.$extraItem->id" :value="ui_phrase('Notes')" />
                                            <textarea id="{{ 'edit-extra-notes-'.$extraItem->id }}" name="notes" rows="2" class="app-input">{{ $extraLog?->notes }}</textarea>
                                        </div>
                                        <div class="md:col-span-2">
                                            <x-input-label :for="'edit-extra-reason-'.$extraItem->id" :value="ui_phrase('Change Reason')" />
                                            <textarea id="{{ 'edit-extra-reason-'.$extraItem->id }}" name="reason" rows="2" class="app-input"></textarea>
                                        </div>
                                        <label class="md:col-span-2 flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                                            <input type="checkbox" name="service_already_provided" value="1" @checked((bool) data_get($extraItem->serviceable_meta, 'service_already_provided')) class="mt-1">
                                            <span>{{ ui_phrase('Service Already Provided') }} <span class="text-xs text-gray-500">({{ ui_phrase('Required when selecting a past booking day.') }})</span></span>
                                        </label>
                                    </div>
                                    <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                                        <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'edit-extra-service-{{ $extraItem->id }}')">{{ ui_phrase('Close') }}</button>
                                        <button type="submit" class="btn-primary">{{ ui_phrase('Save Changes') }}</button>
                                    </div>
                                </form>
                            </div>
                        </x-modal>
                    @endif
                    @if ($extraCanCancel)
                        <x-modal name="cancel-extra-service-edit-{{ $extraItem->id }}" focusable maxWidth="2xl">
                            <div class="bg-white p-4 dark:bg-gray-900 sm:p-6">
                                <div class="border-b border-gray-200 pb-4 dark:border-gray-700">
                                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ ui_phrase('Cancel Extra Service') }}</h2>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $extraItem->description }}</p>
                                </div>
                                <form method="POST" action="{{ route('bookings.extras.cancel', [$booking, $extraItem]) }}" class="mt-4 space-y-4">
                                    @csrf
                                    <div>
                                        <x-input-label for="cancel-extra-reason-edit-{{ $extraItem->id }}" :value="ui_phrase('Cancellation reason')" />
                                        <textarea id="cancel-extra-reason-edit-{{ $extraItem->id }}" name="reason" rows="3" class="app-input" required></textarea>
                                    </div>
                                    <div>
                                        <x-input-label for="cancel-extra-fee-edit-{{ $extraItem->id }}" :value="ui_phrase('Cancellation Fee')" />
                                        <x-money-input id="cancel-extra-fee-edit-{{ $extraItem->id }}" name="cancellation_fee" :value="0" :currency="$activeCurrencyCode" :badge="$cancelFeeCurrencyBadge" min="0" />
                                    </div>
                                    @if ($extraItem->service_date && $extraItem->service_date->lt(today()))
                                        <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
                                            <input type="checkbox" name="service_not_provided" value="1" required class="mt-1">
                                            <span>{{ ui_phrase('Service was not provided') }}</span>
                                        </label>
                                    @endif
                                    <div class="flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                                        <button type="button" class="btn-secondary" x-on:click="$dispatch('close-modal', 'cancel-extra-service-edit-{{ $extraItem->id }}')">{{ ui_phrase('Close') }}</button>
                                        <button type="submit" class="btn-danger">{{ ui_phrase('Confirm Cancellation') }}</button>
                                    </div>
                                </form>
                            </div>
                        </x-modal>
                    @endif
                @endforeach
