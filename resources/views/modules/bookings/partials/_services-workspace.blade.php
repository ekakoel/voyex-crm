<div class="app-card p-4 space-y-4 mb-3">
    <h3 class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Booking Services & Operations') }}</h3>
    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Manage service booking, voucher, dispatch progress, and issue follow-up from this single list.') }}</p>
    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Only hotel services with the same hotel and the same room can be booked together. Different rooms at the same hotel must be booked separately. One Hotel Confirmation Number is required for each room booking.') }}</p>
    @php
        $bookedItemsByQuotationItemId = $booking->items->filter(fn ($item) => !empty($item->quotation_item_id))->keyBy('quotation_item_id');
        $quotationItems = ($booking->quotation?->items ?? collect())
            ->filter(fn ($item) => (string) ($item->itinerary_item_type ?? '') !== 'manual')
            ->sortBy(fn ($item) => sprintf('%08d-%012d', (int) ($item->day_number ?? 0), (int) $item->id))
            ->values();
        $activeCurrencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $activeCurrencyMeta = \App\Support\Currency::meta($activeCurrencyCode);
        $activeCurrencySymbol = trim((string) ($booking->quotation?->currency_symbol ?? (is_array($activeCurrencyMeta) ? ($activeCurrencyMeta['symbol'] ?? '') : '')));
        $cancelFeeCurrencyBadge = $activeCurrencySymbol !== '' ? $activeCurrencySymbol : $activeCurrencyCode;
        $bookingExchangeRate = $activeCurrencyCode === 'IDR' ? 1.0 : \App\Support\Currency::snapshotRate($activeCurrencyCode, $booking->quotation?->exchange_rate_to_idr);
        $totalServiceItems = $quotationItems->count();
        $bookedStatuses = [
            \App\Models\BookingItem::STATUS_BOOKED,
            \App\Models\BookingItem::STATUS_USED,
            \App\Models\BookingItem::STATUS_NOT_USED,
        ];
        $bookedServiceItems = $quotationItems->filter(function ($quotationItem) use ($bookedItemsByQuotationItemId, $bookedStatuses) {
            $bookingItem = $bookedItemsByQuotationItemId->get($quotationItem->id);
            return $bookingItem && in_array((string) $bookingItem->status, $bookedStatuses, true);
        })->count();
        $cancelledServiceItems = $quotationItems->filter(function ($quotationItem) use ($bookedItemsByQuotationItemId) {
            return (string) ($bookedItemsByQuotationItemId->get($quotationItem->id)?->status ?? '') === \App\Models\BookingItem::STATUS_CANCELLED;
        })->count();
        $unbookedServiceItems = max(0, $totalServiceItems - $bookedServiceItems - $cancelledServiceItems);
        $defaultPaxAdult = (int) ($booking->quotation?->pax_adult ?? 0);
        $defaultPaxChild = (int) ($booking->quotation?->pax_child ?? 0);
        $fallbackPolicyRulesMap = is_array($fallbackPolicyRulesMap ?? null) ? $fallbackPolicyRulesMap : [];
    @endphp
    <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
        {{ ui_phrase('Items') }}: {{ $totalServiceItems }} |
        {{ ui_phrase('Booked') }}: {{ $bookedServiceItems }} |
        {{ ui_phrase('Unbooked') }}: {{ $unbookedServiceItems }} |
        {{ ui_phrase('Cancelled') }}: {{ $cancelledServiceItems }}
    </p>
    <div class="overflow-x-auto">
        <table class="app-table w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="table-header">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">#</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Service Day') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Description') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Booking Status') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Confirmation Number') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Operations') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300">{{ ui_phrase('Qty') }}</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-white dark:text-gray-300 actions-compact">{{ ui_phrase('Actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($quotationItems as $index => $quotationItem)
                    @php
                        $serviceType = trim((string) ($quotationItem->serviceable_type ?? ''));
                        $serviceId = (int) ($quotationItem->serviceable_id ?? 0);
                        $serviceGroup = $quotationItems->filter(function ($groupItem) use ($quotationItem, $serviceType, $serviceId) {
                            if ($serviceType === '' || $serviceId <= 0) {
                                return (int) $groupItem->id === (int) $quotationItem->id;
                            }

                            return (string) $groupItem->serviceable_type === $serviceType
                                && (int) $groupItem->serviceable_id === $serviceId;
                        })->values();
                        $groupFirstItem = $serviceGroup->first();
                        $groupUnbookedItems = $serviceGroup->filter(function ($groupItem) use ($bookedItemsByQuotationItemId, $bookedStatuses) {
                            $groupBookingItem = $bookedItemsByQuotationItemId->get($groupItem->id);
                            return ! $groupBookingItem
                                || (string) $groupBookingItem->status === \App\Models\BookingItem::STATUS_CANCELLED
                                || (
                                    ! $groupBookingItem->latestBookingLog
                                    && ! in_array((string) $groupBookingItem->status, $bookedStatuses, true)
                                );
                        })->values();
                        $groupActionItemId = $groupUnbookedItems->first()?->id;
                        $groupModalName = 'book-service-group-modal-edit-' . (int) ($groupFirstItem?->serviceable_id ?? 0) . '-' . (int) ($groupFirstItem?->id ?? 0);
                    @endphp
                    @php
                        $item = $bookedItemsByQuotationItemId->get($quotationItem->id);
                        // Keep the operations badge independent from removed manual Ready/Completed actions.
                        // Legacy records and unbooked quotation items safely display as Pending.
                        $dispatchStatus = (string) ($item?->dispatch_status ?? \App\Models\BookingItem::DISPATCH_PENDING);
                        $latestBookingLog = $item?->latestBookingLog;
                        $confirmationNumber = trim((string) ($latestBookingLog?->confirmation_number ?? $item?->hotel_confirmation_number ?? $item?->voucher?->confirmation_code ?? ''));
                        $dispatchModalName = $item ? 'booking-dispatch-item-' . $item->id : '';
                        $serviceable = $quotationItem->serviceable;
                        $serviceCancellationPolicyText = '';
                        $hotelCancellationPolicyText = '';
                        if (class_basename((string) ($quotationItem->serviceable_type ?? '')) === 'HotelRoom') {
                            $hotelCancellationPolicyText = trim(implode("\n\n", array_filter([
                                trim((string) ($serviceable?->hotel?->cancellation_policy ?? '')),
                                trim((string) ($serviceable?->hotel?->cancellation_policy_traditional ?? '')),
                                trim((string) ($serviceable?->hotel?->cancellation_policy_simplified ?? '')),
                            ])));
                            $serviceCancellationPolicyText = $hotelCancellationPolicyText;
                        } else {
                            $serviceCancellationPolicyText = trim((string) ($serviceable?->cancellation_policy ?? ''));
                        }
                        $serviceProviderName = trim((string) ($serviceable?->name ?? ''));
                        $providerContactName = '';
                        $providerContactEmail = '';
                        $providerContactPhone = '';
                        $providerContactWebsite = '';
                        $hotelName = '';
                        if ($serviceable && method_exists($serviceable, 'vendor') && $serviceable->vendor) {
                            $provider = $serviceable->vendor;
                            $serviceProviderName = trim((string) ($provider->name ?: $serviceProviderName));
                            $providerContactName = trim((string) ($provider->contact_name ?? ''));
                            $providerContactEmail = trim((string) ($provider->contact_email ?? ''));
                            $providerContactPhone = trim((string) ($provider->contact_phone ?? ''));
                            $providerContactWebsite = trim((string) ($provider->website ?? ''));
                        } elseif ($serviceable && method_exists($serviceable, 'hotel') && $serviceable->hotel) {
                            $hotel = $serviceable->hotel;
                            $hotelName = trim((string) ($hotel->name ?? ''));
                            $serviceProviderName = trim((string) ($hotel->name ?: $serviceProviderName));
                            $providerContactName = trim((string) ($hotel->contact_person ?? ''));
                            $providerContactEmail = '';
                            $providerContactPhone = trim((string) ($hotel->phone ?? ''));
                            $providerContactWebsite = trim((string) ($hotel->web ?? ''));
                        }
                        $serviceableMeta = is_array($quotationItem->serviceable_meta ?? null) ? $quotationItem->serviceable_meta : [];
                        $contactOverride = is_array($serviceableMeta['contact_override'] ?? null) ? $serviceableMeta['contact_override'] : [];
                        if ($providerContactName === '') {
                            $providerContactName = trim((string) ($contactOverride['contact_name'] ?? ''));
                        }
                        if ($providerContactPhone === '') {
                            $providerContactPhone = trim((string) ($contactOverride['contact_phone'] ?? ''));
                        }
                        if ($providerContactEmail === '') {
                            $providerContactEmail = trim((string) ($contactOverride['contact_email'] ?? ''));
                        }
                        $baseServiceName = trim((string) ($serviceable?->name ?? $quotationItem->description ?? '-'));
                        if ($baseServiceName === '') {
                            $baseServiceName = '-';
                        }
                        $displayDescription = $baseServiceName;
                        if ($hotelName !== '') {
                            $roomName = trim((string) ($serviceable?->rooms ?? ''));
                            if ($roomName === '') {
                                $roomName = trim((string) ($serviceable?->name ?? $baseServiceName));
                            }
                            if ($roomName !== '') {
                                $roomName = preg_replace('/^\s*Day\s+\d+\s*[-:]\s*/i', '', $roomName) ?? $roomName;
                                $roomName = preg_replace('/^\s*Hotel\s*:\s*/i', '', $roomName) ?? $roomName;
                                if ($hotelName !== '') {
                                    $roomName = preg_replace('/^\s*' . preg_quote($hotelName, '/') . '\s*[-:|]\s*/i', '', $roomName) ?? $roomName;
                                }
                                $roomName = trim((string) $roomName);
                            }
                            $hotelDescriptionParts = array_filter([
                                $hotelName !== '' ? $hotelName : null,
                                $roomName !== '' ? $roomName : null,
                            ], fn ($part) => trim((string) $part) !== '');
                            $hotelDescription = implode(' - ', $hotelDescriptionParts);
                            $displayDescription = trim(ui_phrase('Hotel') . ' : ' . ($hotelDescription !== '' ? $hotelDescription : $baseServiceName));
                        } elseif ($serviceProviderName !== '') {
                            $displayDescription = str_contains(mb_strtolower($baseServiceName), mb_strtolower($serviceProviderName))
                                ? $baseServiceName
                                : trim($baseServiceName . ' | ' . $serviceProviderName);
                        }
                        if ($serviceProviderName === '') {
                            $serviceProviderName = $displayDescription;
                        }
                        $defaultContactChannel = '';
                        $defaultContactValue = '';
                        if ($providerContactEmail !== '') {
                            $defaultContactChannel = 'Email';
                            $defaultContactValue = $providerContactEmail;
                        } elseif ($providerContactPhone !== '') {
                            $defaultContactChannel = 'Phone';
                            $defaultContactValue = $providerContactPhone;
                        } elseif ($providerContactWebsite !== '') {
                            $defaultContactChannel = 'Other';
                            $defaultContactValue = $providerContactWebsite;
                        }
                        $isCancelled = (string) ($item?->status ?? '') === \App\Models\BookingItem::STATUS_CANCELLED;
                        $isBooked = $item && in_array((string) $item->status, [
                            \App\Models\BookingItem::STATUS_BOOKED,
                            \App\Models\BookingItem::STATUS_USED,
                            \App\Models\BookingItem::STATUS_NOT_USED,
                        ], true);
                        $isHotelService = $quotationItem->isHotelService();
                        $hotelGroupItems = collect();
                        $hotelGroupUnbookedItems = collect();
                        $hotelGroupActionItemId = null;
                        $hotelGroupId = (int) ($serviceable?->hotels_id ?? 0);
                        $hotelRoomId = (int) ($quotationItem->serviceable_id ?? 0);
                        $hotelGroupModalName = 'book-hotel-stay-modal-edit-' . $hotelGroupId . '-' . $hotelRoomId;
                        if ($isHotelService && $hotelGroupId > 0 && $hotelRoomId > 0) {
                            $hotelGroupItems = $quotationItems->filter(fn ($groupItem) =>
                                $groupItem->isHotelService()
                                && (int) ($groupItem->serviceable?->hotels_id ?? 0) === $hotelGroupId
                                && (int) ($groupItem->serviceable_id ?? 0) === $hotelRoomId
                            )->sortBy(fn ($groupItem) => sprintf('%08d-%08d', (int) ($groupItem->day_number ?? 0), (int) $groupItem->id))->values();
                            $hotelGroupUnbookedItems = $hotelGroupItems->filter(function ($groupItem) use ($bookedItemsByQuotationItemId) {
                                $groupBookingItem = $bookedItemsByQuotationItemId->get($groupItem->id);
                                return ! $groupBookingItem
                                    || (string) $groupBookingItem->status === \App\Models\BookingItem::STATUS_CANCELLED
                                    || (
                                        ! $groupBookingItem->latestBookingLog
                                        && ! in_array((string) $groupBookingItem->status, [
                                            \App\Models\BookingItem::STATUS_BOOKED,
                                            \App\Models\BookingItem::STATUS_USED,
                                            \App\Models\BookingItem::STATUS_NOT_USED,
                                        ], true)
                                    );
                            })->values();
                            $hotelGroupActionItemId = $hotelGroupUnbookedItems->first()?->id;
                        }
                        $quotationDayNumberRaw = $quotationItem->day_number;
                        $quotationDayNumber = is_numeric($quotationDayNumberRaw) ? (int) $quotationDayNumberRaw : null;
                        if ($quotationDayNumber !== null && $quotationDayNumber > 0) {
                            $serviceDayLabel = trim(ui_phrase('Day') . ' ' . $quotationDayNumber);
                        } else {
                            $serviceDayLabel = '-';
                        }
                        $serviceDate = \App\Support\BookingServiceDateResolver::resolve(
                            $booking->travel_date,
                            $quotationDayNumber,
                            $quotationItem->service_date ?? $latestBookingLog?->service_date
                        )?->format('Y-m-d') ?? '-';
                        $qty = $isBooked ? ((int) ($item->qty ?? 0)) : ((int) ($quotationItem->qty ?? 0));
                        $tourName = trim((string) ($item?->voucher?->tour_name ?? ''));
                        if ($tourName === '') {
                            $tourName = trim((string) ($booking->quotation?->order_number ?? '') . ' - ' . (string) ($booking->quotation?->inquiry?->customer?->company_name ?: $booking->quotation?->inquiry?->customer?->name ?: ''));
                        }
                        $voucherServiceDate = optional($latestBookingLog?->service_date)->format('Y-m-d')
                            ?? optional($item?->voucher?->service_date)->format('Y-m-d')
                            ?? $serviceDate;
                        $voucherToName = trim((string) ($latestBookingLog?->vendor_provider_item_name ?? $item?->voucher?->vendor_contact_name ?? $displayDescription));
                        $voucherToContact = trim(implode(' | ', array_filter([
                            trim((string) ($latestBookingLog?->contact_channel ?? '')),
                            trim((string) ($latestBookingLog?->contact_value ?? '')),
                        ])));
                        if ($voucherToContact === '') {
                            $voucherToContact = trim((string) ($item?->voucher?->vendor_contact_phone ?? '-'));
                        }
                        $bookingAtValue = optional($latestBookingLog?->booked_at)->format('Y-m-d (H:i)') ?? '-';
                        $bookingChannelValue = trim((string) ($latestBookingLog?->contact_channel ?? '')) ?: '-';
                        $bookingContactedValue = trim((string) ($latestBookingLog?->contacted_person_name ?? '')) ?: '-';
                        $bookingContactDetailValue = trim((string) ($latestBookingLog?->contact_value ?? '')) ?: '-';
                        $prefillCancellationFeeType = 'nominal';
                        $prefillCancellationFeeValue = 0.0;
                
                        $snapshotRules = collect($item?->cancellation_policy_snapshot['rules'] ?? [])->values();
                        if ($snapshotRules->isEmpty()) {
                            $policyType = (string) ($quotationItem->serviceable_type ?? '');
                            $policyId = (int) ($quotationItem->serviceable_id ?? 0);
                            if ($policyType === \App\Models\HotelRoom::class || class_basename($policyType) === 'HotelRoom') {
                                $hotelId = (int) ($quotationItem->serviceable?->hotel?->id ?? 0);
                                if ($hotelId > 0) {
                                    $policyType = (new \App\Models\Hotel())->getMorphClass();
                                    $policyId = $hotelId;
                                }
                            }
                            if ($policyType !== '' && $policyId > 0) {
                                $policyMapKey = $policyType . '#' . $policyId;
                                $snapshotRules = collect($fallbackPolicyRulesMap[$policyMapKey] ?? [])->values();
                            }
                        }
                        if ($snapshotRules->isNotEmpty()) {
                            $serviceDateForRule = $latestBookingLog?->service_date;
                            $daysBefore = null;
                            if ($serviceDateForRule) {
                                $serviceDateCarbon = $serviceDateForRule instanceof \Illuminate\Support\Carbon
                                    ? $serviceDateForRule->copy()->startOfDay()
                                    : \Illuminate\Support\Carbon::parse((string) $serviceDateForRule)->startOfDay();
                                $daysBefore = now()->startOfDay()->diffInDays($serviceDateCarbon, false);
                            }
                            $matchedRule = $snapshotRules->first(function (array $rule) use ($daysBefore) {
                                if ($daysBefore === null) {
                                    return false;
                                }
                                $min = array_key_exists('min_days_before', $rule) && $rule['min_days_before'] !== null ? (int) $rule['min_days_before'] : null;
                                $max = array_key_exists('max_days_before', $rule) && $rule['max_days_before'] !== null ? (int) $rule['max_days_before'] : null;
                                if ($min !== null && $daysBefore < $min) {
                                    return false;
                                }
                                if ($max !== null && $daysBefore > $max) {
                                    return false;
                                }
                                return true;
                            });
                            if (! is_array($matchedRule)) {
                                $matchedRule = $snapshotRules->first();
                            }
                            if (is_array($matchedRule)) {
                                $matchedType = strtolower(trim((string) ($matchedRule['fee_type'] ?? 'fixed')));
                                $matchedValue = max(0, (float) ($matchedRule['fee_value'] ?? 0));
                                if ($matchedType === 'percent') {
                                    $prefillCancellationFeeType = 'percent';
                                    $prefillCancellationFeeValue = $matchedValue;
                                } else {
                                    $prefillCancellationFeeType = 'nominal';
                                    $prefillCancellationFeeValue = round($matchedValue / $bookingExchangeRate, 2);
                                }
                            }
                        }
                        $hasCancellationPolicyReference = $snapshotRules->isNotEmpty() || $serviceCancellationPolicyText !== '';
                    @endphp
                    <tr>
                        <td class="px-4 py-3 text-sm">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 text-sm">
                            <div class="leading-tight">
                                <div class="font-semibold">{{ $serviceDayLabel }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $serviceDate }}</div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium">{{ $displayDescription }}</div>
                            @if (filled($quotationItem->description) && trim((string) $quotationItem->description) !== trim((string) $displayDescription))
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $quotationItem->description }}</p>
                            @endif
                            @if (filled($latestBookingLog?->notes))
                                <div class="mt-2 rounded-md bg-sky-50 px-2.5 py-2 text-xs text-sky-800 dark:bg-sky-900/20 dark:text-sky-200">
                                    <span class="font-semibold">{{ ui_phrase('Booking Note') }}:</span>
                                    <span class="whitespace-pre-line">{{ $latestBookingLog->notes }}</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            @if ($isCancelled)
                                <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700">{{ ui_phrase('Cancelled') }}</span>
                            @elseif ($isBooked)
                                <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">{{ ui_phrase('Booked') }}</span>
                            @else
                                <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">{{ ui_phrase('Unbooked') }}</span>
                                @if ($isHotelService && $hotelGroupItems->count() > 1)
                                    <p class="mt-1 text-[10px] text-sky-700 dark:text-sky-300">{{ ui_phrase('Grouped with the same hotel room only') }}</p>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm align-middle">
                            @if ($item && $confirmationNumber !== '')
                                <span class="text-xs text-gray-700 dark:text-gray-300">{{ $confirmationNumber }}</span>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm align-middle">
                            @if ($item)
                                <x-ui.status-badge :status="$dispatchStatus" size="xs" />
                                @if ($item->issues->isNotEmpty())
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $item->issues->count() }} {{ ui_phrase('Issue(s)') }}</p>
                                @endif
                                @can('bookings.operation.dispatch')
                                    <button type="button" class="btn-outline-sm mt-2 whitespace-nowrap" x-on:click.prevent="$dispatch('open-modal', '{{ $dispatchModalName }}')">
                                        {{ ui_phrase('Manage Operations') }}
                                    </button>
                                @endcan
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $qty }}</td>
                        <td class="min-w-[300px] px-4 py-3 text-right text-sm actions-compact align-middle">
                            <div class="flex flex-nowrap items-center justify-end gap-2 whitespace-nowrap">
                                @if ($isBooked && $item && ! $isCancelled && $item->voucher && (string) $item->voucher->status !== \App\Models\BookingItemVoucher::STATUS_CANCELLED)
                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900/30 dark:text-slate-200">
                                        {{ ui_phrase('Voucher') }}: {{ ui_phrase((string) ($item->voucher->status ?? \App\Models\BookingItemVoucher::STATUS_DRAFT)) }}
                                        @if (!empty($item->voucher->revision_number))
                                            (R{{ (int) $item->voucher->revision_number }})
                                        @endif
                                    </span>
                                    @if (
                                        ($sourceUpdatedMap[$item->id] ?? false) === true
                                        && ! in_array((string) ($item->voucher->status ?? ''), [
                                            \App\Models\BookingItemVoucher::STATUS_USED,
                                            \App\Models\BookingItemVoucher::STATUS_CANCELLED,
                                        ], true)
                                    )
                                        <span class="text-xs text-amber-700 dark:text-amber-300">{{ ui_phrase('Source updated. Please reissue voucher.') }}</span>
                                        <form action="{{ route('booking-items.voucher.reissue', $item) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-outline-sm" title="{{ ui_phrase('Reissue Voucher') }}" aria-label="{{ ui_phrase('Reissue Voucher') }}">
                                                <i class="fa-solid fa-rotate"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <button
                                        type="button"
                                        class="btn-secondary-sm"
                                        title="{{ ui_phrase('View Voucher') }}"
                                        x-on:click.prevent="openVoucherModal($el)"
                                        data-voucher-number="{{ $item->voucher->voucher_number }}"
                                        data-voucher-item="{{ $displayDescription }}"
                                        data-booking-summary="{{ ui_phrase(':service was booked by :user on :datetime.', ['service' => $voucherToName, 'user' => ui_user_name($latestBookingLog?->creator, 'Unknown user'), 'datetime' => (optional($latestBookingLog?->created_at)->format('Y-m-d (H:i)') ?? '-')]) }}"
                                        data-booking-at="{{ $bookingAtValue }}"
                                        data-booking-channel="{{ $bookingChannelValue }}"
                                        data-booking-contacted="{{ $bookingContactedValue }}"
                                        data-booking-contact-detail="{{ $bookingContactDetailValue }}"
                                        data-voucher-customer="{{ $booking->quotation?->inquiry?->customer?->company_name ?: $booking->quotation?->inquiry?->customer?->name ?: '-' }}"
                                        data-voucher-tour-name="{{ $tourName !== '' ? $tourName : '-' }}"
                                        data-voucher-qty="{{ $latestBookingLog ? ((int) ($latestBookingLog->pax_adult ?? 0) + (int) ($latestBookingLog->pax_child ?? 0)) : $qty }}"
                                        data-voucher-service-date="{{ $voucherServiceDate }}"
                                        data-voucher-issue-date="{{ optional($item->voucher->issued_at)->format('Y-m-d') ?? '-' }}"
                                        data-voucher-service-time="{{ $item->voucher->service_time ?? '-' }}"
                                        data-voucher-pickup="{{ $item->voucher->pickup_location ?? '-' }}"
                                        data-voucher-vendor-name="{{ $voucherToName }}"
                                        data-voucher-vendor-phone="{{ $item->voucher->vendor_contact_phone ?: $providerContactPhone ?: '-' }}"
                                        data-voucher-vendor-email="{{ $item->voucher->vendor_contact_email ?: $providerContactEmail ?: '-' }}"
                                        data-voucher-to-location="-"
                                        data-voucher-to-contact="{{ $voucherToContact }}"
                                        data-voucher-confirmation="{{ trim((string) ($latestBookingLog?->confirmation_number ?? $item->voucher->confirmation_code ?? '-')) }}"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <a href="{{ route('booking-items.voucher.pdf', $item) }}" target="_blank" rel="noopener" class="btn-outline-sm" title="{{ ui_phrase('Preview Voucher PDF') }}">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                    <button type="button" class="btn-outline-sm" title="{{ ui_phrase('Edit Booking Service') }}" x-on:click.prevent="$dispatch('open-modal', 'edit-book-service-modal-edit-{{ $quotationItem->id }}')">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button" class="btn-outline-sm border-rose-300 text-rose-700" title="{{ ui_phrase('Cancel Item') }}" x-on:click.prevent="$dispatch('open-modal', 'cancel-book-service-modal-edit-{{ $quotationItem->id }}')">
                                        <i class="fa-solid fa-ban"></i>
                                    </button>
                                @elseif ($isBooked && $item)
                                    @if ($item->voucher && (string) $item->voucher->status === \App\Models\BookingItemVoucher::STATUS_CANCELLED && ! $isCancelled)
                                        <span class="text-xs text-amber-700 dark:text-amber-300">{{ ui_phrase('Previous voucher cancelled. Replacement required.') }}</span>
                                    @endif
                                    @if ($isCancelled)
                                        <span class="text-xs text-rose-600">{{ ui_phrase('Cancellation Fee') }}: <x-ui.money :amount="(float) ($item->cancellation_fee ?? 0)" currency="IDR" :target-currency="$activeCurrencyCode" :target-symbol="$cancelFeeCurrencyBadge" :exchange-rate="$bookingExchangeRate" /></span>
                                        @php
                                            $appliedPolicy = is_array($item->cancellation_policy_snapshot['applied'] ?? null) ? $item->cancellation_policy_snapshot['applied'] : [];
                                            $appliedSource = (string) ($appliedPolicy['source'] ?? '');
                                            $appliedPolicyName = (string) data_get($appliedPolicy, 'policy.name', '');
                                        @endphp
                                        @if ($appliedSource !== '')
                                            <span class="text-xs text-slate-600 dark:text-slate-300">
                                                {{ ui_phrase('Policy Source') }}:
                                                {{ $appliedSource === 'policy' ? ($appliedPolicyName !== '' ? $appliedPolicyName : ui_phrase('Active Policy')) : ui_phrase('Manual Fallback') }}
                                            </span>
                                        @endif
                                        <button type="button" class="btn-outline-sm" title="{{ ui_phrase('Edit Booking Service') }}" x-on:click.prevent="$dispatch('open-modal', 'edit-book-service-modal-edit-{{ $quotationItem->id }}')">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @else
                                            <form action="{{ route('booking-items.voucher.generate', $item) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="btn-outline-sm" title="{{ ui_phrase($item->voucher && (string) $item->voucher->status === \App\Models\BookingItemVoucher::STATUS_CANCELLED ? 'Generate Replacement Voucher' : 'Generate Voucher') }}" aria-label="{{ ui_phrase($item->voucher && (string) $item->voucher->status === \App\Models\BookingItemVoucher::STATUS_CANCELLED ? 'Generate Replacement Voucher' : 'Generate Voucher') }}">
                                                    <i class="fa-solid fa-ticket"></i>
                                                </button>
                                            </form>
                                    @endif
                                @else
                                    @if ($isHotelService ? (int) $quotationItem->id === (int) $hotelGroupActionItemId : ($serviceGroup->count() <= 1 || (int) $quotationItem->id === (int) $groupActionItemId))
                                        @php
                                            $useGroupedServiceBooking = ! $isHotelService && $serviceGroup->count() > 1;
                                            $bookActionLabel = $isHotelService ? 'Book Hotel Stay' : ($useGroupedServiceBooking ? 'Book Service Group' : 'Book');
                                            $bookModalTarget = $isHotelService
                                                ? $hotelGroupModalName
                                                : ($useGroupedServiceBooking ? $groupModalName : 'book-service-modal-edit-' . $quotationItem->id);
                                        @endphp
                                        <button type="button" class="btn-secondary-sm whitespace-nowrap" title="{{ ui_phrase($bookActionLabel) }}" aria-label="{{ ui_phrase($bookActionLabel) }}" x-on:click.prevent="$dispatch('open-modal', '{{ $bookModalTarget }}')">
                                            <i class="fa-solid fa-cart-plus"></i>
                                            @if ($isHotelService)
                                                <span class="ml-1">{{ ui_phrase('Book Hotel Stay') }} ({{ $hotelGroupUnbookedItems->count() }} {{ ui_phrase('Nights') }})</span>
                                            @elseif ($useGroupedServiceBooking)
                                                <span class="ml-1">{{ ui_phrase('Book Service') }} ({{ $groupUnbookedItems->count() }} {{ ui_phrase('Items') }})</span>
                                            @endif
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>

                    @if (! $isBooked && ! $isHotelService && $serviceGroup->count() <= 1)
                        <x-modal name="book-service-modal-edit-{{ $quotationItem->id }}" focusable maxWidth="2xl">
                            <div class="p-5">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Book Service Item') }}</h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $displayDescription }}</p>
                                <form method="POST" action="{{ route('bookings.services.book', ['booking' => $booking, 'quotationItem' => $quotationItem]) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Vendors/Provider') }}</label>
                                        <input type="text" name="vendor_provider_item_name" value="{{ old('vendor_provider_item_name', $serviceProviderName) }}" class="app-input mt-1" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Channel') }}</label>
                                        @php $defaultBookChannel = old('contact_channel', $defaultContactChannel); @endphp
                                        <select name="contact_channel" class="app-input mt-1" required>
                                            <option value="">{{ ui_phrase('Select one') }}</option>
                                            <option value="Email" @selected($defaultBookChannel==='Email')>Email</option>
                                            <option value="WhatsApp" @selected($defaultBookChannel==='WhatsApp')>WhatsApp</option>
                                            <option value="WeChat" @selected($defaultBookChannel==='WeChat')>WeChat</option>
                                            <option value="Phone" @selected($defaultBookChannel==='Phone')>Phone</option>
                                            <option value="Other" @selected($defaultBookChannel==='Other')>Other</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Detail') }}</label>
                                        <input type="text" name="contact_value" value="{{ old('contact_value', $defaultContactValue) }}" class="app-input mt-1" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Person') }}</label>
                                        <input type="text" name="contacted_person_name" value="{{ old('contacted_person_name', $providerContactName) }}" class="app-input mt-1" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Service Date') }}</label>
                                        <input type="date" name="service_date" value="{{ $serviceDate !== '-' ? $serviceDate : '' }}" class="app-input mt-1" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Confirmation Number') }}</label>
                                        <input type="text" name="confirmation_number" class="app-input mt-1" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Adult') }}</label>
                                        <input type="number" name="pax_adult" min="0" value="{{ $defaultPaxAdult }}" class="app-input mt-1" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Child') }}</label>
                                        <input type="number" name="pax_child" min="0" value="{{ $defaultPaxChild }}" class="app-input mt-1" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Booking Note') }} <span class="text-xs font-normal text-gray-400">({{ ui_phrase('Optional') }})</span></label>
                                        <textarea name="notes" rows="3" maxlength="5000" class="app-input mt-1 w-full" placeholder="{{ ui_phrase('Enter special requests or additional booking information...') }}"></textarea>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <button type="button" class="btn-ghost" x-on:click.prevent="$dispatch('close-modal', 'book-service-modal-edit-{{ $quotationItem->id }}')">{{ ui_phrase('Cancel') }}</button>
                                        <button type="submit" class="btn-primary">{{ ui_phrase('Booking') }}</button>
                                    </div>
                                </form>
                            </div>
                        </x-modal>
                    @endif

                    @if (! $isHotelService && $serviceGroup->count() > 1 && (int) $quotationItem->id === (int) $groupActionItemId && $groupUnbookedItems->isNotEmpty())
                        <x-modal name="{{ $groupModalName }}" focusable maxWidth="2xl">
                            <div class="p-5">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Book Service Group') }}</h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $displayDescription }}</p>
                                <p class="mt-2 text-xs text-sky-700 dark:text-sky-300">{{ ui_phrase('One vendor booking will cover all :count unbooked items below. Each item keeps its own service date.', ['count' => $groupUnbookedItems->count()]) }}</p>
                                <div class="mt-4 max-h-48 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/50">
                                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Services included in this booking') }}</p>
                                    <ul class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                        @foreach ($groupUnbookedItems as $groupItem)
                                            @php
                                                $groupDayNumber = (int) ($groupItem->day_number ?? 0);
                                                $groupDate = \App\Support\BookingServiceDateResolver::resolve(
                                                    $booking->travel_date,
                                                    $groupDayNumber,
                                                    $groupItem->service_date
                                                )?->format('Y-m-d');
                                            @endphp
                                            <li class="flex flex-wrap justify-between gap-2">
                                                <span>{{ ui_phrase('Day') }} {{ $groupDayNumber > 0 ? $groupDayNumber : '-' }} · {{ $groupItem->description }}</span>
                                                <span class="font-medium">{{ $groupDate ?: '-' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                                <form method="POST" action="{{ route('bookings.services.book-group', ['booking' => $booking, 'quotationItem' => $quotationItem]) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Vendors/Provider') }}</label>
                                        <input type="text" name="vendor_provider_item_name" value="{{ old('vendor_provider_item_name', $serviceProviderName) }}" class="app-input mt-1 w-full" {{ class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction' ? '' : 'required' }}>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Channel') }}</label>
                                        @php $defaultGroupChannel = old('contact_channel', $defaultContactChannel); @endphp
                                        <select name="contact_channel" class="app-input mt-1 w-full" {{ class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction' ? '' : 'required' }}>
                                            <option value="">{{ ui_phrase('Select one') }}</option>
                                            <option value="Email" @selected($defaultGroupChannel==='Email')>Email</option>
                                            <option value="WhatsApp" @selected($defaultGroupChannel==='WhatsApp')>WhatsApp</option>
                                            <option value="WeChat" @selected($defaultGroupChannel==='WeChat')>WeChat</option>
                                            <option value="Phone" @selected($defaultGroupChannel==='Phone')>Phone</option>
                                            <option value="Other" @selected($defaultGroupChannel==='Other')>Other</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Detail') }}</label>
                                        <input type="text" name="contact_value" value="{{ old('contact_value', $defaultContactValue) }}" class="app-input mt-1 w-full" {{ class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction' ? '' : 'required' }}>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Person') }}</label>
                                        <input type="text" name="contacted_person_name" value="{{ old('contacted_person_name', $providerContactName) }}" class="app-input mt-1 w-full" {{ class_basename((string) $quotationItem->serviceable_type) === 'TouristAttraction' ? '' : 'required' }}>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Confirmation Number') }}</label>
                                        <input type="text" name="confirmation_number" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Adult') }}</label>
                                        <input type="number" name="pax_adult" min="0" value="{{ $defaultPaxAdult }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Child') }}</label>
                                        <input type="number" name="pax_child" min="0" value="{{ $defaultPaxChild }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Booking Note') }} <span class="text-xs font-normal text-gray-400">({{ ui_phrase('Optional') }})</span></label>
                                        <textarea name="notes" rows="3" maxlength="5000" class="app-input mt-1 w-full" placeholder="{{ ui_phrase('Enter special requests or additional booking information...') }}">{{ old('notes') }}</textarea>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <button type="button" class="btn-ghost" x-on:click.prevent="$dispatch('close-modal', '{{ $groupModalName }}')">{{ ui_phrase('Cancel') }}</button>
                                        <button type="submit" class="btn-primary">{{ ui_phrase('Booking') }}</button>
                                    </div>
                                </form>
                            </div>
                        </x-modal>
                    @endif

                    @if ($isHotelService && (int) $quotationItem->id === (int) $hotelGroupActionItemId && $hotelGroupUnbookedItems->isNotEmpty())
                        <x-modal name="{{ $hotelGroupModalName }}" focusable maxWidth="2xl">
                            <div class="p-5">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Book Hotel Stay') }}</h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $hotelName !== '' ? $hotelName : $displayDescription }}</p>
                                <p class="mt-2 text-xs text-sky-700 dark:text-sky-300">{{ ui_phrase('One booking will cover all :count unbooked hotel nights listed below.', ['count' => $hotelGroupUnbookedItems->count()]) }}</p>
                                <div class="mt-4 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/50">
                                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-200">{{ ui_phrase('Services included in this booking') }}</p>
                                    <ul class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                        @foreach ($hotelGroupUnbookedItems as $stayItem)
                                            @php
                                                $stayDayNumber = (int) ($stayItem->day_number ?? 0);
                                                $stayDay = max(1, $stayDayNumber);
                                                $stayDate = \App\Support\BookingServiceDateResolver::resolve(
                                                    $booking->travel_date,
                                                    $stayDayNumber,
                                                    $stayItem->service_date
                                                )?->format('Y-m-d');
                                                $stayRoom = trim((string) ($stayItem->serviceable?->rooms ?? $stayItem->description ?? ''));
                                            @endphp
                                            <li class="flex flex-wrap justify-between gap-2">
                                                <span>{{ ui_phrase('Night') }} {{ $stayDay }} · {{ $stayRoom }}</span>
                                                <span class="font-medium">{{ $stayDate ?: '-' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                                <form method="POST" action="{{ route('bookings.services.book', ['booking' => $booking, 'quotationItem' => $quotationItem]) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Hotel') }}</label>
                                        <input type="text" name="vendor_provider_item_name" value="{{ old('vendor_provider_item_name', $hotelName !== '' ? $hotelName : $serviceProviderName) }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Channel') }}</label>
                                        @php $defaultHotelChannel = old('contact_channel', $defaultContactChannel); @endphp
                                        <select name="contact_channel" class="app-input mt-1 w-full" required>
                                            <option value="">{{ ui_phrase('Select one') }}</option>
                                            <option value="Email" @selected($defaultHotelChannel==='Email')>Email</option>
                                            <option value="WhatsApp" @selected($defaultHotelChannel==='WhatsApp')>WhatsApp</option>
                                            <option value="WeChat" @selected($defaultHotelChannel==='WeChat')>WeChat</option>
                                            <option value="Phone" @selected($defaultHotelChannel==='Phone')>Phone</option>
                                            <option value="Other" @selected($defaultHotelChannel==='Other')>Other</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Detail') }}</label>
                                        <input type="text" name="contact_value" value="{{ old('contact_value', $defaultContactValue) }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Person') }}</label>
                                        <input type="text" name="contacted_person_name" value="{{ old('contacted_person_name', $providerContactName) }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Hotel Confirmation Number') }} <span class="text-rose-600">*</span></label>
                                        <input type="text" name="hotel_confirmation_number" value="{{ old('hotel_confirmation_number') }}" class="app-input mt-1 w-full" placeholder="{{ ui_phrase('Enter hotel confirmation number') }}" required>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Hotel confirmation number is required when booking this service.') }}</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Adult') }}</label>
                                        <input type="number" name="pax_adult" min="0" value="{{ $defaultPaxAdult }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Child') }}</label>
                                        <input type="number" name="pax_child" min="0" value="{{ $defaultPaxChild }}" class="app-input mt-1 w-full" required>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Booking Note') }} <span class="text-xs font-normal text-gray-400">({{ ui_phrase('Optional') }})</span></label>
                                        <textarea name="notes" rows="3" maxlength="5000" class="app-input mt-1 w-full" placeholder="{{ ui_phrase('Enter special requests or additional booking information...') }}">{{ old('notes') }}</textarea>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <button type="button" class="btn-ghost" x-on:click.prevent="$dispatch('close-modal', '{{ $hotelGroupModalName }}')">{{ ui_phrase('Cancel') }}</button>
                                        <button type="submit" class="btn-primary">Booking</button>
                                    </div>
                                </form>
                            </div>
                        </x-modal>
                    @endif

                    @if ($item && $latestBookingLog)
                        <x-modal name="edit-book-service-modal-edit-{{ $quotationItem->id }}" focusable maxWidth="2xl">
                            <div class="p-5">
                                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Edit Booking Service') }}</h3>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $displayDescription }}</p>
                                <form method="POST" action="{{ route('bookings.services.update', ['booking' => $booking, 'quotationItem' => $quotationItem]) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Vendors/Provider') }}</label><input type="text" name="vendor_provider_item_name" value="{{ old('vendor_provider_item_name', $latestBookingLog->vendor_provider_item_name ?? '') }}" class="app-input mt-1" required></div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Channel') }}</label>
                                        @php $channel = old('contact_channel', $latestBookingLog->contact_channel ?? ''); @endphp
                                        <select name="contact_channel" class="app-input mt-1" required>
                                            <option value="">{{ ui_phrase('Select one') }}</option>
                                            <option value="Email" @selected($channel==='Email')>Email</option>
                                            <option value="WhatsApp" @selected($channel==='WhatsApp')>WhatsApp</option>
                                            <option value="WeChat" @selected($channel==='WeChat')>WeChat</option>
                                            <option value="Phone" @selected($channel==='Phone')>Phone</option>
                                            <option value="Other" @selected($channel==='Other')>Other</option>
                                        </select>
                                    </div>
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Detail') }}</label><input type="text" name="contact_value" value="{{ old('contact_value', $latestBookingLog->contact_value ?? '') }}" class="app-input mt-1" required></div>
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Contact Person') }}</label><input type="text" name="contacted_person_name" value="{{ old('contacted_person_name', $latestBookingLog->contacted_person_name ?? '') }}" class="app-input mt-1" required></div>
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Service Date') }}</label><input type="date" name="service_date" value="{{ old('service_date', optional($latestBookingLog->service_date)->format('Y-m-d')) }}" class="app-input mt-1" required></div>
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Confirmation Number') }}</label><input type="text" name="confirmation_number" value="{{ old('confirmation_number', $latestBookingLog->confirmation_number ?? '') }}" class="app-input mt-1" required></div>
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Adult') }}</label><input type="number" name="pax_adult" min="0" value="{{ old('pax_adult', (int) ($latestBookingLog->pax_adult ?? 0)) }}" class="app-input mt-1" required></div>
                                    <div><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Pax Child') }}</label><input type="number" name="pax_child" min="0" value="{{ old('pax_child', (int) ($latestBookingLog->pax_child ?? 0)) }}" class="app-input mt-1" required></div>
                                    <div class="sm:col-span-2"><label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Booking Note') }} <span class="text-xs font-normal text-gray-400">({{ ui_phrase('Optional') }})</span></label><textarea name="notes" rows="3" maxlength="5000" class="app-input mt-1 w-full" placeholder="{{ ui_phrase('Enter special requests or additional booking information...') }}">{{ old('notes', $latestBookingLog->notes ?? '') }}</textarea></div>
                                    <div class="sm:col-span-2 flex justify-end gap-2">
                                        <button type="button" class="btn-ghost" x-on:click.prevent="$dispatch('close-modal', 'edit-book-service-modal-edit-{{ $quotationItem->id }}')">{{ ui_phrase('Cancel') }}</button>
                                        <button type="submit" class="btn-primary">{{ ui_phrase('Update Booking Service') }}</button>
                                    </div>
                                </form>
                            </div>
                        </x-modal>
                        @if (! $isCancelled)
                            <x-modal name="cancel-book-service-modal-edit-{{ $quotationItem->id }}" focusable maxWidth="2xl">
                                <div class="p-5">
                                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Cancel Item') }}</h3>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $displayDescription }}</p>
                                    <form method="POST" action="{{ route('bookings.services.cancel', ['booking' => $booking, 'quotationItem' => $quotationItem]) }}" class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                                        @csrf
                                        @method('PATCH')
                                        <div class="space-y-3">
                                            @if ($serviceCancellationPolicyText !== '')
                                                <div class="rounded border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200">
                                                    <p class="font-semibold">{{ ui_phrase('Cancellation Policy') }}</p>
                                                    <div class="mt-1 space-y-1 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-1">
                                                        {!! $serviceCancellationPolicyText !!}
                                                    </div>
                                                </div>
                                            @endif
                                            @if (! $hasCancellationPolicyReference)
                                                <div class="rounded border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800 dark:border-blue-700 dark:bg-blue-900/20 dark:text-blue-200">
                                                    {{ ui_phrase('Cancellation policy is not available for this service item. Please input cancellation fee manually. The value will be saved as default policy for this service item.') }}
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Cancellation Policy') }}</label>
                                                    <textarea name="cancellation_policy_text" rows="6" class="app-input mt-1" data-wysiwyg="true">{{ old('cancellation_policy_text') }}</textarea>
                                                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('This policy will be saved to the related service item.') }}</p>
                                                </div>
                                            @endif
                                        </div>
                                        <div
                                            class="space-y-3"
                                            x-data="{
                                                feeType: @js(old('cancellation_fee_type', $prefillCancellationFeeType)),
                                                currencyBadge: @js($cancelFeeCurrencyBadge),
                                                baseLabel: @js(ui_phrase('Cancellation Fee')),
                                                get isPercent() {
                                                    return String(this.feeType || '').toLowerCase() === 'percent';
                                                }
                                            }"
                                        >
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">{{ ui_phrase('Type') }}</label>
                                                <select
                                                    name="cancellation_fee_type"
                                                    class="app-input mt-1"
                                                    required
                                                    x-model="feeType"
                                                    data-cancel-fee-type
                                                    data-item-id="{{ $quotationItem->id }}"
                                                    data-currency-badge="{{ $cancelFeeCurrencyBadge }}"
                                                >
                                                    <option value="nominal" @selected($prefillCancellationFeeType==='nominal')>{{ ui_phrase('Fixed') }}</option>
                                                    <option value="percent" @selected($prefillCancellationFeeType==='percent')>{{ ui_phrase('Percent') }}</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label
                                                    id="cancel-fee-label-{{ $quotationItem->id }}"
                                                    data-cancel-fee-label
                                                    class="block text-xs font-semibold text-gray-600 dark:text-gray-300"
                                                    x-text="isPercent ? `${baseLabel} (%)` : baseLabel"
                                                >{{ old('cancellation_fee_type', $prefillCancellationFeeType) === 'percent' ? ui_phrase('Cancellation Fee') . ' (%)' : ui_phrase('Cancellation Fee') }}</label>
                                                <div class="relative">
                                                    <div x-effect="const badge = $el.querySelector('[data-money-badge]'); if (badge) { badge.textContent = isPercent ? '%' : currencyBadge; badge.dataset.moneyBadgeDefault = currencyBadge; }">
                                                        <x-money-input
                                                            id="cancel-fee-{{ $quotationItem->id }}"
                                                            name="cancellation_fee"
                                                            :value="old('cancellation_fee', $prefillCancellationFeeValue)"
                                                            :currency="$activeCurrencyCode"
                                                            :badge="$cancelFeeCurrencyBadge"
                                                            min="0"
                                                            step="0.01"
                                                            required
                                                        />
                                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ ui_phrase('Exchange Rate') }}: 1 {{ $activeCurrencyCode }} = IDR {{ rtrim(rtrim(number_format($bookingExchangeRate, 8, '.', ','), '0'), '.') }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex justify-end gap-2 lg:col-span-2">
                                            <button type="button" class="btn-ghost" x-on:click.prevent="$dispatch('close-modal', 'cancel-book-service-modal-edit-{{ $quotationItem->id }}')">{{ ui_phrase('Close') }}</button>
                                            <button type="submit" class="btn-primary">{{ ui_phrase('Save') }}</button>
                                        </div>
                                    </form>
                                </div>
                            </x-modal>
                        @endif
                    @endif
            @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-sm text-gray-500">{{ ui_phrase('No :entity available.', ['entity' => ui_phrase('Items')]) }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (() => {
                const baseLabel = @json(ui_phrase('Cancellation Fee'));
                const syncCancellationField = (select) => {
                    const itemId = select?.dataset?.itemId;
                    if (!itemId) return;
                    const form = select.closest('form');
                    const badge = form?.querySelector('[data-money-badge="1"]');
                    const label = document.getElementById(`cancel-fee-label-${itemId}`);
                    const currency = select.dataset.currencyBadge || 'IDR';
                    const isPercent = String(select.value || '').toLowerCase() === 'percent';
                    if (badge) {
                        badge.textContent = isPercent ? '%' : currency;
                        badge.dataset.moneyBadgeDefault = currency;
                    }
                    if (label) label.textContent = isPercent ? `${baseLabel} (%)` : baseLabel;
                };

                const syncCancellationFeeBadges = () => {
                    document.querySelectorAll('select[data-cancel-fee-type]').forEach((select) => {
                        syncCancellationField(select);
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', syncCancellationFeeBadges);
                } else {
                    syncCancellationFeeBadges();
                }

                document.addEventListener('open-modal', () => {
                    setTimeout(syncCancellationFeeBadges, 0);
                });

                document.addEventListener('change', (event) => {
                    const target = event.target;
                    if (target && target.matches('select[data-cancel-fee-type]')) {
                        syncCancellationField(target);
                    }
                });

                document.addEventListener('input', (event) => {
                    const target = event.target;
                    if (target && target.matches('select[data-cancel-fee-type]')) {
                        syncCancellationField(target);
                    }
                });
            })();
        </script>
    @endpush
@endonce
