@php
    $buttonLabel = $buttonLabel ?? ui_phrase('Save');
    $itinerary = $itinerary ?? null;
    $inquiries = $inquiries ?? collect();
    $airports = $airports ?? collect();
    $hotels = $hotels ?? collect();
    $transportUnits = $transportUnits ?? collect();
    $islandTransfers = $islandTransfers ?? collect();
    $destinations = $destinations ?? collect();
    $destinationNameById = $destinations->pluck('name', 'id')->toArray();
    $prefillInquiryId = $prefillInquiryId ?? null;
    $normalizePointType = static fn ($value, string $default = ''): string => trim((string) $value) !== ''
        ? trim((string) $value)
        : $default;
    $mealPeriodOptions = \App\Models\FoodBeverage::mealPeriodOptions();
    $normalizeMealPeriodTokens = static fn ($value): array => \App\Models\FoodBeverage::normalizeMealPeriodTokens($value);
    $resolveRegionLabel = static function (...$candidates): string {
        foreach ($candidates as $candidate) {
            $value = trim((string) $candidate);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    };
    $selectedInquiryId = old('inquiry_id', $itinerary->inquiry_id ?? $prefillInquiryId);
    $durationDays = max(1, min(7, (int) old('duration_days', $itinerary->duration_days ?? 1)));
    $durationNights = max(
        0,
        min(
            6,
            $durationDays,
            (int) old('duration_nights', $itinerary->duration_nights ?? max(0, ($itinerary->duration_days ?? 1) - 1)),
        ),
    );

    $rawAttractions = old('itinerary_items');
    if (!is_array($rawAttractions)) {
        $rawAttractions = [];
        if (isset($itinerary)) {
            foreach ($itinerary->touristAttractions as $a) {
                $rawAttractions[] = [
                    'tourist_attraction_id' => $a->id,
                    'day_number' => $a->pivot->day_number ?? 1,
                    'start_time' => $a->pivot->start_time ? substr((string) $a->pivot->start_time, 0, 5) : '',
                    'end_time' => $a->pivot->end_time ? substr((string) $a->pivot->end_time, 0, 5) : '',
                    'travel_minutes_to_next' => $a->pivot->travel_minutes_to_next ?? null,
                    'visit_order' => $a->pivot->visit_order ?? null,
                ];
            }
        }
    }

    $rawActivities = old('itinerary_activity_items');
    if (!is_array($rawActivities)) {
        $rawActivities = [];
        if (isset($itinerary)) {
            foreach ($itinerary->itineraryActivities as $a) {
                $rawActivities[] = [
                    'activity_id' => $a->activity_id,
                    'pax' => $a->pax ?? 1,
                    'day_number' => $a->day_number ?? 1,
                    'start_time' => $a->start_time ? substr((string) $a->start_time, 0, 5) : '',
                    'end_time' => $a->end_time ? substr((string) $a->end_time, 0, 5) : '',
                    'travel_minutes_to_next' => $a->travel_minutes_to_next ?? null,
                    'visit_order' => $a->visit_order ?? null,
                ];
            }
        }
    }
    $rawIslandTransfers = old('itinerary_island_transfer_items');
    if (!is_array($rawIslandTransfers)) {
        $rawIslandTransfers = [];
        if (isset($itinerary)) {
            foreach ($itinerary->itineraryIslandTransfers as $t) {
                $rawIslandTransfers[] = [
                    'island_transfer_id' => $t->island_transfer_id,
                    'pax' => $t->pax ?? 1,
                    'day_number' => $t->day_number ?? 1,
                    'start_time' => $t->start_time ? substr((string) $t->start_time, 0, 5) : '',
                    'end_time' => $t->end_time ? substr((string) $t->end_time, 0, 5) : '',
                    'travel_minutes_to_next' => $t->travel_minutes_to_next ?? null,
                    'visit_order' => $t->visit_order ?? null,
                ];
            }
        }
    }
    $rawFoodBeverages = old('itinerary_food_beverage_items');
    if (!is_array($rawFoodBeverages)) {
        $rawFoodBeverages = [];
        if (isset($itinerary)) {
            foreach ($itinerary->itineraryFoodBeverages as $f) {
                $rawFoodBeverages[] = [
                    'food_beverage_id' => $f->food_beverage_id,
                    'pax' => $f->pax ?? 1,
                    'day_number' => $f->day_number ?? 1,
                    'start_time' => $f->start_time ? substr((string) $f->start_time, 0, 5) : '',
                    'end_time' => $f->end_time ? substr((string) $f->end_time, 0, 5) : '',
                    'travel_minutes_to_next' => $f->travel_minutes_to_next ?? null,
                    'visit_order' => $f->visit_order ?? null,
                ];
            }
        }
    }

    $touristAttractionsSorted = collect($touristAttractions ?? [])
        ->sortBy(function ($item) {
            $city = strtolower(trim((string) ($item->city ?? '')));
            $name = strtolower(trim((string) ($item->name ?? '')));
            return $city . '|' . $name;
        })
        ->values();
    $activitiesSorted = collect($activities ?? [])
        ->sortBy(function ($item) {
            $city = strtolower(trim((string) ($item->vendor?->city ?? '')));
            $name = strtolower(trim((string) ($item->name ?? '')));
            $vendor = strtolower(trim((string) ($item->vendor?->name ?? '')));
            return $city . '|' . $name . '|' . $vendor;
        })
        ->values();
    $islandTransfersSorted = collect($islandTransfers ?? [])
        ->sortBy(function ($item) use ($resolveRegionLabel) {
            $region = strtolower(
                $resolveRegionLabel(
                    $item->vendor?->city ?? '',
                    $item->vendor?->province ?? '',
                    $item->vendor?->location ?? '',
                ),
            );
            $vendor = strtolower(trim((string) ($item->vendor?->name ?? '')));
            $name = strtolower(trim((string) ($item->name ?? '')));
            return $region . '|' . $vendor . '|' . $name;
        })
        ->values();
    $foodBeveragesSorted = collect($foodBeverages ?? [])
        ->sortBy(function ($item) {
            $city = strtolower(trim((string) ($item->vendor?->city ?? '')));
            $name = strtolower(trim((string) ($item->name ?? '')));
            $vendor = strtolower(trim((string) ($item->vendor?->name ?? '')));
            return $city . '|' . $name . '|' . $vendor;
        })
        ->values();
    $buildItemRegionRow = static function ($region, $destination = '', $city = '', $province = '', $location = '') use ($resolveRegionLabel): ?array {
        $regionLabel = $resolveRegionLabel($region, $city, $province, $location);
        if ($regionLabel === '') {
            return null;
        }

        return [
            'region' => $regionLabel,
            'destination' => trim((string) $destination),
            'city' => trim((string) $city),
            'province' => trim((string) $province),
            'location' => trim((string) $location),
        ];
    };
    $itemRegions = collect()
        ->merge($touristAttractionsSorted->map(fn ($item) => $buildItemRegionRow(
            $resolveRegionLabel($item->city ?? '', $item->province ?? '', $item->location ?? ''),
            $item->destination?->name ?? ($destinationNameById[$item->destination_id] ?? ''),
            $item->city ?? '',
            $item->province ?? '',
            $item->location ?? '',
        )))
        ->merge($activitiesSorted->map(fn ($item) => $buildItemRegionRow(
            $resolveRegionLabel($item->vendor?->city ?? '', $item->vendor?->province ?? '', $item->vendor?->location ?? ''),
            $item->vendor?->destination?->name ?? '',
            $item->vendor?->city ?? '',
            $item->vendor?->province ?? '',
            $item->vendor?->location ?? '',
        )))
        ->merge($islandTransfersSorted->map(fn ($item) => $buildItemRegionRow(
            $resolveRegionLabel($item->vendor?->city ?? '', $item->vendor?->province ?? '', $item->vendor?->location ?? ''),
            $item->vendor?->destination?->name ?? '',
            $item->vendor?->city ?? '',
            $item->vendor?->province ?? '',
            $item->vendor?->location ?? '',
        )))
        ->merge($foodBeveragesSorted->map(fn ($item) => $buildItemRegionRow(
            $resolveRegionLabel($item->vendor?->city ?? '', $item->vendor?->province ?? '', $item->vendor?->location ?? ''),
            $item->vendor?->destination?->name ?? '',
            $item->vendor?->city ?? '',
            $item->vendor?->province ?? '',
            $item->vendor?->location ?? '',
        )))
        ->filter()
        ->unique(fn ($row) => strtolower(trim((string) ($row['destination'] ?? ''))) . '|' . strtolower(trim((string) ($row['region'] ?? ''))))
        ->sortBy(fn ($row) => strtolower(trim((string) ($row['destination'] ?? ''))) . '|' . strtolower(trim((string) ($row['region'] ?? ''))))
        ->values();
    $hotelsSorted = collect($hotels ?? [])
        ->sortBy(function ($item) {
            $city = strtolower(trim((string) ($item->city ?? '')));
            $name = strtolower(trim((string) ($item->name ?? '')));
            return $city . '|' . $name;
        })
        ->values();
    $hotelAreaOptions = $hotelsSorted
        ->map(function ($hotel) use ($destinationNameById) {
            $region = trim((string) ($hotel->city ?? ''));
            if ($region === '') {
                $region = trim((string) ($hotel->province ?? ''));
            }
            $destination = trim((string) ($destinationNameById[$hotel->destination_id] ?? ''));
            return [
                'region' => $region,
                'destination' => $destination,
                'city' => trim((string) ($hotel->city ?? '')),
                'province' => trim((string) ($hotel->province ?? '')),
                'location' => trim((string) ($hotel->address ?? '')),
                'latitude' => $hotel->latitude,
                'longitude' => $hotel->longitude,
            ];
        })
        ->filter(fn ($row) => trim((string) ($row['region'] ?? '')) !== '')
        ->unique(fn ($row) => strtolower(trim((string) ($row['destination'] ?? ''))).'|'.strtolower(trim((string) ($row['region'] ?? ''))))
        ->sortBy(fn ($row) => strtolower(trim((string) ($row['destination'] ?? '')).'|'.trim((string) ($row['region'] ?? ''))))
        ->values();
    $dailyEndPointTypes = old('daily_end_point_types');
    $dailyEndPointItems = old('daily_end_point_items');
    $dailyEndPointAreas = old('daily_end_point_areas');
    $dailyStartHotelBookingModes = old('daily_start_hotel_booking_modes');
    $dailyEndHotelBookingModes = old('daily_end_hotel_booking_modes');
    $dailyStartPointRoomIds = old('daily_start_point_room_ids');
    $dailyEndPointRoomIds = old('daily_end_point_room_ids');
    $dailyStartPointRoomCounts = old('daily_start_point_room_counts');
    $dailyEndPointRoomCounts = old('daily_end_point_room_counts');
    if (!is_array($dailyEndPointTypes) || !is_array($dailyEndPointItems)) {
        $dailyEndPointTypes = [];
        $dailyEndPointItems = [];
        $dailyEndPointAreas = [];
        if (isset($itinerary) && $itinerary->dayPoints->isNotEmpty()) {
            foreach ($itinerary->dayPoints as $dayPoint) {
                $day = (int) ($dayPoint->day_number ?? 0);
                if ($day <= 0) {
                    continue;
                }
                $dailyEndPointTypes[$day] = $normalizePointType($dayPoint->end_point_type ?? '', '');
                $dailyEndPointItems[$day] =
                    (string) ($dailyEndPointTypes[$day] === 'airport'
                        ? $dayPoint->end_airport_id ?? ''
                        : $dayPoint->end_hotel_id ?? '');
                $dailyEndPointRoomIds[$day] = (string) ($dayPoint->end_hotel_room_id ?? '');
                $dailyEndHotelBookingModes[$day] = (string) ($dayPoint->end_hotel_booking_mode ?? 'arranged');
                $dailyEndPointAreas[$day] = (string) ($dayPoint->end_hotel_area ?? '');
            }
        } elseif (isset($itinerary)) {
            foreach ($itinerary->hotels as $hotel) {
                $startDay = (int) ($hotel->pivot->day_number ?? 1);
                $nightCount = max(1, (int) ($hotel->pivot->night_count ?? 1));
                $roomCount = max(1, (int) ($hotel->pivot->room_count ?? 1));
                for ($day = $startDay; $day < $startDay + $nightCount; $day++) {
                    $dailyEndPointTypes[$day] = 'hotel';
                    $dailyEndPointItems[$day] = (string) $hotel->id;
                    $dailyEndPointRoomCounts[$day] = $roomCount;
                    $dailyEndPointRoomIds[$day] = '';
                    $dailyEndHotelBookingModes[$day] = 'arranged';
                    $dailyEndPointAreas[$day] = '';
                }
            }
        }
    }
    if (!is_array($dailyEndHotelBookingModes)) {
        $dailyEndHotelBookingModes = [];
    }
    if (!is_array($dailyStartHotelBookingModes)) {
        $dailyStartHotelBookingModes = [];
    }
    if (!is_array($dailyStartPointRoomIds)) {
        $dailyStartPointRoomIds = [];
    }
    if (!is_array($dailyEndPointRoomIds)) {
        $dailyEndPointRoomIds = [];
    }
    if (!is_array($dailyStartPointRoomCounts)) {
        $dailyStartPointRoomCounts = [];
    }
    if (!is_array($dailyEndPointRoomCounts)) {
        $dailyEndPointRoomCounts = [];
    }
    if (!is_array($dailyEndPointAreas)) {
        $dailyEndPointAreas = [];
    }
    $dailyStartPointTypes = old('daily_start_point_types');
    $dailyStartPointItems = old('daily_start_point_items');
    $dailyStartPointAreas = old('daily_start_point_areas');
    $dailyTransportUnitItems = old('daily_transport_units');
    $dailyTransportUnitItemsByDay = [];
    if (is_array($dailyTransportUnitItems)) {
        foreach ($dailyTransportUnitItems as $transportRow) {
            if (!is_array($transportRow)) {
                continue;
            }
            $day = (int) ($transportRow['day_number'] ?? 0);
            if ($day <= 0) {
                continue;
            }
            $dailyTransportUnitItemsByDay[$day] = $dailyTransportUnitItemsByDay[$day] ?? [];
            $dailyTransportUnitItemsByDay[$day][] = [
                'day_number' => $day,
                'transport_unit_id' => (string) ($transportRow['transport_unit_id'] ?? ''),
            ];
        }
    } elseif (isset($itinerary)) {
        foreach ($itinerary->itineraryTransportUnits as $transportItem) {
            $day = (int) ($transportItem->day_number ?? 0);
            if ($day <= 0) {
                continue;
            }
            $dailyTransportUnitItemsByDay[$day] = $dailyTransportUnitItemsByDay[$day] ?? [];
            $dailyTransportUnitItemsByDay[$day][] = [
                'day_number' => $day,
                'transport_unit_id' => (string) ($transportItem->transport_unit_id ?? ''),
            ];
        }
    }
    $dailyTransportUnitItems = [];
    for ($day = 1; $day <= $durationDays; $day++) {
        $rowsForDay = $dailyTransportUnitItemsByDay[$day] ?? [];
        if (!is_array($rowsForDay) || count($rowsForDay) === 0) {
            $rowsForDay = [[
                'day_number' => $day,
                'transport_unit_id' => '',
            ]];
        }
        $dailyTransportUnitItems[$day] = array_values(array_slice($rowsForDay, 0, 10));
    }
    if (!is_array($dailyStartPointTypes) || !is_array($dailyStartPointItems)) {
        $dailyStartPointTypes = [];
        $dailyStartPointItems = [];
        $dailyStartPointAreas = [];
        if (isset($itinerary) && $itinerary->dayPoints->isNotEmpty()) {
            foreach ($itinerary->dayPoints as $dayPoint) {
                $day = (int) ($dayPoint->day_number ?? 0);
                if ($day <= 0) {
                    continue;
                }
                $dailyStartPointTypes[$day] = $normalizePointType($dayPoint->start_point_type ?? '', '');
                $dailyStartPointItems[$day] =
                    (string) ($dailyStartPointTypes[$day] === 'airport'
                        ? $dayPoint->start_airport_id ?? ''
                        : $dayPoint->start_hotel_id ?? '');
                $dailyStartPointRoomIds[$day] = (string) ($dayPoint->start_hotel_room_id ?? '');
                $dailyStartHotelBookingModes[$day] = (string) ($dayPoint->start_hotel_booking_mode ?? 'arranged');
                $dailyStartPointAreas[$day] = (string) ($dayPoint->start_hotel_area ?? '');
            }
        }
        for ($day = 1; $day <= $durationDays; $day++) {
            if (!isset($dailyStartPointTypes[$day])) {
                $dailyStartPointTypes[$day] = '';
            }
            if (!isset($dailyStartPointItems[$day])) {
                $dailyStartPointItems[$day] = '';
            }
            if (!isset($dailyStartPointAreas[$day])) {
                $dailyStartPointAreas[$day] = '';
            }
        }
    }
    if (!is_array($dailyStartPointAreas)) {
        $dailyStartPointAreas = [];
    }
    $dailyMainExperienceTypes = old('daily_main_experience_types');
    $dailyMainExperienceItems = old('daily_main_experience_items');
    $dailyBreakStartTimes = old('break_start_times');
    $dailyBreakEndTimes = old('break_end_times');
    if (!is_array($dailyBreakStartTimes)) {
        $dailyBreakStartTimes = [];
    }
    if (!is_array($dailyBreakEndTimes)) {
        $dailyBreakEndTimes = [];
    }
    if (isset($itinerary) && $itinerary->dayPoints->isNotEmpty()) {
        foreach ($itinerary->dayPoints as $dayPoint) {
            $day = (int) ($dayPoint->day_number ?? 0);
            if ($day <= 0) {
                continue;
            }
            if (!array_key_exists($day, $dailyBreakStartTimes)) {
                $dailyBreakStartTimes[$day] = $dayPoint->break_start_time
                    ? substr((string) $dayPoint->break_start_time, 0, 5)
                    : '';
            }
            if (!array_key_exists($day, $dailyBreakEndTimes)) {
                $dailyBreakEndTimes[$day] = $dayPoint->break_end_time
                    ? substr((string) $dayPoint->break_end_time, 0, 5)
                    : '';
            }
        }
    }
    if (!is_array($dailyMainExperienceTypes) || !is_array($dailyMainExperienceItems)) {
        $dailyMainExperienceTypes = [];
        $dailyMainExperienceItems = [];
        if (isset($itinerary) && $itinerary->dayPoints->isNotEmpty()) {
            foreach ($itinerary->dayPoints as $dayPoint) {
                $day = (int) ($dayPoint->day_number ?? 0);
                if ($day <= 0) {
                    continue;
                }
                $type = (string) ($dayPoint->main_experience_type ?? '');
                if (!in_array($type, ['attraction', 'activity', 'fnb'], true)) {
                    $type = '';
                }
                $dailyMainExperienceTypes[$day] = $type;
                $dailyMainExperienceItems[$day] =
                    (string) ($type === 'attraction'
                        ? $dayPoint->main_tourist_attraction_id ?? ''
                        : ($type === 'activity'
                            ? $dayPoint->main_activity_id ?? ''
                            : ($type === 'fnb'
                                ? $dayPoint->main_food_beverage_id ?? ''
                                : '')));
            }
        }
    }
    $itineraryInclude = old('itinerary_include', (string) ($itinerary->itinerary_include ?? ''));
    $itineraryExclude = old('itinerary_exclude', (string) ($itinerary->itinerary_exclude ?? ''));
    $tourHighlights = old('tour_highlights', (string) ($itinerary->tour_highlights ?? ''));
    $termConditions = old('term_conditions', (string) ($itinerary->term_conditions ?? ''));

    $rows = collect();
    foreach ($rawAttractions as $i => $item) {
        $rows->push([
            'item_type' => 'attraction',
            'tourist_attraction_id' => $item['tourist_attraction_id'] ?? '',
            'activity_id' => '',
            'island_transfer_id' => '',
            'food_beverage_id' => '',
            'pax' => 1,
            'day_number' => (int) ($item['day_number'] ?? 1),
            'start_time' => $item['start_time'] ?? '',
            'end_time' => $item['end_time'] ?? '',
            'travel_minutes_to_next' => $item['travel_minutes_to_next'] ?? '',
            'visit_order' => $item['visit_order'] ?? null,
            '_sort' => $i,
        ]);
    }
    foreach ($rawActivities as $i => $item) {
        $activityId = (int) ($item['activity_id'] ?? 0);
        $rows->push([
            'item_type' => 'activity',
            'tourist_attraction_id' => '',
            'activity_id' => $activityId > 0 ? (string) $activityId : '',
            'island_transfer_id' => '',
            'food_beverage_id' => '',
            'pax' => max(1, (int) ($item['pax'] ?? 1)),
            'day_number' => (int) ($item['day_number'] ?? 1),
            'start_time' => $item['start_time'] ?? '',
            'end_time' => $item['end_time'] ?? '',
            'travel_minutes_to_next' => $item['travel_minutes_to_next'] ?? '',
            'visit_order' => $item['visit_order'] ?? null,
            '_sort' => 100000 + $i,
        ]);
    }
    foreach ($rawIslandTransfers as $i => $item) {
        $islandTransferId = (int) ($item['island_transfer_id'] ?? 0);
        $rows->push([
            'item_type' => 'transfer',
            'tourist_attraction_id' => '',
            'activity_id' => '',
            'island_transfer_id' => $islandTransferId > 0 ? (string) $islandTransferId : '',
            'food_beverage_id' => '',
            'pax' => max(1, (int) ($item['pax'] ?? 1)),
            'day_number' => (int) ($item['day_number'] ?? 1),
            'start_time' => $item['start_time'] ?? '',
            'end_time' => $item['end_time'] ?? '',
            'travel_minutes_to_next' => $item['travel_minutes_to_next'] ?? '',
            'visit_order' => $item['visit_order'] ?? null,
            '_sort' => 150000 + $i,
        ]);
    }
    foreach ($rawFoodBeverages as $i => $item) {
        $rows->push([
            'item_type' => 'fnb',
            'tourist_attraction_id' => '',
            'activity_id' => '',
            'island_transfer_id' => '',
            'food_beverage_id' => $item['food_beverage_id'] ?? '',
            'pax' => max(1, (int) ($item['pax'] ?? 1)),
            'day_number' => (int) ($item['day_number'] ?? 1),
            'start_time' => $item['start_time'] ?? '',
            'end_time' => $item['end_time'] ?? '',
            'travel_minutes_to_next' => $item['travel_minutes_to_next'] ?? '',
            'visit_order' => $item['visit_order'] ?? null,
            '_sort' => 200000 + $i,
        ]);
    }
    $rowsByDay = $rows
        ->sort(function ($a, $b) {
            if ($a['day_number'] !== $b['day_number']) {
                return $a['day_number'] <=> $b['day_number'];
            }
            if (($a['visit_order'] ?? 999999) !== ($b['visit_order'] ?? 999999)) {
                return ($a['visit_order'] ?? 999999) <=> ($b['visit_order'] ?? 999999);
            }
            return $a['_sort'] <=> $b['_sort'];
        })
        ->groupBy('day_number');

    $inquiryPreviewData = [];
    foreach ($inquiries as $inquiry) {
        $latestFollowUp = $inquiry->followUps->first();
        $inquiryPreviewData[(string) $inquiry->id] = [
            'inquiry_number' => (string) ($inquiry->inquiry_number ?? '-'),
            'customer' => trim(
                (string) (($inquiry->customer?->code ? '(' . $inquiry->customer->code . ') ' : '') .
                    ($inquiry->customer?->name ?? '-')),
            ),
            'status' => (string) ($inquiry->status ?? '-'),
            'priority' => (string) ($inquiry->priority ?? '-'),
            'source' => (string) ($inquiry->source ?? '-'),
            'creator_name' => ui_user_name($inquiry->creator),
            'assigned_name' => ui_user_name($inquiry->handledBy ?? $inquiry->assignedTo),
            'itinerary_count' => (int) ($inquiry->itineraries_count ?? 0),
            'deadline' => $inquiry->deadline ? $inquiry->deadline->format('Y-m-d') : '-',
            'created_at_iso' => $inquiry->created_at ? $inquiry->created_at->toIso8601String() : null,
            'notes' => \App\Support\SafeRichText::sanitize($inquiry->notes ?? null) ?: '-',
            'reminder_note' => \App\Support\SafeRichText::sanitize($latestFollowUp?->note ?? null) ?: '-',
            'reminder_reason' => \App\Support\SafeRichText::sanitize($latestFollowUp?->done_reason ?? null) ?: '-',
        ];
    }
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <p class="font-semibold">{{ ui_phrase('Please fix the following errors:') }}</p>
        <ul class="mt-2 list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="space-y-4 itinerary-form-page" data-itinerary-wizard>
    <div class="itinerary-wizard-shell rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="itinerary-wizard-steps">
            <button type="button" class="itinerary-wizard-step is-active" data-wizard-step-chip="1">
                <span class="itinerary-wizard-step__index">1</span>
                <span class="itinerary-wizard-step__label">{{ __('itinerary_form.wizard.step_basic_info') }}</span>
            </button>
            <button type="button" class="itinerary-wizard-step" data-wizard-step-chip="2">
                <span class="itinerary-wizard-step__index">2</span>
                <span class="itinerary-wizard-step__label">{{ __('itinerary_form.wizard.step_day_planner') }}</span>
            </button>
            <button type="button" class="itinerary-wizard-step" data-wizard-step-chip="3">
                <span class="itinerary-wizard-step__index">3</span>
                <span class="itinerary-wizard-step__label">{{ __('itinerary_form.wizard.step_include_exclude') }}</span>
            </button>
            <button type="button" class="itinerary-wizard-step" data-wizard-step-chip="4">
                <span class="itinerary-wizard-step__index">4</span>
                <span class="itinerary-wizard-step__label">{{ __('itinerary_form.wizard.step_review') }}</span>
            </button>
        </div>
        <div class="itinerary-wizard-progress-track mt-2">
            <div class="itinerary-wizard-progress-fill" data-wizard-progress-fill style="width: 25%;"></div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-9">
    <section data-wizard-step="1" class="space-y-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Inquiry') }} <span><i>{{ ui_phrase('(Optional)') }}</i></span></label>
        <select id="inquiry-select" name="inquiry_id"
            class="mt-1 dark:border-gray-600 app-input">
            <option value="">{{ ui_phrase('Independent itinerary (no inquiry)') }}</option>
            @foreach ($inquiries as $inquiry)
                <option value="{{ $inquiry->id }}" @selected((string) $selectedInquiryId === (string) $inquiry->id)>
                    {{ date('y-m-d',strtotime($inquiry->deadline)) }}
                    @if (!empty($inquiry->customer?->name))
                        | {{ $inquiry->customer->name }}
                    @endif
                    - {{ ui_phrase($inquiry->status?? "") }} | Itineraries: {{ (int) ($inquiry->itineraries_count ?? 0) }}
                </option>
            @endforeach
        </select>
        @error('inquiry_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Title') }}</label>
        <input name="title" value="{{ old('title', $itinerary->title ?? '') }}"
            class="mt-1 dark:border-gray-600 app-input"
            placeholder="{{ ui_phrase('Example: 3D2N Tour Package') }}"
            required>
    </div>
    <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
        <div class="md:col-span-6">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Destination') }}</label>
            <div class="relative mt-1">
                <input id="itinerary-destination" name="destination"
                    value="{{ old('destination', $itinerary->destination ?? '') }}"
                    data-endpoint="{{ route('itineraries.destination-suggestions') }}" autocomplete="off"
                    placeholder="{{ ui_phrase('Example: Bali, Lombok, Jakarta') }}"
                    class="dark:border-gray-600 app-input"
                    required>
                <div id="itinerary-destination-dropdown"
                    class="absolute z-50 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-600 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900">
                </div>
            </div>
            @error('destination')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="md:col-span-3">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Duration (Days)') }}</label>
            <input id="duration-days" name="duration_days" type="number" min="1" max="10" step="1" inputmode="numeric"
                value="{{ $durationDays }}"
                class="mt-1 dark:border-gray-600 app-input"
                required>
        </div>
        <div class="md:col-span-3">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Duration (Nights)') }}</label>
            <input id="duration-nights" name="duration_nights" type="number" min="0" max="6" step="1" inputmode="numeric"
                value="{{ $durationNights }}"
                class="mt-1 dark:border-gray-600 app-input"
                required>
            @error('duration_nights')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ ui_phrase('Description') }} <span><i>{{ ui_phrase('(Optional)') }}</i></span></label>
        <textarea name="description" rows="4"
            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">{{ old('description', $itinerary->description ?? '') }}</textarea>
    </div>
    </section>

    <input type="hidden" id="hotel-stays-hidden-enabled" value="1" class="app-input">
    <div id="hotel-stays-hidden"></div>
    @error('hotel_stays')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('hotel_stays.*')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('hotel_stays.*.room_count')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('daily_start_point_room_ids.*')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('daily_start_point_areas.*')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('daily_end_point_room_ids.*')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('daily_end_point_areas.*')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('daily_transport_units')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
    @error('daily_transport_units.*.transport_unit_id')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror

    <section data-wizard-step="2" class="space-y-2 hidden">
        <div class="itinerary-day-wizard rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-900/40">
            <div class="flex items-center justify-between gap-2">
                <button type="button" class="btn-secondary-sm" data-day-wizard-prev>{{ __('itinerary_form.wizard.previous_day') }}</button>
                <div id="itinerary-day-wizard-tabs" class="itinerary-day-wizard-tabs flex flex-wrap items-center justify-center gap-2"></div>
                <button type="button" class="btn-secondary-sm" data-day-wizard-next>{{ __('itinerary_form.wizard.next_day') }}</button>
            </div>
        </div>
        <div id="day-sections" class="space-y-3">
            @for ($day = 1; $day <= $durationDays; $day++)
                @php
                    $dayRows = collect($rowsByDay->get($day, collect()));
                    $existingDayPoint = isset($itinerary)
                        ? $itinerary->dayPoints->firstWhere('day_number', $day)
                        : null;
                    $dayStart = old(
                        "day_start_times.$day",
                        $existingDayPoint?->day_start_time
                            ? substr((string) $existingDayPoint->day_start_time, 0, 5)
                            : '',
                    );
                    if ($dayStart === '') {
                        foreach ($dayRows as $r) {
                            if (!empty($r['start_time'])) {
                                $dayStart = substr((string) $r['start_time'], 0, 5);
                                break;
                            }
                        }
                    }
                @endphp
                <div class="day-section rounded-xl border border-gray-400 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                    data-day="{{ $day }}">
                    @php
                        $startType = $normalizePointType($dailyStartPointTypes[$day] ?? '', '');
                        $startItem = (string) ($dailyStartPointItems[$day] ?? '');
                        $startArea = (string) ($dailyStartPointAreas[$day] ?? '');
                        $startRoomId = (string) ($dailyStartPointRoomIds[$day] ?? '');
                        $startHotelBookingMode = (string) ($dailyStartHotelBookingModes[$day] ?? 'arranged');
                        if (!in_array($startHotelBookingMode, ['arranged', 'self'], true)) {
                            $startHotelBookingMode = 'arranged';
                        }
                        $endType = $normalizePointType($dailyEndPointTypes[$day] ?? '', '');
                        $endItem = (string) ($dailyEndPointItems[$day] ?? '');
                        $endArea = (string) ($dailyEndPointAreas[$day] ?? '');
                        $endRoomId = (string) ($dailyEndPointRoomIds[$day] ?? '');
                        $endHotelBookingMode = (string) ($dailyEndHotelBookingModes[$day] ?? 'arranged');
                        if (!in_array($endHotelBookingMode, ['arranged', 'self'], true)) {
                            $endHotelBookingMode = 'arranged';
                        }
                        $dayStartTravelMinutes = old(
                            "day_start_travel_minutes.$day",
                            isset($existingDayPoint)
                                ? (string) ($existingDayPoint->day_start_travel_minutes ?? '')
                                : '',
                        );
                        $breakStart = (string) ($dailyBreakStartTimes[$day] ?? '');
                        $breakEnd = (string) ($dailyBreakEndTimes[$day] ?? '');
                        $mainExperienceType = (string) ($dailyMainExperienceTypes[$day] ?? '');
                        $mainExperienceItem = (string) ($dailyMainExperienceItems[$day] ?? '');
                    @endphp
                    <div class="day-card-header mb-3 min-w-0">
                        <div class="app-day-header day-card-header-pill min-w-0 flex-1">
                            <p class="day-title-label app-day-header-title">Day {{ $day }}</p>
                            <p class="day-endpoint-badge app-day-header-meta">
                                Starts at: <span class="day-starts-at-label">{{ ui_phrase('Not set') }}</span>
                                <span class="mx-1">|</span>
                                Ends at: <span class="day-ends-at-label">{{ ui_phrase('Not set') }}</span>
                            </p>
                        </div>
                    </div>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 xl:flex-nowrap">
                        <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                            <label class="whitespace-nowrap text-xs text-gray-500">{{ ui_phrase('Start Tour') }}</label>
                            <input type="time" value="{{ $dayStart }}"
                                name="day_start_times[{{ $day }}]"
                                class="day-start-time dark:border-gray-600 app-input w-full sm:w-36">
                            <label class="whitespace-nowrap text-xs text-gray-500">{{ ui_phrase('End Tour') }}</label>
                            <input type="time" value=""
                                class="day-end-time text-gray-700 dark:border-gray-600 app-input w-full sm:w-36"
                                readonly>
                        </div>
                    </div>
                    <input type="hidden" value="{{ $breakStart }}"
                        name="break_start_times[{{ $day }}]"
                        class="day-break-start-time app-input">
                    <input type="hidden" value="{{ $breakEnd }}"
                        name="break_end_times[{{ $day }}]"
                        class="day-break-end-time app-input">
                    <div class="mb-3">
                        @php
                            $dayTransportRows = $dailyTransportUnitItems[$day] ?? [];
                            if (!is_array($dayTransportRows) || count($dayTransportRows) === 0) {
                                $dayTransportRows = [[
                                    'day_number' => $day,
                                    'transport_unit_id' => '',
                                ]];
                            }
                        @endphp
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                {{ ui_phrase('Day :day Transport Units', ['day' => $day]) }}
                            </label>
                            <div class="grid grid-cols-1 gap-2 md:grid-cols-12">
                                <div class="day-transport-units space-y-2 md:col-span-9">
                                    @foreach ($dayTransportRows as $transportRowIndex => $transportRow)
                                        <div class="day-transport-row flex items-center gap-2">
                                            <select
                                                class="day-transport-unit dark:border-gray-600 app-input flex-1">
                                                <option value="">{{ ui_phrase('Select transport unit') }}</option>
                                                @foreach ($transportUnits ?? collect() as $unit)
                                                    <option value="{{ $unit->id }}"
                                                        data-city="{{ $unit->transport?->vendor?->city ?? '' }}"
                                                        data-province="{{ $unit->transport?->vendor?->province ?? '' }}"
                                                        data-location="{{ $unit->transport?->vendor?->location ?? '' }}"
                                                        data-destination="{{ $unit->transport?->vendor?->destination?->name ?? '' }}"
                                                        @selected((string) ($transportRow['transport_unit_id'] ?? '') === (string) $unit->id)>
                                                        {{ $unit->transport?->name ?? $unit->name }}{{ !empty($unit->seat_capacity) ? ' (' . $unit->seat_capacity . ')' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" class="day-transport-day app-input" value="{{ $day }}">
                                            <button
                                                type="button"
                                                class="btn-ghost-sm day-transport-remove-btn {{ count($dayTransportRows) > 1 ? '' : 'hidden' }}"
                                                data-remove-transport="1"
                                                title="{{ ui_phrase('Remove transport') }}"
                                            >
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="md:col-span-3 md:justify-self-end md:sticky md:top-2 self-start">
                                    <button type="button" class="btn-outline-sm min-h-[42px] h-[42px] w-full md:w-auto" data-add-transport="1">
                                        {{ ui_phrase('Add Transport') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="mb-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 day-start-point-card dark:border-slate-600 dark:bg-slate-900/25">
                        <div class="space-y-2">
                            <label
                                class="day-start-point-label mb-1 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                <span class="mr-2 day-start-point-seq inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">-</span>
                                <span>{{ ui_phrase('Day :day Start Point', ['day' => $day]) }}</span>
                            </label>
                            <div class="mb-3 flex flex-col gap-2 md:flex-row">
                                <div class="md:w-1/4">
                                    <select name="daily_start_point_types[{{ $day }}]"
                                        class="day-start-point-type dark:border-gray-600 app-input">
                                        <option value="" @selected($startType === '')>{{ ui_phrase('Not set') }}</option>
                                        @if ($day !== 1)
                                            <option value="previous_day_end" @selected($startType === 'previous_day_end')>Previous Day
                                                Endpoint (Auto)</option>
                                        @endif
                                        <option value="hotel" @selected($startType === 'hotel')>{{ ui_phrase('Hotel') }}</option>
                                        <option value="airport" @selected($startType === 'airport')>{{ ui_phrase('Airport') }}</option>
                                    </select>
                                </div>
                                <div class="day-start-item-wrap {{ $startType === 'hotel' && $startHotelBookingMode === 'self' ? 'hidden' : '' }} md:w-1/4">
                                    <select name="daily_start_point_items[{{ $day }}]"
                                        class="day-start-point-item dark:border-gray-600 app-input">
                                        <option value="">{{ ui_phrase('Select start point item') }}</option>
                                        @foreach ($hotelsSorted as $hotel)
                                            <option value="{{ $hotel->id }}" data-point-type="hotel"
                                                data-location="{{ $hotel->address ?? '' }}"
                                                data-city="{{ $hotel->city ?? '' }}"
                                                data-province="{{ $hotel->province ?? '' }}"
                                                data-destination="{{ $destinationNameById[$hotel->destination_id] ?? '' }}"
                                                data-latitude="{{ $hotel->latitude ?? '' }}"
                                                data-longitude="{{ $hotel->longitude ?? '' }}"
                                                @selected($startType === 'hotel' && $startItem === (string) $hotel->id)>
                                                {{ $hotel->name }}
                                            </option>
                                        @endforeach
                                        @foreach ($airports ?? collect() as $airport)
                                            <option value="{{ $airport->id }}" data-point-type="airport"
                                                data-location="{{ $airport->location ?? '' }}"
                                                data-city="{{ $airport->city ?? '' }}"
                                                data-province="{{ $airport->province ?? '' }}"
                                                data-destination="{{ $destinationNameById[$airport->destination_id] ?? '' }}"
                                                data-latitude="{{ $airport->latitude ?? '' }}"
                                                data-longitude="{{ $airport->longitude ?? '' }}"
                                                @selected($startType === 'airport' && $startItem === (string) $airport->id)>
                                                {{ $airport->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="day-start-room-wrap {{ $startType === 'hotel' && $startHotelBookingMode !== 'self' ? '' : 'hidden' }} md:w-1/4">
                                    <select name="daily_start_point_room_ids[{{ $day }}]"
                                        class="day-start-room-select dark:border-gray-600 app-input"
                                        {{ $startType === 'hotel' && $startHotelBookingMode !== 'self' ? '' : 'disabled' }}>
                                        <option value="">{{ ui_phrase('Select room') }}</option>
                                        @foreach ($hotels as $hotel)
                                            @foreach ($hotel->rooms ?? collect() as $room)
                                                <option value="{{ $room->id }}"
                                                    data-hotel-id="{{ $hotel->id }}"
                                                    @selected($startType === 'hotel' && $startRoomId === (string) $room->id)>
                                                    {{ $room->rooms }}
                                                </option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                </div>
                                <div class="day-start-booking-wrap {{ $startType === 'hotel' ? '' : 'hidden' }} md:w-1/4">
                                    <select name="daily_start_hotel_booking_modes[{{ $day }}]"
                                        class="day-start-booking-mode dark:border-gray-600 app-input"
                                        {{ $startType === 'hotel' ? '' : 'disabled' }}>
                                        <option value="arranged" @selected($startHotelBookingMode === 'arranged')>{{ ui_phrase('Hotel arranged by us') }}</option>
                                        <option value="self" @selected($startHotelBookingMode === 'self')>{{ ui_phrase('Self-booked hotel') }}</option>
                                    </select>
                                </div>
                                <div class="day-start-area-wrap {{ $startType === 'hotel' && $startHotelBookingMode === 'self' ? '' : 'hidden' }} md:w-1/4">
                                    <select name="daily_start_point_areas[{{ $day }}]"
                                        class="day-start-point-area dark:border-gray-600 app-input"
                                        {{ $startType === 'hotel' && $startHotelBookingMode === 'self' ? '' : 'disabled' }}>
                                        <option value="">{{ ui_phrase('Select hotel area (region)') }}</option>
                                        @foreach ($hotelAreaOptions as $areaOption)
                                            <option value="{{ $areaOption['region'] }}"
                                                data-city="{{ $areaOption['city'] }}"
                                                data-province="{{ $areaOption['province'] }}"
                                                data-location="{{ $areaOption['location'] }}"
                                                data-destination="{{ $areaOption['destination'] }}"
                                                data-latitude="{{ $areaOption['latitude'] ?? '' }}"
                                                data-longitude="{{ $areaOption['longitude'] ?? '' }}"
                                                @selected($startArea === (string) ($areaOption['region'] ?? ''))>{{ $areaOption['region'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="travel-connector mb-3 w-full">
                        <div class="flex flex-wrap items-center gap-2 md:flex-nowrap">
                            <div class="input-with-left-affix w-full md:w-1/2">
                                <span class="input-left-affix">
                                    <svg viewBox="0 0 24 24" class="h-4 w-4 fill-current" aria-hidden="true" focusable="false">
                                        <path d="M5.5 11.5L7.3 6.9C7.6 6.1 8.3 5.5 9.2 5.5h5.6c.9 0 1.6.6 1.9 1.4l1.8 4.6c1 .2 1.8 1.1 1.8 2.2v2.3c0 .8-.7 1.5-1.5 1.5h-.5a2.3 2.3 0 01-4.6 0h-4.4a2.3 2.3 0 01-4.6 0h-.5c-.8 0-1.5-.7-1.5-1.5v-2.3c0-1.1.8-2 1.8-2.2zm3.1-4.2L7.2 11h9.6l-1.4-3.7a.8.8 0 00-.7-.5H9.3c-.3 0-.6.2-.7.5zM8.2 18.9c.5 0 .9-.4.9-.9s-.4-.9-.9-.9-.9.4-.9.9.4.9.9.9zm7.6 0c.5 0 .9-.4.9-.9s-.4-.9-.9-.9-.9.4-.9.9.4.9.9.9z"/>
                                    </svg>
                                </span>
                                <input type="number" min="0" step="5"
                                    name="day_start_travel_minutes[{{ $day }}]"
                                    value="{{ $dayStartTravelMinutes }}"
                                    class="day-start-travel dark:border-gray-600 app-input"
                                    placeholder="{{ ui_phrase('Estimated travel time to the next item (minutes)') }}"
                                    data-next-placeholder="{{ ui_phrase('Estimated travel time to the next item (minutes)') }}"
                                    data-endpoint-placeholder="{{ ui_phrase('Estimated travel time to end point (minutes)') }}">
                            </div>
                            <span class="day-start-travel-warning hidden text-xs font-medium text-amber-700 dark:text-amber-300">
                                {{ __('itinerary_form.validation.connector_estimate_hint') }}
                            </span>
                        </div>
                    </div>

                    <div class="day-items space-y-2">
                        @forelse ($dayRows as $r)
                            @php
                                $rowItemId =
                                    $r['item_type'] === 'attraction'
                                        ? (string) ($r['tourist_attraction_id'] ?? '')
                                        : ($r['item_type'] === 'activity'
                                            ? (string) ($r['activity_id'] ?? '')
                                            : ($r['item_type'] === 'transfer'
                                                ? (string) ($r['island_transfer_id'] ?? '')
                                                : (string) ($r['food_beverage_id'] ?? '')));
                                $isRowMainExperience =
                                    $mainExperienceType !== '' &&
                                    $mainExperienceType === (string) ($r['item_type'] ?? '') &&
                                    $mainExperienceItem !== '' &&
                                    $mainExperienceItem === $rowItemId;
                            @endphp
                            <div class="schedule-row rounded-lg border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-600 dark:bg-slate-900/30"
                                data-item-type="{{ $r['item_type'] }}">
                                <div class="schedule-row-header mb-2 flex flex-wrap items-start justify-between gap-2">
                                    <button type="button"
                                         class="drag-handle inline-flex h-7 w-7 items-center justify-center rounded-lg border border-gray-300 text-base leading-none text-gray-600 dark:border-gray-600 dark:text-gray-300"
                                        title="{{ ui_phrase('Drag to reorder') }}" aria-label="{{ ui_phrase('Drag to reorder') }}">::</button>
                                    <div class="grid w-full grid-cols-1 gap-2 sm:w-auto sm:grid-cols-[120px_120px_auto_auto] sm:items-center">
                                        <p class="item-time-text text-xs font-medium text-gray-700 dark:text-gray-200 sm:col-span-2">
                                            Start Time: <span class="item-start-text">{{ !empty($r['start_time']) ? $r['start_time'] : '--:-- --' }}</span>
                                            <span class="mx-1">|</span>
                                            End Time: <span class="item-end-text">{{ !empty($r['end_time']) ? $r['end_time'] : '--:-- --' }}</span>
                                        </p>
                                        <input type="hidden" value="{{ $r['start_time'] ?? '' }}"
                                            class="item-start app-input">
                                        <input type="hidden" value="{{ $r['end_time'] ?? '' }}"
                                            class="item-end app-input">
                                        <label
                                            class="item-highlight-wrap inline-flex items-center gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                            <input type="checkbox"
                                                class="item-main-experience rounded border-amber-400 text-amber-600 focus:ring-amber-500"
                                                @checked($isRowMainExperience)>
                                            <span>{{ ui_phrase('Highlight') }}</span>
                                        </label>
                                        <span class="item-break-label hidden text-xs font-semibold text-gray-700 dark:text-gray-200">
                                            {{ ui_phrase('Break Time') }}
                                        </span>
                                        <button type="button"
                                             class="remove-row inline-flex h-7 w-7 items-center justify-center rounded-md border border-rose-300 text-sm font-semibold leading-none text-rose-700"
                                            title="{{ ui_phrase('Remove item') }}" aria-label="{{ ui_phrase('Remove item') }}">&times;</button>
                                    </div>
                                </div>
                                <div class="schedule-row-body grid grid-cols-1 gap-2 lg:grid-cols-12 lg:items-end">
                                    <div class="lg:col-span-1">
                                        <span
                                            class="item-seq-badge inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">-</span>
                                    </div>
                                    <div class="item-type-wrap lg:col-span-2">
                                        <select
                                            class="item-type dark:border-gray-600 app-input">
                                            <option value="attraction" @selected($r['item_type'] === 'attraction')>{{ ui_phrase('Attraction') }}</option>
                                            <option value="activity" @selected($r['item_type'] === 'activity')>{{ ui_phrase('Activity') }}</option>
                                            <option value="transfer" @selected($r['item_type'] === 'transfer')>{{ ui_phrase('Inter Island Transfer') }}</option>
                                            <option value="fnb" @selected($r['item_type'] === 'fnb')>{{ ui_phrase('F&B') }}</option>
                                        </select>
                                    </div>
                                    <div class="item-region-wrap lg:col-span-3">
                                        <select class="item-region dark:border-gray-600 app-input">
                                            <option value="">{{ ui_phrase('All Regions') }}</option>
                                            @foreach ($itemRegions as $regionOption)
                                                <option value="{{ $regionOption['region'] }}"
                                                    data-destination="{{ $regionOption['destination'] }}"
                                                    data-city="{{ $regionOption['city'] }}"
                                                    data-province="{{ $regionOption['province'] }}"
                                                    data-location="{{ $regionOption['location'] }}">{{ $regionOption['region'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="min-w-0 lg:col-span-6">
                                        <div class="item-attraction-wrap relative {{ $r['item_type'] !== 'attraction' ? 'hidden' : '' }}">
                                            <p class="item-attraction-notice mb-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ ui_phrase('Example: Attraction Name, Region, Destination') }}
                                            </p>
                                            <input type="text"
                                                class="item-attraction-search dark:border-gray-600 app-input"
                                                placeholder="{{ ui_phrase('Type: Attraction, Region, Destination') }}"
                                                autocomplete="off">
                                            <div
                                                class="item-attraction-dropdown absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"></div>
                                            <select
                                                class="item-attraction hidden dark:border-gray-600 app-input">
                                                <option value="">{{ ui_phrase('Select attraction') }}</option>
                                                @foreach ($touristAttractionsSorted as $a)
                                                    @php
                                                        $attractionDestination = trim((string) ($a->destination?->name ?? ($destinationNameById[$a->destination_id] ?? '')));
                                                    @endphp
                                                    <option value="{{ $a->id }}"
                                                        data-duration="{{ $a->ideal_visit_minutes ?? 120 }}"
                                                        data-destination="{{ $attractionDestination }}"
                                                        data-location="{{ $a->location ?? '' }}"
                                                        data-city="{{ $a->city ?? '' }}"
                                                        data-province="{{ $a->province ?? '' }}"
                                                        data-latitude="{{ $a->latitude }}"
                                                        data-longitude="{{ $a->longitude }}" @selected((string) ($r['tourist_attraction_id'] ?? '') === (string) $a->id)>
                                                        {{ $a->name }}, {{ !empty($a->city) ? $a->city : (!empty($a->province) ? $a->province : '-') }}, {{ $attractionDestination !== '' ? $attractionDestination : '-' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="item-activity-wrap relative {{ $r['item_type'] !== 'activity' ? 'hidden' : '' }}">
                                            <p class="item-activity-notice mb-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ ui_phrase('Example: Activity Name, Region, Vendor') }}
                                            </p>
                                            <input type="text"
                                                class="item-activity-search dark:border-gray-600 app-input"
                                                placeholder="{{ ui_phrase('Type: Activity, Region, Vendor') }}"
                                                autocomplete="off">
                                            <div
                                                class="item-activity-dropdown absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"></div>
                                            <select
                                                class="item-activity hidden dark:border-gray-600 app-input">
                                                <option value="">{{ ui_phrase('Select activity') }}</option>
                                                @foreach ($activitiesSorted as $a)
                                                    <option value="{{ $a->id }}"
                                                        data-duration="{{ $a->duration_minutes ?? 60 }}"
                                                        data-destination="{{ $a->vendor?->destination?->name ?? '' }}"
                                                        data-location="{{ $a->vendor?->location ?? '' }}"
                                                        data-city="{{ $a->vendor?->city ?? '' }}"
                                                        data-province="{{ $a->vendor?->province ?? '' }}"
                                                        data-latitude="{{ $a->vendor?->latitude ?? '' }}"
                                                        data-longitude="{{ $a->vendor?->longitude ?? '' }}"
                                                        @selected((string) ($r['activity_id'] ?? '') === (string) $a->id)>{{ $a->name }}, {{ !empty($a->vendor?->city) ? $a->vendor->city : (!empty($a->vendor?->province) ? $a->vendor->province : '-') }}, {{ !empty($a->vendor?->name) ? $a->vendor->name : '-' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <select
                                            class="item-transfer {{ $r['item_type'] !== 'transfer' ? 'hidden' : '' }} dark:border-gray-600 app-input">
                                            <option value="">{{ ui_phrase('Select inter island transfer') }}</option>
                                            @foreach ($islandTransfersSorted as $t)
                                                <option value="{{ $t->id }}"
                                                    data-duration="{{ $t->duration_minutes ?? 60 }}"
                                                    data-destination="{{ $t->vendor?->destination?->name ?? '' }}"
                                                    data-city="{{ $t->vendor?->city ?? '' }}"
                                                    data-province="{{ $t->vendor?->province ?? '' }}"
                                                    data-location="{{ $t->vendor?->location ?? '' }}"
                                                    data-latitude="{{ $t->arrival_latitude ?? '' }}"
                                                    data-longitude="{{ $t->arrival_longitude ?? '' }}"
                                                    data-departure-latitude="{{ $t->departure_latitude ?? '' }}"
                                                    data-departure-longitude="{{ $t->departure_longitude ?? '' }}"
                                                    data-arrival-latitude="{{ $t->arrival_latitude ?? '' }}"
                                                    data-arrival-longitude="{{ $t->arrival_longitude ?? '' }}"
                                                    data-route-geojson='@json($t->route_geojson ?? null, JSON_UNESCAPED_SLASHES)'
                                                    @selected((string) ($r['island_transfer_id'] ?? '') === (string) $t->id)>{{ $t->name }} - {{ !empty($t->vendor?->name) ? $t->vendor->name : '-' }}</option>
                                            @endforeach
                                        </select>
                                        <div class="item-fnb-wrap relative {{ $r['item_type'] !== 'fnb' ? 'hidden' : '' }}">
                                            <p class="item-fnb-notice mb-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ ui_phrase('Example: F&B Name, Region, Vendor') }}
                                            </p>
                                            <div class="relative">
                                                <input type="text"
                                                    class="item-fnb-search pr-52 dark:border-gray-600 app-input"
                                                    placeholder="{{ ui_phrase('Type: F&B Name, Region, Vendor') }}"
                                                    autocomplete="off">
                                                <span class="item-fnb-auto-meal-badge pointer-events-none absolute right-2 top-1/2 hidden -translate-y-1/2 items-center gap-1"></span>
                                            </div>
                                            <div
                                                class="item-fnb-dropdown absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"></div>
                                            <select
                                                class="item-fnb hidden dark:border-gray-600 app-input">
                                                <option value="">{{ ui_phrase('Select F&B') }}</option>
                                                @foreach ($foodBeveragesSorted as $f)
                                                    <option value="{{ $f->id }}"
                                                        data-duration="{{ $f->duration_minutes ?? 60 }}"
                                                        data-destination="{{ $f->vendor?->destination?->name ?? '' }}"
                                                        data-city="{{ $f->vendor?->city ?? '' }}"
                                                        data-location="{{ $f->vendor?->location ?? '' }}"
                                                        data-province="{{ $f->vendor?->province ?? '' }}"
                                                        data-latitude="{{ $f->vendor?->latitude ?? '' }}"
                                                        data-longitude="{{ $f->vendor?->longitude ?? '' }}"
                                                        data-meal-period="{{ implode(',', $normalizeMealPeriodTokens($f->meal_period ?? null)) }}"
                                                        @selected((string) ($r['food_beverage_id'] ?? '') === (string) $f->id)>{{ $f->name }}, {{ !empty($f->vendor?->city) ? $f->vendor->city : (!empty($f->vendor?->province) ? $f->vendor->province : '-') }}, {{ !empty($f->vendor?->name) ? $f->vendor->name : '-' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="item-break-wrap hidden w-full">
                                            <div class="flex items-center gap-2 whitespace-nowrap">
                                                <select class="item-break-duration dark:border-gray-600 app-input w-36 shrink-0">
                                                    <option value="30" data-duration="30">{{ ui_phrase('30 Minutes') }}</option>
                                                    <option value="60" data-duration="60">{{ ui_phrase('1 Hour') }}</option>
                                                    <option value="120" data-duration="120">{{ ui_phrase('2 Hours') }}</option>
                                                </select>
                                                <p class="item-break-time-text min-w-0 truncate text-xs font-medium text-gray-700 dark:text-gray-200">
                                                    {{ ui_phrase('Start Time') }}: <span class="item-break-start-text">--:-- --</span>
                                                    <span class="mx-1">|</span>
                                                    {{ ui_phrase('End Time') }}: <span class="item-break-end-text">--:-- --</span>
                                                </p>
                                            </div>
                                        </div>
                                        <input type="hidden" value="{{ $r['pax'] ?? 1 }}" class="item-pax app-input">
                                        <input type="hidden" value="{{ $r['pax_adult'] ?? ($r['pax'] ?? 1) }}" class="item-pax-adult app-input">
                                        <input type="hidden" value="{{ $r['pax_child'] ?? 0 }}" class="item-pax-child app-input">
                                    </div>
                                </div>

                                <input type="hidden" class="item-travel app-input"
                                    value="{{ $r['travel_minutes_to_next'] }}">
                                <input type="hidden" class="item-day app-input" value="{{ $day }}">
                                <input type="hidden" class="item-order app-input" value="{{ $r['visit_order'] ?? '' }}">
                            </div>
                        @empty
                            <div class="schedule-row schedule-row-template hidden rounded-lg border border-blue-200 bg-blue-50/60 p-2.5 dark:border-blue-700/60 dark:bg-blue-900/25"
                                data-item-type="attraction" data-row-template="1">
                                <div class="schedule-row-header mb-2 flex flex-wrap items-start justify-between gap-2">
                                    <button type="button"
                                         class="drag-handle inline-flex h-7 w-7 items-center justify-center rounded-lg border border-gray-300 text-base leading-none text-gray-600 dark:border-gray-600 dark:text-gray-300"
                                        title="{{ ui_phrase('Drag to reorder') }}" aria-label="{{ ui_phrase('Drag to reorder') }}">::</button>
                                    <div class="grid w-full grid-cols-1 gap-2 sm:w-auto sm:grid-cols-[120px_120px_auto_auto] sm:items-center">
                                        <p class="item-time-text text-xs font-medium text-gray-700 dark:text-gray-200 sm:col-span-2">
                                            Start Time: <span class="item-start-text">--:-- --</span>
                                            <span class="mx-1">|</span>
                                            End Time: <span class="item-end-text">--:-- --</span>
                                        </p>
                                        <input type="hidden"
                                            class="item-start app-input">
                                        <input type="hidden"
                                            class="item-end app-input">
                                        <label
                                            class="item-highlight-wrap inline-flex items-center gap-1.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                            <input type="checkbox"
                                                class="item-main-experience rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                            <span>{{ ui_phrase('Highlight') }}</span>
                                        </label>
                                        <span class="item-break-label hidden text-xs font-semibold text-gray-700 dark:text-gray-200">
                                            {{ ui_phrase('Break Time') }}
                                        </span>
                                        <button type="button"
                                             class="remove-row inline-flex h-7 w-7 items-center justify-center rounded-md border border-rose-300 text-sm font-semibold leading-none text-rose-700"
                                            title="{{ ui_phrase('Remove item') }}" aria-label="{{ ui_phrase('Remove item') }}">&times;</button>
                                    </div>
                                </div>
                                <div class="schedule-row-body grid grid-cols-1 gap-2 lg:grid-cols-12 lg:items-end">
                                    <div class="lg:col-span-1">
                                        <span
                                            class="item-seq-badge inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">-</span>
                                    </div>
                                    <div class="item-type-wrap lg:col-span-2">
                                        <select
                                            class="item-type dark:border-gray-600 app-input">
                                            <option value="attraction">{{ ui_phrase('Attraction') }}</option>
                                            <option value="activity">{{ ui_phrase('Activity') }}</option>
                                            <option value="transfer">{{ ui_phrase('Inter Island Transfer') }}</option>
                                            <option value="fnb">{{ ui_phrase('F&B') }}</option>
                                        </select>
                                    </div>
                                    <div class="item-region-wrap lg:col-span-3">
                                        <select class="item-region dark:border-gray-600 app-input">
                                            <option value="">{{ ui_phrase('All Regions') }}</option>
                                            @foreach ($itemRegions as $regionOption)
                                                <option value="{{ $regionOption['region'] }}"
                                                    data-destination="{{ $regionOption['destination'] }}"
                                                    data-city="{{ $regionOption['city'] }}"
                                                    data-province="{{ $regionOption['province'] }}"
                                                    data-location="{{ $regionOption['location'] }}">{{ $regionOption['region'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="min-w-0 lg:col-span-6">
                                        <div class="item-attraction-wrap relative">
                                            <p class="item-attraction-notice mb-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ ui_phrase('Example: Attraction Name, Region, Destination') }}
                                            </p>
                                            <input type="text"
                                                class="item-attraction-search dark:border-gray-600 app-input"
                                                placeholder="{{ ui_phrase('Type: Attraction, Region, Destination') }}"
                                                autocomplete="off">
                                            <div
                                                class="item-attraction-dropdown absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"></div>
                                            <select
                                                class="item-attraction hidden dark:border-gray-600 app-input">
                                                <option value="">{{ ui_phrase('Select attraction') }}</option>
                                                @foreach ($touristAttractionsSorted as $a)
                                                    @php
                                                        $attractionDestination = trim((string) ($a->destination?->name ?? ($destinationNameById[$a->destination_id] ?? '')));
                                                    @endphp
                                                    <option value="{{ $a->id }}"
                                                        data-duration="{{ $a->ideal_visit_minutes ?? 120 }}"
                                                        data-destination="{{ $attractionDestination }}"
                                                        data-location="{{ $a->location ?? '' }}"
                                                        data-city="{{ $a->city ?? '' }}"
                                                        data-province="{{ $a->province ?? '' }}"
                                                        data-latitude="{{ $a->latitude }}"
                                                        data-longitude="{{ $a->longitude }}">{{ $a->name }}, {{ !empty($a->city) ? $a->city : (!empty($a->province) ? $a->province : '-') }}, {{ $attractionDestination !== '' ? $attractionDestination : '-' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="item-activity-wrap relative hidden">
                                            <p class="item-activity-notice mb-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ ui_phrase('Example: Activity Name, Region, Vendor') }}
                                            </p>
                                            <input type="text"
                                                class="item-activity-search dark:border-gray-600 app-input"
                                                placeholder="{{ ui_phrase('Type: Activity, Region, Vendor') }}"
                                                autocomplete="off">
                                            <div
                                                class="item-activity-dropdown absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"></div>
                                            <select
                                                class="item-activity hidden dark:border-gray-600 app-input">
                                                <option value="">{{ ui_phrase('Select activity') }}</option>
                                                @foreach ($activitiesSorted as $a)
                                                    <option value="{{ $a->id }}"
                                                        data-duration="{{ $a->duration_minutes ?? 60 }}"
                                                        data-destination="{{ $a->vendor?->destination?->name ?? '' }}"
                                                        data-location="{{ $a->vendor?->location ?? '' }}"
                                                        data-city="{{ $a->vendor?->city ?? '' }}"
                                                        data-province="{{ $a->vendor?->province ?? '' }}"
                                                        data-latitude="{{ $a->vendor?->latitude ?? '' }}"
                                                        data-longitude="{{ $a->vendor?->longitude ?? '' }}">
                                                        {{ $a->name }}, {{ !empty($a->vendor?->city) ? $a->vendor->city : (!empty($a->vendor?->province) ? $a->vendor->province : '-') }}, {{ !empty($a->vendor?->name) ? $a->vendor->name : '-' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <select
                                            class="item-transfer hidden dark:border-gray-600 app-input">
                                            <option value="">{{ ui_phrase('Select inter island transfer') }}</option>
                                            @foreach ($islandTransfersSorted as $t)
                                                <option value="{{ $t->id }}"
                                                    data-duration="{{ $t->duration_minutes ?? 60 }}"
                                                    data-destination="{{ $t->vendor?->destination?->name ?? '' }}"
                                                    data-city="{{ $t->vendor?->city ?? '' }}"
                                                    data-province="{{ $t->vendor?->province ?? '' }}"
                                                    data-location="{{ $t->vendor?->location ?? '' }}"
                                                    data-latitude="{{ $t->arrival_latitude ?? '' }}"
                                                    data-longitude="{{ $t->arrival_longitude ?? '' }}"
                                                    data-departure-latitude="{{ $t->departure_latitude ?? '' }}"
                                                    data-departure-longitude="{{ $t->departure_longitude ?? '' }}"
                                                    data-arrival-latitude="{{ $t->arrival_latitude ?? '' }}"
                                                    data-arrival-longitude="{{ $t->arrival_longitude ?? '' }}"
                                                    data-route-geojson='@json($t->route_geojson ?? null, JSON_UNESCAPED_SLASHES)'>
                                                    {{ $t->name }} - {{ !empty($t->vendor?->name) ? $t->vendor->name : '-' }}</option>
                                            @endforeach
                                        </select>
                                        <div class="item-fnb-wrap relative hidden">
                                            <p class="item-fnb-notice mb-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ ui_phrase('Example: F&B Name, Region, Vendor') }}
                                            </p>
                                            <div class="relative">
                                                <input type="text"
                                                    class="item-fnb-search pr-52 dark:border-gray-600 app-input"
                                                    placeholder="{{ ui_phrase('Type: F&B Name, Region, Vendor') }}"
                                                    autocomplete="off">
                                                <span class="item-fnb-auto-meal-badge pointer-events-none absolute right-2 top-1/2 hidden -translate-y-1/2 items-center gap-1"></span>
                                            </div>
                                            <div
                                                class="item-fnb-dropdown absolute z-30 mt-1 hidden max-h-56 w-full overflow-auto rounded-lg border border-gray-300 bg-white p-1 shadow-lg dark:border-gray-700 dark:bg-gray-900"></div>
                                            <select
                                                class="item-fnb hidden dark:border-gray-600 app-input">
                                                <option value="">{{ ui_phrase('Select F&B') }}</option>
                                                @foreach ($foodBeveragesSorted as $f)
                                                    <option value="{{ $f->id }}"
                                                        data-duration="{{ $f->duration_minutes ?? 60 }}"
                                                        data-destination="{{ $f->vendor?->destination?->name ?? '' }}"
                                                        data-city="{{ $f->vendor?->city ?? '' }}"
                                                        data-province="{{ $f->vendor?->province ?? '' }}"
                                                        data-location="{{ $f->vendor?->location ?? '' }}"
                                                        data-latitude="{{ $f->vendor?->latitude ?? '' }}"
                                                        data-longitude="{{ $f->vendor?->longitude ?? '' }}"
                                                        data-meal-period="{{ implode(',', $normalizeMealPeriodTokens($f->meal_period ?? null)) }}">
                                                        {{ $f->name }}, {{ !empty($f->vendor?->city) ? $f->vendor->city : (!empty($f->vendor?->province) ? $f->vendor->province : '-') }}, {{ !empty($f->vendor?->name) ? $f->vendor->name : '-' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="item-break-wrap hidden w-full">
                                            <div class="flex items-center gap-2 whitespace-nowrap">
                                                <select class="item-break-duration dark:border-gray-600 app-input w-36 shrink-0">
                                                    <option value="30" data-duration="30">{{ ui_phrase('30 Minutes') }}</option>
                                                    <option value="60" data-duration="60">{{ ui_phrase('1 Hour') }}</option>
                                                    <option value="120" data-duration="120">{{ ui_phrase('2 Hours') }}</option>
                                                </select>
                                                <p class="item-break-time-text min-w-0 truncate text-xs font-medium text-gray-700 dark:text-gray-200">
                                                    {{ ui_phrase('Start Time') }}: <span class="item-break-start-text">--:-- --</span>
                                                    <span class="mx-1">|</span>
                                                    {{ ui_phrase('End Time') }}: <span class="item-break-end-text">--:-- --</span>
                                                </p>
                                            </div>
                                        </div>
                                        <input type="hidden" value="1" class="item-pax app-input">
                                        <input type="hidden" value="1" class="item-pax-adult app-input">
                                        <input type="hidden" value="0" class="item-pax-child app-input">
                                    </div>
                                </div>

                                <input type="hidden" class="item-travel app-input" value="">
                                <input type="hidden" class="item-day app-input" value="{{ $day }}"><input
                                    type="hidden" class="item-order app-input" value="">
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="rounded-md border border-sky-200 bg-sky-50 px-3 py-2 text-xs text-sky-800 dark:border-sky-800 dark:bg-sky-900/20 dark:text-sky-200">
                            {{ ui_phrase('You can add new items (Attraction, Activity, Inter Island Transfer, or F&B) to this itinerary.') }}
                        </div>
                        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                            <button
                                type="button"
                                class="add-break-item btn-secondary-sm min-h-[42px] h-[42px] w-full md:w-auto"
                            >
                                + {{ ui_phrase('Add Break Time') }}
                            </button>
                            <button
                                type="button"
                                class="add-item btn-outline-sm min-h-[42px] h-[42px] w-full md:w-auto"
                            >
                                + {{ ui_phrase('Add Item') }}
                            </button>
                        </div>
                    </div>
                    <div
                        class="mt-3 mb-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 day-end-point-card dark:border-slate-600 dark:bg-slate-900/25">
                        <div class="space-y-2">
                            <div class="mb-1 flex items-start justify-between gap-3">
                                <label
                                    class="day-end-point-label flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                    <span class="mr-2 day-end-point-seq inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">-</span>
                                    <span>{{ ui_phrase('Day :day End Point', ['day' => $day]) }}</span>
                                </label>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                    End Time: <span class="day-end-time-endpoint-text text-gray-800 dark:text-gray-100">-</span>
                                </p>
                            </div>
                            <div class="flex flex-col gap-2 md:flex-row">
                                <div class="md:w-1/4">
                                    <select name="daily_end_point_types[{{ $day }}]"
                                        class="day-end-point-type dark:border-gray-600 app-input">
                                        <option value="" @selected($endType === '')>{{ ui_phrase('Not set') }}</option>
                                        <option value="hotel" @selected($endType === 'hotel')>{{ ui_phrase('Hotel') }}</option>
                                        @if ($day === $durationDays)
                                            <option value="airport" @selected($endType === 'airport')>{{ ui_phrase('Airport') }}</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="day-end-item-wrap {{ $endType === 'hotel' && $endHotelBookingMode === 'self' ? 'hidden' : '' }} md:w-1/4">
                                    <select name="daily_end_point_items[{{ $day }}]"
                                        class="day-end-point-item day-end-point-select dark:border-gray-600 app-input">
                                        <option value="">{{ ui_phrase('Select end point item') }}</option>
                                        @foreach ($hotelsSorted as $hotel)
                                            <option value="{{ $hotel->id }}" data-point-type="hotel"
                                                data-location="{{ $hotel->address ?? '' }}"
                                                data-city="{{ $hotel->city ?? '' }}"
                                                data-province="{{ $hotel->province ?? '' }}"
                                                data-destination="{{ $destinationNameById[$hotel->destination_id] ?? '' }}"
                                                data-latitude="{{ $hotel->latitude ?? '' }}"
                                                data-longitude="{{ $hotel->longitude ?? '' }}"
                                                @selected($endType === 'hotel' && $endItem === (string) $hotel->id)>
                                                {{ $hotel->name }}
                                            </option>
                                        @endforeach
                                        @foreach ($airports ?? collect() as $airport)
                                            <option value="{{ $airport->id }}" data-point-type="airport"
                                                data-location="{{ $airport->location ?? '' }}"
                                                data-city="{{ $airport->city ?? '' }}"
                                                data-province="{{ $airport->province ?? '' }}"
                                                data-destination="{{ $destinationNameById[$airport->destination_id] ?? '' }}"
                                                data-latitude="{{ $airport->latitude ?? '' }}"
                                                data-longitude="{{ $airport->longitude ?? '' }}"
                                                @selected($endType === 'airport' && $endItem === (string) $airport->id)>
                                                {{ $airport->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="day-end-room-wrap {{ $endType === 'hotel' && $endHotelBookingMode !== 'self' ? '' : 'hidden' }} md:w-1/4">
                                    <select name="daily_end_point_room_ids[{{ $day }}]"
                                        class="day-end-room-select dark:border-gray-600 app-input"
                                        {{ $endType === 'hotel' && $endHotelBookingMode !== 'self' ? '' : 'disabled' }}>
                                        <option value="">{{ ui_phrase('Select room') }}</option>
                                        @foreach ($hotels as $hotel)
                                            @foreach ($hotel->rooms ?? collect() as $room)
                                                <option value="{{ $room->id }}"
                                                    data-hotel-id="{{ $hotel->id }}"
                                                    @selected($endType === 'hotel' && $endRoomId === (string) $room->id)>
                                                    {{ $room->rooms }}
                                                </option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                </div>
                                <div class="day-end-booking-wrap {{ $endType === 'hotel' ? '' : 'hidden' }} md:w-1/4">
                                    <select name="daily_end_hotel_booking_modes[{{ $day }}]"
                                        class="day-end-booking-mode dark:border-gray-600 app-input"
                                        {{ $endType === 'hotel' ? '' : 'disabled' }}>
                                        <option value="arranged" @selected($endHotelBookingMode === 'arranged')>{{ ui_phrase('Hotel arranged by us') }}</option>
                                        <option value="self" @selected($endHotelBookingMode === 'self')>{{ ui_phrase('Self-booked hotel') }}</option>
                                    </select>
                                </div>
                                <div class="day-end-area-wrap {{ $endType === 'hotel' && $endHotelBookingMode === 'self' ? '' : 'hidden' }} md:w-1/4">
                                    <select name="daily_end_point_areas[{{ $day }}]"
                                        class="day-end-point-area dark:border-gray-600 app-input"
                                        {{ $endType === 'hotel' && $endHotelBookingMode === 'self' ? '' : 'disabled' }}>
                                        <option value="">{{ ui_phrase('Select hotel area (region)') }}</option>
                                        @foreach ($hotelAreaOptions as $areaOption)
                                            <option value="{{ $areaOption['region'] }}"
                                                data-city="{{ $areaOption['city'] }}"
                                                data-province="{{ $areaOption['province'] }}"
                                                data-location="{{ $areaOption['location'] }}"
                                                data-destination="{{ $areaOption['destination'] }}"
                                                data-latitude="{{ $areaOption['latitude'] ?? '' }}"
                                                data-longitude="{{ $areaOption['longitude'] ?? '' }}"
                                                @selected($endArea === (string) ($areaOption['region'] ?? ''))>{{ $areaOption['region'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <input type="hidden" name="daily_main_experience_types[{{ $day }}]"
                                class="day-main-experience-type app-input" value="{{ $mainExperienceType }}">
                            <input type="hidden" name="daily_main_experience_items[{{ $day }}]"
                                class="day-main-experience-item app-input" value="{{ $mainExperienceItem }}">
                        </div>
                    </div>
                </div>
            @endfor
        </div>
        @error('itinerary_items')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('itinerary_activity_items')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('itinerary_island_transfer_items')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('itinerary_food_beverage_items')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('daily_main_experience_items.*')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('daily_start_hotel_booking_modes.*')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('daily_end_hotel_booking_modes.*')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        <input type="hidden" name="day_points_payload" id="day-points-payload" value="">
    </section>

    <section data-wizard-step="3" class="space-y-3 hidden">
        <div data-wizard-review-card="basic-info" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.wizard.include_exclude_title') }}</h3>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                <div>
                    <label
                        class="mb-1 block text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                        Inclutions
                    </label>
                    <textarea name="itinerary_include"
                        class="w-full rounded-lg border border-gray-300 px-2 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                        rows="6" placeholder="{{ __('itinerary_form.wizard.include_placeholder') }}">{{ $itineraryInclude }}</textarea>
                </div>
                <div>
                    <label
                        class="mb-1 block text-xs font-semibold uppercase tracking-wide text-rose-700 dark:text-rose-300">
                        Exclutions
                    </label>
                    <textarea name="itinerary_exclude"
                        class="w-full rounded-lg border border-gray-300 px-2 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                        rows="6" placeholder="{{ __('itinerary_form.wizard.exclude_placeholder') }}">{{ $itineraryExclude }}</textarea>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-1 gap-3">
                <div>
                    <label
                        class="mb-1 block text-xs font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">
                        Tour Highlights
                    </label>
                    <textarea name="tour_highlights"
                        class="w-full rounded-lg border border-gray-300 px-2 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                        rows="6" placeholder="Enter tour highlights">{{ $tourHighlights }}</textarea>
                </div>
            </div>
            <div class="mt-3">
                <label
                    class="mb-1 block text-xs font-semibold uppercase tracking-wide text-indigo-700 dark:text-indigo-300">
                    {{ ui_phrase('Term & Conditions') }}
                </label>
                <textarea name="term_conditions"
                    class="w-full rounded-lg border border-gray-300 px-2 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                    rows="5" placeholder="{{ ui_phrase('Write itinerary terms and conditions') }}">{{ $termConditions }}</textarea>
            </div>
        </div>
        @error('itinerary_include')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('itinerary_exclude')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
        @error('term_conditions')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </section>

    <section data-wizard-step="4" class="space-y-3 hidden">
        <div data-wizard-review-card="day-planner" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.review.title') }}</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('itinerary_form.review.subtitle') }}</p>
        </div>

        <div data-wizard-review-card="include-exclude" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.review.basic_info') }}</h4>
            <dl class="mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                    <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Title') }}</dt>
                    <dd class="font-semibold text-gray-800 dark:text-gray-100" data-wizard-review-title>-</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                    <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Inquiry') }}</dt>
                    <dd class="font-semibold text-gray-800 dark:text-gray-100" data-wizard-review-inquiry>-</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                    <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Destination') }}</dt>
                    <dd class="font-semibold text-gray-800 dark:text-gray-100" data-wizard-review-destination>-</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                    <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Duration') }}</dt>
                    <dd class="font-semibold text-gray-800 dark:text-gray-100" data-wizard-review-duration>-</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                    <dt class="text-gray-500 dark:text-gray-400">{{ __('itinerary_form.review.selected_schedule_items') }}</dt>
                    <dd class="font-semibold text-gray-800 dark:text-gray-100" data-wizard-review-items>-</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/50 sm:col-span-2">
                    <dt class="text-gray-500 dark:text-gray-400">{{ ui_phrase('Description') }}</dt>
                    <dd class="whitespace-pre-line font-semibold text-gray-800 dark:text-gray-100" data-wizard-review-description>-</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.review.day_planner') }}</h4>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('itinerary_form.review.day_planner_hint') }}</p>
            <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-2" data-wizard-review-days></div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Inclusions & Exclusions') }}</h4>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 dark:border-emerald-700/60 dark:bg-emerald-900/20">
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">{{ ui_phrase('Inclusions') }}</p>
                    <div class="prose prose-sm mt-1 max-w-none text-sm text-gray-800 dark:prose-invert dark:text-gray-100" data-wizard-review-include>-</div>
                </div>
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 dark:border-rose-700/60 dark:bg-rose-900/20">
                    <p class="text-xs font-semibold uppercase tracking-wide text-rose-700 dark:text-rose-300">{{ ui_phrase('Exclusions') }}</p>
                    <div class="prose prose-sm mt-1 max-w-none text-sm text-gray-800 dark:prose-invert dark:text-gray-100" data-wizard-review-exclude>-</div>
                </div>
            </div>
            <div class="mt-3 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 dark:border-sky-700/60 dark:bg-sky-900/20">
                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-300">Tour Highlights</p>
                <div class="prose prose-sm mt-1 max-w-none text-sm text-gray-800 dark:prose-invert dark:text-gray-100" data-wizard-review-tour-highlights>-</div>
            </div>
            <div class="mt-3 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 dark:border-indigo-700/60 dark:bg-indigo-900/20">
                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700 dark:text-indigo-300">{{ ui_phrase('Term & Conditions') }}</p>
                <div class="prose prose-sm mt-1 max-w-none text-sm text-gray-800 dark:prose-invert dark:text-gray-100" data-wizard-review-term-conditions>-</div>
            </div>
        </div>
    </section>

    <div class="itinerary-day-wizard hidden rounded-lg border border-gray-200 bg-gray-50 p-2 dark:border-gray-700 dark:bg-gray-900/40" data-day-wizard-bottom>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" class="btn-secondary-sm" data-day-wizard-prev>{{ __('itinerary_form.wizard.previous_day') }}</button>
            <div class="itinerary-day-wizard-tabs flex flex-wrap items-center justify-center gap-2" data-day-wizard-tabs></div>
            <button type="button" class="btn-secondary-sm" data-day-wizard-next>{{ __('itinerary_form.wizard.next_day') }}</button>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <button type="button" class="btn-secondary hidden" data-wizard-prev>{{ __('itinerary_form.buttons.back') }}</button>
        <button type="button" class="btn-primary" data-wizard-next>{{ __('itinerary_form.buttons.next') }}</button>
        <button type="submit" class="btn-primary hidden" data-wizard-submit>{{ $buttonLabel }}</button>
        <a href="{{ route('itineraries.index') }}"
             class="btn-secondary">{{ __('itinerary_form.buttons.cancel') }}</a>
    </div>
        </div>

        <aside class="space-y-4 xl:col-span-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                data-wizard-sidebar-persistent
                id="inquiry-detail-card">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.sidebar.inquiry_detail.title') }}</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('itinerary_form.sidebar.inquiry_detail.subtitle') }}</p>
                <div id="inquiry-detail-empty" class="mt-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-500 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-300">
                    {{ __('itinerary_form.sidebar.inquiry_detail.empty') }}
                </div>
                <div id="inquiry-detail-content" class="mt-3 hidden space-y-2 text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('Inquiry') }}</p>
                            <p id="inq-detail-number" class="font-semibold text-gray-800 dark:text-gray-100">-</p>
                        </div>
                        <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('Customer:') }}</p>
                            <p id="inq-detail-customer" class="font-semibold text-gray-800 dark:text-gray-100">-</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('Status') }}</p>
                            <p id="inq-detail-status" class="font-semibold text-gray-800 dark:text-gray-100">-</p>
                        </div>
                        <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('Priority') }}</p>
                            <p id="inq-detail-priority" class="font-semibold text-gray-800 dark:text-gray-100">-</p>
                        </div>
                    </div>
                    <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ __('itinerary_form.sidebar.inquiry_detail.source_assigned_deadline') }}</p>
                        <p class="font-semibold text-gray-800 dark:text-gray-100">
                            <span id="inq-detail-source">-</span> &bull;
                            <span id="inq-detail-assigned">-</span> &bull;
                            <span id="inq-detail-deadline">-</span>
                        </p>
                    </div>
                    <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('Created') }}</p>
                        <p id="inq-detail-created" class="font-semibold text-gray-800 dark:text-gray-100">-</p>
                    </div>
                    <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ ui_phrase('Notes') }}</p>
                        <div id="inq-detail-notes" class="text-gray-700 dark:text-gray-200">-</div>
                    </div>
                    <div class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-900/50">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ __('itinerary_form.sidebar.inquiry_detail.reminder') }}</p>
                        <div id="inq-detail-reminder-note" class="text-gray-700 dark:text-gray-200">-</div>
                        <div id="inq-detail-reminder-reason" class="mt-1 text-gray-600 dark:text-gray-300">-</div>
                    </div>
                </div>
            </div>

            <div class="day-planner-map-sticky rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                data-wizard-sidebar-panel="2">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.sidebar.map_card.title') }}</h3>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ __('itinerary_form.sidebar.map_card.step') }}</span>
                </div>
                <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">{{ __('itinerary_form.sidebar.map_card.subtitle') }}</p>
                <div id="itinerary-map" class="h-80 w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-900/40"></div>
                <div id="itinerary-map-legend" class="mt-2 space-y-1 text-xs text-gray-600 dark:text-gray-300"></div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                data-wizard-sidebar-panel="3">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.sidebar.include_exclude_tips.title') }}</h3>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-gray-600 dark:text-gray-300">
                    <li>{{ __('itinerary_form.sidebar.include_exclude_tips.item_1') }}</li>
                    <li>{{ __('itinerary_form.sidebar.include_exclude_tips.item_2') }}</li>
                    <li>{{ __('itinerary_form.sidebar.include_exclude_tips.item_3') }}</li>
                </ul>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                data-wizard-sidebar-panel="4">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ __('itinerary_form.sidebar.final_check.title') }}</h3>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-gray-600 dark:text-gray-300">
                    <li>{{ __('itinerary_form.sidebar.final_check.item_1') }}</li>
                    <li>{{ __('itinerary_form.sidebar.final_check.item_2') }}</li>
                    <li>{{ __('itinerary_form.sidebar.final_check.item_3') }}</li>
                    <li>{{ __('itinerary_form.sidebar.final_check.item_4') }}</li>
                </ul>
            </div>
        </aside>
    </div>
</div>

@once
    @push('styles')
        <style>
            .itinerary-wizard-steps {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 0.5rem;
            }
            .itinerary-wizard-step {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.4rem;
                border: 1px solid #d1d5db;
                border-radius: 9999px;
                background: #f8fafc;
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                padding: 0.3rem 0.65rem;
                transition: all 120ms ease;
            }
            .itinerary-wizard-step.is-active {
                border-color: #2563eb;
                background: #eff6ff;
                color: #1d4ed8;
            }
            .itinerary-wizard-step__index {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 1.1rem;
                height: 1.1rem;
                border-radius: 9999px;
                border: 1px solid currentColor;
                font-size: 0.65rem;
                font-weight: 700;
            }
            .itinerary-wizard-step__label {
                line-height: 1.15;
                text-align: center;
            }
            @media (max-width: 639px) {
                .itinerary-wizard-step {
                    flex-direction: column;
                    gap: 0.2rem;
                    border-radius: 0.75rem;
                    padding: 0.42rem 0.3rem;
                    min-height: 3.15rem;
                }
                .itinerary-wizard-step__index {
                    width: 1.2rem;
                    height: 1.2rem;
                }
                .itinerary-wizard-step__label {
                    font-size: 0.66rem;
                    letter-spacing: 0.01em;
                }
            }
            .itinerary-wizard-progress-track {
                height: 0.35rem;
                border-radius: 9999px;
                background: #e2e8f0;
                overflow: hidden;
            }
            .itinerary-wizard-progress-fill {
                height: 100%;
                border-radius: inherit;
                background: linear-gradient(90deg, #2563eb 0%, #0ea5e9 100%);
                transition: width 180ms ease;
            }
            .itinerary-day-wizard-tabs .itinerary-day-wizard-tab {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                border: 1px solid #cbd5e1;
                border-radius: 9999px;
                background: #fff;
                color: #475569;
                font-size: 0.72rem;
                font-weight: 600;
                padding: 0.22rem 0.65rem;
                transition: all 120ms ease;
            }
            .itinerary-day-wizard-tabs .itinerary-day-wizard-tab.is-active {
                border-color: #2563eb;
                background: #eff6ff;
                color: #1d4ed8;
            }
            .itinerary-day-wizard-tab__state {
                display: inline-flex;
                align-items: center;
                border-radius: 9999px;
                padding: 0.08rem 0.45rem;
                font-size: 0.63rem;
                font-weight: 700;
                line-height: 1.2;
            }
            .itinerary-day-wizard-tab__state.is-complete {
                background: #dcfce7;
                color: #15803d;
            }
            .itinerary-day-wizard-tab__state.is-incomplete {
                background: #fef3c7;
                color: #b45309;
            }
            .day-title-label {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
            }
            .day-section[data-day-complete="1"] .day-title-label::after {
                content: attr(data-day-status-label);
                display: inline-flex;
                align-items: center;
                border-radius: 9999px;
                background: #dcfce7;
                color: #166534;
                font-size: 0.62rem;
                font-weight: 700;
                padding: 0.08rem 0.45rem;
            }
            .day-section[data-day-complete="0"] .day-title-label::after {
                content: attr(data-day-status-label);
                display: inline-flex;
                align-items: center;
                border-radius: 9999px;
                background: #fef3c7;
                color: #b45309;
                font-size: 0.62rem;
                font-weight: 700;
                padding: 0.08rem 0.45rem;
            }
            .day-section[data-day-hidden="1"] {
                display: none !important;
            }
            @keyframes itineraryValidationBlink {
                0%, 100% { opacity: 1; transform: translateY(0); }
                50% { opacity: 0.35; transform: translateY(-1px); }
            }
            .itinerary-validation-blink-target {
                animation: itineraryValidationBlink 0.34s ease-in-out 4;
                box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.3);
                border-radius: 0.5rem;
            }
            .itinerary-validation-blink-notice {
                animation: itineraryValidationBlink 0.34s ease-in-out 4;
            }
            .dark .itinerary-wizard-step {
                border-color: #475569;
                background: #0f172a;
                color: #cbd5e1;
            }
            .dark .itinerary-wizard-step.is-active {
                border-color: #1d4ed8;
                background: rgba(30, 64, 175, 0.35);
                color: #bfdbfe;
            }
            .dark .itinerary-wizard-progress-track {
                background: #1e293b;
            }
            .dark .itinerary-day-wizard-tabs .itinerary-day-wizard-tab {
                border-color: #475569;
                background: #0f172a;
                color: #cbd5e1;
            }
            .dark .itinerary-day-wizard-tabs .itinerary-day-wizard-tab.is-active {
                border-color: #2563eb;
                background: rgba(30, 64, 175, 0.4);
                color: #bfdbfe;
            }
            .dark .itinerary-day-wizard-tab__state.is-complete {
                background: rgba(22, 163, 74, 0.32);
                color: #86efac;
            }
            .dark .itinerary-day-wizard-tab__state.is-incomplete {
                background: rgba(217, 119, 6, 0.3);
                color: #fcd34d;
            }
            .dark .day-section[data-day-complete="1"] .day-title-label::after {
                background: rgba(22, 163, 74, 0.32);
                color: #86efac;
            }
            .dark .day-section[data-day-complete="0"] .day-title-label::after {
                background: rgba(217, 119, 6, 0.3);
                color: #fcd34d;
            }
            .schedule-row.item-theme-attraction {
                border-color: #bfdbfe !important;
                background-color: rgba(59, 130, 246, 0.12) !important;
            }
            .schedule-row.item-theme-activity {
                border-color: #a7f3d0 !important;
                background-color: rgba(16, 185, 129, 0.12) !important;
            }
            .schedule-row.item-theme-transfer {
                border-color: #c4b5fd !important;
                background-color: rgba(139, 92, 246, 0.12) !important;
            }
            .schedule-row.item-theme-fnb {
                border-color: #fde68a !important;
                background-color: rgba(245, 158, 11, 0.12) !important;
            }
            .schedule-row.schedule-break-row {
                border-color: #d1d5db !important;
                background-color: #e5e7eb !important;
                position: relative !important;
                display: flex !important;
                align-items: center !important;
                gap: 0.5rem !important;
                flex-wrap: nowrap !important;
                padding-right: 3.25rem !important;
            }
            .schedule-row.schedule-break-row .schedule-row-header {
                margin-bottom: 0 !important;
                width: auto !important;
                flex: 0 0 auto !important;
                align-items: center !important;
            }
            .schedule-row.schedule-break-row .schedule-row-header > .grid {
                display: block !important;
                width: 0 !important;
                overflow: visible !important;
                grid-template-columns: none !important;
            }
            .schedule-row.schedule-break-row .schedule-row-body {
                display: flex !important;
                align-items: center !important;
                gap: 0.5rem !important;
                flex: 1 1 auto !important;
                grid-template-columns: none !important;
            }
            .schedule-row.schedule-break-row .schedule-row-body > .min-w-0 {
                flex: 1 1 auto !important;
            }
            .schedule-row.schedule-break-row .drag-handle {
                width: 2.25rem !important;
                height: 2.25rem !important;
                flex: 0 0 auto !important;
            }
            .schedule-row.schedule-break-row .item-break-wrap {
                display: block !important;
            }
            .schedule-row.schedule-break-row .item-break-wrap > div {
                display: flex !important;
                flex-wrap: nowrap !important;
                align-items: center !important;
                gap: 0.5rem !important;
                white-space: nowrap !important;
            }
            .schedule-row.schedule-break-row .item-break-duration {
                width: 9rem !important;
                flex-shrink: 0 !important;
            }
            .schedule-row.schedule-break-row .item-break-time-text {
                margin: 0 !important;
                white-space: nowrap !important;
                color: #1f2937 !important;
            }
            .schedule-row.schedule-break-row .item-break-label {
                display: inline-flex !important;
                align-items: center !important;
                position: absolute !important;
                right: 3rem !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                color: #1f2937 !important;
                white-space: nowrap !important;
            }
            .schedule-row.schedule-break-row .remove-row {
                position: absolute !important;
                right: 0.5rem !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                width: 2.25rem !important;
                height: 2.25rem !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1 !important;
            }
            .schedule-row.schedule-break-row .item-highlight-wrap,
            .schedule-row.schedule-break-row .item-seq-badge,
            .schedule-row.schedule-break-row .item-time-text,
            .schedule-row.schedule-break-row .item-type-wrap,
            .schedule-row.schedule-break-row .item-region-wrap {
                display: none !important;
            }
            .day-items {
                position: relative;
            }
            .schedule-row-ghost {
                opacity: 0.28 !important;
                border-style: dashed !important;
            }
            .schedule-row-chosen {
                cursor: grabbing !important;
            }
            .schedule-row-fallback {
                opacity: 0 !important;
                transform: none !important;
                box-shadow: none !important;
                border-color: transparent !important;
                background: transparent !important;
                pointer-events: none !important;
                z-index: 9999 !important;
            }
            .dark .schedule-row.item-theme-attraction {
                border-color: rgba(59, 130, 246, 0.45) !important;
                background-color: rgba(30, 64, 175, 0.25) !important;
            }
            .dark .schedule-row.item-theme-activity {
                border-color: rgba(16, 185, 129, 0.5) !important;
                background-color: rgba(6, 78, 59, 0.35) !important;
            }
            .dark .schedule-row.item-theme-transfer {
                border-color: rgba(139, 92, 246, 0.55) !important;
                background-color: rgba(76, 29, 149, 0.35) !important;
            }
            .dark .schedule-row.item-theme-fnb {
                border-color: rgba(245, 158, 11, 0.5) !important;
                background-color: rgba(120, 53, 15, 0.35) !important;
            }
            .dark .schedule-row.schedule-break-row {
                border-color: #475569 !important;
                background-color: #374151 !important;
            }
            .dark .schedule-row.schedule-break-row .item-break-time-text,
            .dark .schedule-row.schedule-break-row .item-break-label {
                color: #f3f4f6 !important;
            }
            .day-start-point-card.theme-airport,
            .day-end-point-card.theme-airport {
                border-color: #a5b4fc !important;
                background-color: rgba(129, 140, 248, 0.16) !important;
            }
            .day-start-point-card.theme-hotel,
            .day-end-point-card.theme-hotel {
                border-color: #93c5fd !important;
                background-color: rgba(59, 130, 246, 0.12) !important;
            }
            .dark .day-start-point-card.theme-airport,
            .dark .day-end-point-card.theme-airport {
                border-color: rgba(129, 140, 248, 0.55) !important;
                background-color: rgba(67, 56, 202, 0.3) !important;
            }
            .dark .day-start-point-card.theme-hotel,
            .dark .day-end-point-card.theme-hotel {
                border-color: rgba(59, 130, 246, 0.5) !important;
                background-color: rgba(30, 64, 175, 0.3) !important;
            }
            .itinerary-map-marker {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 30px;
                height: 30px;
                border-radius: 9999px;
                font-size: 13px;
                font-weight: 700;
                color: #fff;
                border: 1px solid rgba(255, 255, 255, 0.95);
                box-shadow: 0 6px 14px rgba(15, 23, 42, 0.28);
                position: relative;
            }
            .itinerary-map-marker--attraction {
                background: #0ea5e9;
            }
            .itinerary-map-marker--activity {
                background: #10b981;
            }
            .itinerary-map-marker--transfer {
                background: #8b5cf6;
            }
            .itinerary-map-marker--fnb {
                background: #f59e0b;
            }
            .itinerary-map-marker--hotel {
                background: #2563eb;
            }
            .itinerary-map-marker--airport {
                background: #6366f1;
            }
            .itinerary-map-marker-number {
                position: absolute;
                top: -6px;
                right: -6px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 16px;
                height: 16px;
                padding: 0 4px;
                border-radius: 9999px;
                font-size: 9px;
                font-weight: 700;
                color: #fff;
                background: #0f172a;
                border: 1px solid rgba(255, 255, 255, 0.95);
            }
            .itinerary-map-travel-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 20px;
                padding: 0 8px;
                border-radius: 9999px;
                font-size: 10px;
                font-weight: 700;
                color: #fff;
                background: rgba(15, 23, 42, 0.86);
                border: 1px solid rgba(255, 255, 255, 0.8);
            }
            .required-asterisk {
                color: #dc2626;
                margin-left: 2px;
                font-weight: 700;
            }
            .input-with-left-affix {
                position: relative;
            }
            .input-with-left-affix .app-input {
                padding-left: 2.4rem !important;
            }
            .input-left-affix {
                pointer-events: none;
                position: absolute;
                left: 0.75rem;
                top: 50%;
                transform: translateY(-50%);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #64748b;
            }
            .dark .input-left-affix {
                color: #cbd5e1;
            }
            @media (min-width: 1280px) {
                .day-planner-map-sticky {
                    position: sticky;
                    top: 18px;
                    align-self: flex-start;
                }
            }
            [data-wizard-step="4"] [data-wizard-review-description] ul,
            [data-wizard-step="4"] [data-wizard-review-description] ol,
            [data-wizard-step="4"] [data-wizard-review-include] ul,
            [data-wizard-step="4"] [data-wizard-review-include] ol,
            [data-wizard-step="4"] [data-wizard-review-exclude] ul,
            [data-wizard-step="4"] [data-wizard-review-exclude] ol {
                list-style-position: inside;
                padding-left: 0.5rem;
                margin-left: 0;
            }
            [data-wizard-step="4"] [data-wizard-review-description] li::marker,
            [data-wizard-step="4"] [data-wizard-review-include] li::marker,
            [data-wizard-step="4"] [data-wizard-review-exclude] li::marker {
                color: #9ca3af;
            }
            [data-wizard-step="4"] [data-wizard-review-days] ul,
            [data-wizard-step="4"] [data-wizard-review-days] ol {
                list-style: none !important;
                padding-left: 0;
                margin-left: 0;
            }
            [data-wizard-step="4"] [data-wizard-review-days] li::marker {
                content: '' !important;
            }
            .dark [data-wizard-step="4"] [data-wizard-review-description] li::marker,
            .dark [data-wizard-step="4"] [data-wizard-review-include] li::marker,
            .dark [data-wizard-step="4"] [data-wizard-review-exclude] li::marker {
                color: #94a3b8;
            }
        </style>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
        <script>
            (() => {
                const inquiryPreviewData = @json($inquiryPreviewData);
                const inquirySelect = document.getElementById('inquiry-select');
                const detailCard = document.getElementById('inquiry-detail-card');
                const detailEmpty = document.getElementById('inquiry-detail-empty');
                const detailContent = document.getElementById('inquiry-detail-content');
                const detailField = (id) => document.getElementById(id);
                const localizeIso = (iso) => {
                    const text = String(iso || '').trim();
                    if (!text) return '-';
                    const parsed = new Date(text);
                    if (Number.isNaN(parsed.getTime())) return '-';
                    const parts = new Intl.DateTimeFormat('en-CA', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                        timeZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
                    }).formatToParts(parsed);
                    const map = Object.fromEntries(parts.map((part) => [part.type, part.value]));
                    return `${map.year}-${map.month}-${map.day} (${map.hour}:${map.minute})`;
                };
                const setDetail = () => {
                    if (!inquirySelect || !detailEmpty || !detailContent) return;
                    const key = String(inquirySelect.value || '');
                    const detail = inquiryPreviewData[key] || null;
                    if (!detail) {
                        detailCard?.classList.remove('hidden');
                        detailEmpty.classList.remove('hidden');
                        detailContent.classList.add('hidden');
                        return;
                    }
                    detailCard?.classList.remove('hidden');
                    detailEmpty.classList.add('hidden');
                    detailContent.classList.remove('hidden');
                    detailField('inq-detail-number').textContent = detail.inquiry_number || '-';
                    detailField('inq-detail-customer').textContent = detail.customer || '-';
                    detailField('inq-detail-status').textContent = detail.status || '-';
                    detailField('inq-detail-priority').textContent = detail.priority || '-';
                    detailField('inq-detail-source').textContent = detail.source || '-';
                    detailField('inq-detail-assigned').textContent = detail.assigned_name || '-';
                    detailField('inq-detail-deadline').textContent = detail.deadline || '-';
                    detailField('inq-detail-created').textContent = localizeIso(detail.created_at_iso);
                    detailField('inq-detail-notes').innerHTML = detail.notes || '-';
                    detailField('inq-detail-reminder-note').innerHTML = detail.reminder_note || '-';
                    detailField('inq-detail-reminder-reason').innerHTML = detail.reminder_reason || '-';
                };
                inquirySelect?.addEventListener('change', setDetail);
                setDetail();

                const daySections = document.getElementById('day-sections');
                const durationInput = document.getElementById('duration-days');
                const durationNightsInput = document.getElementById('duration-nights');
                const MIN_DURATION_DAYS = 1;
                const MAX_DURATION_DAYS = 7;
                const MIN_DURATION_NIGHTS = 0;
                const MAX_DURATION_NIGHTS = 6;
                const clampDurationDays = (value) => {
                    const parsed = parseInt(String(value ?? ''), 10);
                    if (!Number.isFinite(parsed)) return MIN_DURATION_DAYS;
                    return Math.max(MIN_DURATION_DAYS, Math.min(MAX_DURATION_DAYS, parsed));
                };
                const deriveDurationNightsFromDays = (daysValue) => {
                    const days = clampDurationDays(daysValue);
                    return Math.max(MIN_DURATION_NIGHTS, Math.min(MAX_DURATION_NIGHTS, days - 1));
                };
                const clampDurationNights = (value, daysValue) => {
                    const parsed = parseInt(String(value ?? ''), 10);
                    const maxNightsByDays = deriveDurationNightsFromDays(daysValue);
                    if (!Number.isFinite(parsed)) {
                        return maxNightsByDays;
                    }
                    return Math.max(MIN_DURATION_NIGHTS, Math.min(maxNightsByDays, parsed));
                };
                const hotelStaysHidden = document.getElementById('hotel-stays-hidden');
                const dayPointsPayloadInput = document.getElementById('day-points-payload');
                const mapEl = document.getElementById('itinerary-map');
                const mapDayTabsEl = document.getElementById('itinerary-map-day-tabs');
                const mapLegendEl = document.getElementById('itinerary-map-legend');
                const form = daySections?.closest('form');
                const activitySuggestionEndpoint = @json(route('itineraries.activity-suggestions'));
                const activityCreateEndpoint = @json(route('itineraries.activity-suggestions.store'));
                const attractionSuggestionEndpoint = @json(route('itineraries.tourist-attraction-suggestions'));
                const attractionCreateEndpoint = @json(route('itineraries.tourist-attraction-suggestions.store'));
                const fnbSuggestionEndpoint = @json(route('itineraries.food-beverage-suggestions'));
                const fnbCreateEndpoint = @json(route('itineraries.food-beverage-suggestions.store'));
                const csrfToken = form?.querySelector('input[name=\"_token\"]')?.value
                    || document.querySelector('meta[name=\"csrf-token\"]')?.getAttribute('content')
                    || '';
                if (!daySections || !durationInput) return;
                const wizardRoot = document.querySelector('[data-itinerary-wizard]');
                const wizardStepPanels = wizardRoot ? [...wizardRoot.querySelectorAll('[data-wizard-step]')] : [];
                const wizardStepChips = wizardRoot ? [...wizardRoot.querySelectorAll('[data-wizard-step-chip]')] : [];
                const wizardSidebarPanels = wizardRoot
                    ? [...wizardRoot.querySelectorAll('[data-wizard-sidebar-panel], [data-wizard-sidebar-persistent]')]
                    : [];
                const wizardProgressFill = wizardRoot?.querySelector('[data-wizard-progress-fill]') || null;
                const wizardPrevButton = wizardRoot?.querySelector('[data-wizard-prev]') || null;
                const wizardNextButton = wizardRoot?.querySelector('[data-wizard-next]') || null;
                const wizardSubmitButton = wizardRoot?.querySelector('[data-wizard-submit]') || null;
                const dayWizardPrevButtons = wizardRoot ? [...wizardRoot.querySelectorAll('[data-day-wizard-prev]')] : [];
                const dayWizardNextButtons = wizardRoot ? [...wizardRoot.querySelectorAll('[data-day-wizard-next]')] : [];
                const dayWizardTabsContainers = wizardRoot
                    ? [...wizardRoot.querySelectorAll('#itinerary-day-wizard-tabs, [data-day-wizard-tabs]')]
                    : [];
                const dayWizardBottomContainer = wizardRoot?.querySelector('[data-day-wizard-bottom]') || null;
                const itineraryTitleInput = wizardRoot?.querySelector('input[name="title"]') || null;
                const itineraryDestinationInput = wizardRoot?.querySelector('#itinerary-destination') || null;
                const itineraryDescriptionInput = wizardRoot?.querySelector('textarea[name="description"]') || null;
                const itineraryIncludeInput = wizardRoot?.querySelector('textarea[name="itinerary_include"]') || null;
                const itineraryExcludeInput = wizardRoot?.querySelector('textarea[name="itinerary_exclude"]') || null;
                const itineraryTermConditionsInput = wizardRoot?.querySelector('textarea[name="term_conditions"]') || null;
                const reviewTitleEl = wizardRoot?.querySelector('[data-wizard-review-title]') || null;
                const reviewInquiryEl = wizardRoot?.querySelector('[data-wizard-review-inquiry]') || null;
                const reviewDestinationEl = wizardRoot?.querySelector('[data-wizard-review-destination]') || null;
                const reviewDurationEl = wizardRoot?.querySelector('[data-wizard-review-duration]') || null;
                const reviewItemsEl = wizardRoot?.querySelector('[data-wizard-review-items]') || null;
                const reviewDescriptionEl = wizardRoot?.querySelector('[data-wizard-review-description]') || null;
                const reviewDaysEl = wizardRoot?.querySelector('[data-wizard-review-days]') || null;
                const reviewIncludeEl = wizardRoot?.querySelector('[data-wizard-review-include]') || null;
                const reviewExcludeEl = wizardRoot?.querySelector('[data-wizard-review-exclude]') || null;
                const reviewTourHighlightsEl = wizardRoot?.querySelector('[data-wizard-review-tour-highlights]') || null;
                const reviewTermConditionsEl = wizardRoot?.querySelector('[data-wizard-review-term-conditions]') || null;
                const i18n = {
                    statusComplete: @json(__('itinerary_form.status.complete')),
                    statusIncomplete: @json(__('itinerary_form.status.incomplete')),
                    independentItinerary: @json(__('itinerary_form.review.independent_itinerary')),
                    day: @json(__('itinerary_form.labels.day')),
                    noPlannerData: @json(__('itinerary_form.review.no_planner_data')),
                    noScheduleItems: @json(__('itinerary_form.review.no_schedule_item_selected')),
                    tourTime: @json(__('itinerary_form.review.tour_time')),
                    transport: @json(__('itinerary_form.review.transport')),
                    startPoint: @json(__('itinerary_form.review.start_point')),
                    endPoint: @json(__('itinerary_form.review.end_point')),
                    previousDayEndpoint: @json(__('itinerary_form.points.previous_day_endpoint')),
                    airportNotSet: @json(__('itinerary_form.points.airport_not_set')),
                    hotelNotSet: @json(__('itinerary_form.points.hotel_not_set')),
                    selfBookedHotel: @json(__('itinerary_form.points.self_booked_hotel')),
                    selfBookedSuffix: @json(__('itinerary_form.points.self_booked_suffix')),
                    notSet: @json(__('itinerary_form.points.not_set')),
                    unnamedItem: @json(__('itinerary_form.review.unnamed_item')),
                    rowTypeAttraction: @json(__('itinerary_form.row_types.attraction')),
                    rowTypeActivity: @json(__('itinerary_form.row_types.activity')),
                    rowTypeTransfer: @json(__('itinerary_form.row_types.transfer')),
                    rowTypeFnb: @json(__('itinerary_form.row_types.fnb')),
                    highlighted: @json(ui_phrase('Highlighted')),
                    breakTime: @json(ui_phrase('Break Time')),
                    connectorTimePattern: @json(__('itinerary_form.review.connector_time_to')),
                    selectedItemsPattern: @json(__('itinerary_form.patterns.selected_items')),
                    durationPattern: @json(__('itinerary_form.patterns.duration')),
                    travelMinutesPattern: @json(__('itinerary_form.labels.travel_minutes')),
                    exampleAttraction: @json(ui_phrase('Example: Attraction Name, Region, Destination')),
                    exampleActivity: @json(ui_phrase('Example: Activity Name, Region, Vendor')),
                    exampleFnb: @json(ui_phrase('Example: F&B Name, Region, Vendor')),
                    addNewAttraction: @json(ui_phrase('Add new attraction')),
                    addNewActivity: @json(ui_phrase('Add new activity')),
                    addNewFnb: @json(ui_phrase('Add new F&B')),
                    failedFetchAttraction: @json(ui_phrase('Failed to fetch attraction suggestions')),
                    failedCreateAttraction: @json(ui_phrase('Failed to create attraction')),
                    failedFetchActivity: @json(ui_phrase('Failed to fetch activity suggestions')),
                    failedCreateActivity: @json(ui_phrase('Failed to create activity')),
                    failedFetchFnb: @json(ui_phrase('Failed to fetch F&B suggestions')),
                    failedCreateFnb: @json(ui_phrase('Failed to create F&B')),
                    estimateNextItem: @json(ui_phrase('Estimated travel time to the next item (minutes)')),
                    estimateEndPoint: @json(ui_phrase('Estimated travel time to end point (minutes)')),
                    selfBookedStartAreaRequired: @json(ui_phrase('Day :day Start Point: please select Hotel Area for Self-booked hotel.')),
                    selfBookedEndAreaRequired: @json(ui_phrase('Day :day End Point: please select Hotel Area for Self-booked hotel.')),
                    dayLabelPattern: @json(ui_phrase('Day :day')),
                    dayStartPointPattern: @json(ui_phrase('Day :day Start Point')),
                    dayEndPointPattern: @json(ui_phrase('Day :day End Point')),
                    incompleteReasonStartTime: @json(ui_phrase('Day start time is not set.')),
                    incompleteReasonStartPoint: @json(ui_phrase('Start point is not fully configured.')),
                    incompleteReasonEndPoint: @json(ui_phrase('End point is not fully configured.')),
                    incompleteReasonConnector: @json(__('itinerary_form.validation.connector_incomplete')),
                    connectorEstimateHint: @json(__('itinerary_form.validation.connector_estimate_hint')),
                    incompleteReasonsTitle: @json(ui_phrase('Incomplete reasons')),
                };
                let wizardStep = 1;
                let wizardActiveDay = 1;
                const WIZARD_STEP_MIN = 1;
                const WIZARD_STEP_MAX = 4;
                const clampWizardStep = (value) => {
                    const parsed = Number.parseInt(String(value ?? ''), 10);
                    if (!Number.isFinite(parsed)) return WIZARD_STEP_MIN;
                    return Math.max(WIZARD_STEP_MIN, Math.min(WIZARD_STEP_MAX, parsed));
                };
                const normalizeWizardDaySections = () =>
                    [...daySections.querySelectorAll('.day-section')]
                        .sort((a, b) => Number(a.dataset.day || '0') - Number(b.dataset.day || '0'));
                const clampWizardDay = (value) => {
                    const parsed = Number.parseInt(String(value ?? ''), 10);
                    const totalDays = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                    if (!Number.isFinite(parsed)) return 1;
                    return Math.max(1, Math.min(totalDays, parsed));
                };
                const hasInputValue = (field) => String(field?.value || '').trim() !== '';
                const isBreakRowSimple = (row) =>
                    row?.classList?.contains('schedule-break-row')
                    || String(row?.dataset?.breakRow || '') === '1';
                const getRowSelectedValue = (row) => {
                    const type = String(row.querySelector('.item-type')?.value || 'attraction');
                    if (type === 'activity') return String(row.querySelector('.item-activity')?.value || '').trim();
                    if (type === 'transfer') return String(row.querySelector('.item-transfer')?.value || '').trim();
                    if (type === 'fnb') return String(row.querySelector('.item-fnb')?.value || '').trim();
                    return String(row.querySelector('.item-attraction')?.value || '').trim();
                };
                const hasRowSelectionSimple = (row) => {
                    if (!row || row.classList.contains('schedule-row-template') || row.classList.contains('hidden')) {
                        return false;
                    }
                    if (isBreakRowSimple(row)) {
                        return String(row.querySelector('.item-break-duration')?.value || '').trim() !== '';
                    }
                    return getRowSelectedValue(row) !== '';
                };
                const isPointConfigured = (pointType, itemSet, roomSet, selfBooked, areaSet = false) => {
                    if (pointType === 'airport') {
                        return itemSet;
                    }
                    if (pointType === 'hotel') {
                        // Self-booked mode allows either selected hotel item or manual area region.
                        return selfBooked ? (itemSet || areaSet) : (itemSet && roomSet);
                    }
                    return false;
                };
                const evaluateDayCompletion = (section) => {
                    const day = Number.parseInt(String(section?.dataset?.day || ''), 10);
                    const dayNumber = Number.isFinite(day) ? day : 1;
                    const reasons = [];
                    const startTimeSet = hasInputValue(section?.querySelector('.day-start-time'));
                    if (!startTimeSet) {
                        reasons.push(i18n.incompleteReasonStartTime);
                    }
                    const startType = normalizePointType(section?.querySelector('.day-start-point-type')?.value || '');
                    const startItemSet = hasInputValue(section?.querySelector('.day-start-point-item'));
                    const startRoomSet = hasInputValue(section?.querySelector('.day-start-room-select'));
                    const startAreaSet = hasInputValue(section?.querySelector('.day-start-point-area'));
                    const startBookingMode = String(section?.querySelector('.day-start-booking-mode')?.value || 'arranged');
                    const startSelfBooked = isSelfBookedHotelMode(startBookingMode);
                    let startConfigured = false;
                    if (startType === 'previous_day_end') {
                        if (dayNumber > 1) {
                            const prevSection = daySections.querySelector(`.day-section[data-day="${dayNumber - 1}"]`);
                            const prevEndType = normalizePointType(prevSection?.querySelector('.day-end-point-type')?.value || '');
                            const prevEndItemSet = hasInputValue(prevSection?.querySelector('.day-end-point-item'));
                            const prevEndRoomSet = hasInputValue(prevSection?.querySelector('.day-end-room-select'));
                            const prevEndAreaSet = hasInputValue(prevSection?.querySelector('.day-end-point-area'));
                            const prevEndMode = String(prevSection?.querySelector('.day-end-booking-mode')?.value || 'arranged');
                            const prevEndSelfBooked = isSelfBookedHotelMode(prevEndMode);
                            startConfigured = isPointConfigured(prevEndType, prevEndItemSet, prevEndRoomSet, prevEndSelfBooked, prevEndAreaSet);
                        }
                    } else {
                        startConfigured = isPointConfigured(startType, startItemSet, startRoomSet, startSelfBooked, startAreaSet);
                    }
                    const endType = normalizePointType(section?.querySelector('.day-end-point-type')?.value || '');
                    const endItemSet = hasInputValue(section?.querySelector('.day-end-point-item'));
                    const endRoomSet = hasInputValue(section?.querySelector('.day-end-room-select'));
                    const endAreaSet = hasInputValue(section?.querySelector('.day-end-point-area'));
                    const endBookingMode = String(section?.querySelector('.day-end-booking-mode')?.value || 'arranged');
                    const endSelfBooked = isSelfBookedHotelMode(endBookingMode);
                    const endConfigured = isPointConfigured(endType, endItemSet, endRoomSet, endSelfBooked, endAreaSet);
                    if (!startConfigured) {
                        reasons.push(i18n.incompleteReasonStartPoint);
                    }
                    if (!endConfigured) {
                        reasons.push(i18n.incompleteReasonEndPoint);
                    }
                    const selectedRows = [...section.querySelectorAll('.schedule-row')]
                        .filter((row) => hasRowSelectionSimple(row));
                    let connectorReady = true;
                    if (selectedRows.length > 0) {
                        const startConnector = String(section.querySelector('.day-start-travel')?.value || '').trim();
                        if (startConnector === '') {
                            connectorReady = false;
                        }
                        if (connectorReady) {
                            for (const row of selectedRows) {
                                if (isBreakRowSimple(row)) continue;
                                const rowConnector = String(row.querySelector('.item-travel')?.value || '').trim();
                                if (rowConnector === '') {
                                    connectorReady = false;
                                    break;
                                }
                            }
                        }
                    }
                    if (!connectorReady) {
                        reasons.push(i18n.incompleteReasonConnector);
                    }
                    return {
                        complete: startTimeSet && startConfigured && endConfigured && connectorReady,
                        reasons,
                    };
                };
                let dayCompletionStatusByDay = {};
                const applyDayCompletionIndicators = () => {
                    dayCompletionStatusByDay = {};
                    normalizeWizardDaySections().forEach((section) => {
                        const day = Number.parseInt(String(section.dataset.day || ''), 10);
                        const dayNumber = Number.isFinite(day) ? day : 1;
                        const status = evaluateDayCompletion(section);
                        section.dataset.dayComplete = status.complete ? '1' : '0';
                        section.dataset.dayStatusLabel = status.complete ? i18n.statusComplete : i18n.statusIncomplete;
                        dayCompletionStatusByDay[dayNumber] = status;
                    });
                    return dayCompletionStatusByDay;
                };
                const countSelectedScheduleItems = () => {
                    const rows = [...daySections.querySelectorAll('.schedule-row')]
                        .filter((row) => !row.classList.contains('schedule-row-template'));
                    let total = 0;
                    rows.forEach((row) => {
                        if (getRowSelectedValue(row) !== '') {
                            total += 1;
                        }
                    });
                    return total;
                };
                const reviewText = (value, fallback = '-') => {
                    const text = String(value ?? '').trim();
                    return text !== '' ? text : fallback;
                };
                const sanitizeRichHtml = (value) => {
                    const raw = String(value ?? '').trim();
                    if (raw === '') return '';
                    const container = document.createElement('div');
                    container.innerHTML = raw;
                    container.querySelectorAll('script, style, iframe, object, embed, form, meta, link').forEach((node) => node.remove());
                    container.querySelectorAll('*').forEach((node) => {
                        [...node.attributes].forEach((attr) => {
                            const attrName = String(attr.name || '').toLowerCase();
                            const attrValue = String(attr.value || '');
                            if (attrName.startsWith('on')) {
                                node.removeAttribute(attr.name);
                                return;
                            }
                            if ((attrName === 'href' || attrName === 'src') && /^\s*javascript:/i.test(attrValue)) {
                                node.removeAttribute(attr.name);
                                return;
                            }
                            if (attrName === 'style' && /(expression\s*\(|javascript:|url\s*\()/i.test(attrValue)) {
                                node.removeAttribute(attr.name);
                            }
                        });
                    });
                    return container.innerHTML.trim();
                };
                const reviewRichHtml = (value, fallback = '-') => {
                    const sanitized = sanitizeRichHtml(value);
                    if (sanitized !== '') return sanitized;
                    return `<span>${escapeHtml(fallback)}</span>`;
                };
                const escapeHtml = (value) => String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#39;');
                const reviewRowTypeLabel = (type) => {
                    if (type === 'activity') return i18n.rowTypeActivity;
                    if (type === 'transfer') return i18n.rowTypeTransfer;
                    if (type === 'fnb') return i18n.rowTypeFnb;
                    return i18n.rowTypeAttraction;
                };
                const reviewAttractionBadgeClass = 'inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-semibold leading-4 text-blue-700 dark:border-blue-700/60 dark:bg-blue-900/20 dark:text-blue-300';
                const reviewHighlightedBadgeClass = 'inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold leading-4 text-amber-700 dark:border-amber-700/60 dark:bg-amber-900/20 dark:text-amber-200';
                const reviewRowTypeBadgeClass = (type) => {
                    return reviewAttractionBadgeClass;
                };
                const isReviewHighlightedRow = (row) => {
                    if (!row || rowType(row) === 'transfer' || !selected(row)) return false;
                    return row.querySelector('.item-main-experience')?.checked === true;
                };
                const reviewPointLabel = (section, kind) => {
                    if (!section) return i18n.notSet;
                    const isStart = kind === 'start';
                    const typeSelect = section.querySelector(isStart ? '.day-start-point-type' : '.day-end-point-type');
                    const itemSelect = section.querySelector(isStart ? '.day-start-point-item' : '.day-end-point-item');
                    const roomSelect = section.querySelector(isStart ? '.day-start-room-select' : '.day-end-room-select');
                    const bookingSelect = section.querySelector(isStart ? '.day-start-booking-mode' : '.day-end-booking-mode');
                    const areaSelect = section.querySelector(isStart ? '.day-start-point-area' : '.day-end-point-area');
                    const pointType = normalizePointType(typeSelect?.value || '');
                    const pointItemValue = String(itemSelect?.value || '').trim();
                    const pointItemText = pointItemValue !== ''
                        ? String(itemSelect?.selectedOptions?.[0]?.textContent || '').trim()
                        : '';
                    const areaText = String(areaSelect?.selectedOptions?.[0]?.textContent || areaSelect?.value || '').trim();
                    const roomText = String(roomSelect?.selectedOptions?.[0]?.textContent || '').trim();

                    if (pointType === 'previous_day_end') {
                        const day = Number.parseInt(String(section?.dataset?.day || ''), 10);
                        if (Number.isFinite(day) && day > 1) {
                            const prevSection = daySections.querySelector(`.day-section[data-day="${day - 1}"]`);
                            if (prevSection) {
                                const previousEndLabel = reviewPointLabel(prevSection, 'end');
                                if (String(previousEndLabel || '').trim() !== '' && previousEndLabel !== i18n.notSet) {
                                    return previousEndLabel;
                                }
                            }
                        }
                        return i18n.previousDayEndpoint;
                    }
                    if (pointType === 'airport') {
                        return pointItemText !== '' ? pointItemText : i18n.airportNotSet;
                    }
                    if (pointType === 'hotel') {
                        if (isSelfBookedHotelMode(bookingSelect?.value || 'arranged')) {
                            if (isStart) {
                                if (pointItemText !== '') return `${pointItemText} (${i18n.selfBookedSuffix})`;
                                if (areaText !== '') return `${i18n.selfBookedHotel} - ${areaText}`;
                                return i18n.selfBookedHotel;
                            }
                            if (pointItemText !== '') return `${pointItemText} (${i18n.selfBookedSuffix})`;
                            if (areaText !== '') return `${i18n.selfBookedHotel} - ${areaText}`;
                            return i18n.selfBookedHotel;
                        }
                        if (pointItemText !== '' && roomText !== '') {
                            return `${pointItemText} - ${roomText}`;
                        }
                        return pointItemText !== '' ? pointItemText : i18n.hotelNotSet;
                    }
                    return i18n.notSet;
                };
                const findNextReviewScheduleRow = (rows, startIndex) => {
                    for (let index = startIndex; index < rows.length; index += 1) {
                        const candidate = rows[index] || null;
                        if (candidate && !isBreakRow(candidate)) {
                            return candidate;
                        }
                    }
                    return null;
                };
                const reviewItemNameFromRow = (row, fallback = i18n.unnamedItem) => {
                    if (!row) return fallback;
                    const selection = getRowSelection(row);
                    const itemName = selection?.option?.textContent
                        ? String(selection.option.textContent).trim()
                        : '';
                    return reviewText(itemName, fallback);
                };
                const formatReviewConnectorText = (targetName, minutes) => {
                    return String(i18n.connectorTimePattern || 'Estimated time to :target: :minutes min')
                        .replace(':target', targetName)
                        .replace(':minutes', minutes);
                };
                const updateWizardReview = () => {
                    if (!wizardRoot) return;
                    const inquiryOptionText = String(inquirySelect?.selectedOptions?.[0]?.textContent || '').trim();
                    const destinationText = String(itineraryDestinationInput?.value || '').trim();
                    const titleText = String(itineraryTitleInput?.value || '').trim();
                    const descriptionText = String(itineraryDescriptionInput?.value || '').trim();
                    const includeText = String(itineraryIncludeInput?.value || '').trim();
                    const excludeText = String(itineraryExcludeInput?.value || '').trim();
                    const termConditionsText = String(itineraryTermConditionsInput?.value || '').trim();
                    const dayValue = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                    const nightValue = clampDurationNights(durationNightsInput?.value || MIN_DURATION_NIGHTS, dayValue);
                    const selectedItemCount = countSelectedScheduleItems();
                    if (reviewTitleEl) reviewTitleEl.textContent = reviewText(titleText);
                    if (reviewInquiryEl) reviewInquiryEl.textContent = inquiryOptionText !== '' ? inquiryOptionText : i18n.independentItinerary;
                    if (reviewDestinationEl) reviewDestinationEl.textContent = reviewText(destinationText);
                    if (reviewDurationEl) {
                        reviewDurationEl.textContent = i18n.durationPattern
                            .replace(':days', String(dayValue))
                            .replace(':nights', String(nightValue));
                    }
                    if (reviewItemsEl) {
                        reviewItemsEl.textContent = i18n.selectedItemsPattern.replace(':count', String(selectedItemCount));
                    }
                    if (reviewDescriptionEl) reviewDescriptionEl.innerHTML = reviewRichHtml(descriptionText);
                    if (reviewIncludeEl) reviewIncludeEl.innerHTML = reviewRichHtml(includeText);
                    if (reviewExcludeEl) reviewExcludeEl.innerHTML = reviewRichHtml(excludeText);
                    if (reviewTermConditionsEl) reviewTermConditionsEl.innerHTML = reviewRichHtml(termConditionsText);

                    applyDayCompletionIndicators();
                    if (reviewDaysEl) {
                        const daySectionsSorted = normalizeWizardDaySections();
                        const dayCards = [];
                        for (let day = 1; day <= dayValue; day++) {
                            const section = daySectionsSorted.find((entry) => Number(entry.dataset.day || '0') === day) || null;
                            const isComplete = dayCompletionStatusByDay[day]?.complete === true;
                            const statusLabel = isComplete ? i18n.statusComplete : i18n.statusIncomplete;
                            const statusClass = isComplete
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-700/60 dark:bg-emerald-900/20 dark:text-emerald-300'
                                : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-700/60 dark:bg-amber-900/20 dark:text-amber-300';

                            if (!section) {
                                dayCards.push(`
                                    <article class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/30">
                                        <div class="flex items-center justify-between gap-2">
                                            <h5 class="text-sm font-semibold text-gray-800 dark:text-gray-100">${i18n.day} ${day}</h5>
                                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold ${statusClass}">${statusLabel}</span>
                                        </div>
                                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">${i18n.noPlannerData}</p>
                                    </article>
                                `);
                                continue;
                            }

                            const startTimeText = reviewText(section.querySelector('.day-start-time')?.value, '--:--');
                            const endTimeText = reviewText(
                                section.querySelector('.day-end-time')?.value || section.querySelector('.day-end-time-endpoint-text')?.textContent,
                                '--:--',
                            );
                            const startTravelTextRaw = String(section.querySelector('.day-start-travel')?.value || '').trim();
                            const transportTexts = [...section.querySelectorAll('.day-transport-unit')]
                                .map((input) => String(input?.selectedOptions?.[0]?.textContent || '').trim())
                                .filter((text) => text !== '' && !text.toLowerCase().includes('select transport unit'));
                            const transportText = transportTexts.length > 0 ? transportTexts.join(', ') : i18n.notSet;
                            const startPointText = reviewPointLabel(section, 'start');
                            const endPointText = reviewPointLabel(section, 'end');
                            const selectedRows = [...section.querySelectorAll('.schedule-row')]
                                .filter((row) =>
                                    !row.classList.contains('schedule-row-template')
                                    && !row.classList.contains('hidden')
                                    && selected(row));
                            const firstSelectedRow = findNextReviewScheduleRow(selectedRows, 0);
                            const startConnectorTargetName = firstSelectedRow
                                ? reviewItemNameFromRow(firstSelectedRow, endPointText)
                                : endPointText;
                            const startConnectorText = formatReviewConnectorText(startConnectorTargetName, startTravelTextRaw);
                            const startConnectorItem = startTravelTextRaw !== '' && firstSelectedRow
                                ? `
                                    <li class="list-none px-0.5 py-0.5">
                                        <p class="text-[11px] italic text-gray-500 dark:text-gray-400">
                                            ${escapeHtml(startConnectorText)}
                                        </p>
                                    </li>
                                `
                                : '';
                            const scheduleItemsHtml = selectedRows.length
                                ? (() => {
                                    const rowsHtml = [];
                                    let deferredConnectorHtml = '';
                                    selectedRows.forEach((row, rowIndex) => {
                                        const selection = getRowSelection(row);
                                        const type = selection.type;
                                        const itemStart = reviewText(row.querySelector('.item-start')?.value, '--:--');
                                        const itemEnd = reviewText(row.querySelector('.item-end')?.value, '--:--');
                                        const travelText = String(row.querySelector('.item-travel')?.value || '').trim();
                                        const nextRow = selectedRows[rowIndex + 1] || null;
                                        const nextScheduleRow = findNextReviewScheduleRow(selectedRows, rowIndex + 1);
                                        const nextItemName = nextScheduleRow
                                            ? reviewItemNameFromRow(nextScheduleRow, endPointText)
                                            : endPointText;
                                        const connectorText = formatReviewConnectorText(nextItemName, travelText);
                                        const connectorCard = travelText !== ''
                                            ? `
                                                <li class="list-none px-0.5 py-0.5">
                                                    <p class="text-[11px] italic text-gray-500 dark:text-gray-400">
                                                        ${escapeHtml(connectorText)}
                                                    </p>
                                                </li>
                                            `
                                            : '';

                                        if (type === 'break') {
                                            const durationLabel = reviewText(selection.option?.textContent, i18n.breakTime);
                                            rowsHtml.push(`
                                                <li class="list-none rounded-md border border-gray-200 bg-gray-100 px-2.5 py-2 dark:border-gray-700 dark:bg-gray-800/60">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <p class="text-xs font-semibold text-gray-800 dark:text-gray-100">${escapeHtml(i18n.breakTime)}</p>
                                                        <span class="text-[11px] font-medium text-gray-700 dark:text-gray-200">${escapeHtml(durationLabel)}</span>
                                                    </div>
                                                    <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300">${escapeHtml(itemStart)} - ${escapeHtml(itemEnd)}</p>
                                                </li>
                                            `);
                                            if (deferredConnectorHtml !== '') {
                                                rowsHtml.push(deferredConnectorHtml);
                                                deferredConnectorHtml = '';
                                            }
                                            return;
                                        }

                                        const typeLabel = reviewRowTypeLabel(type);
                                        const typeClass = reviewRowTypeBadgeClass(type);
                                        const itemName = reviewText(selection.option?.textContent, i18n.unnamedItem);
                                        const mealSlot = type === 'fnb'
                                            ? resolveMealSlotFromTimeValue(row.querySelector('.item-start')?.value || '')
                                            : null;
                                        const mealSlotBadge = (type === 'fnb' && mealSlot)
                                            ? `<span class="${reviewAttractionBadgeClass}">${escapeHtml(toMealSlotLabel(mealSlot))}</span>`
                                            : '';
                                        const highlightedBadge = isReviewHighlightedRow(row)
                                            ? `<span class="${reviewHighlightedBadgeClass}">${escapeHtml(i18n.highlighted)}</span>`
                                            : '';
                                        rowsHtml.push(`
                                            <li class="list-none rounded-md border border-gray-200 bg-white px-2.5 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-100">${escapeHtml(itemName)}</p>
                                                            ${mealSlotBadge}
                                                            ${highlightedBadge}
                                                        </div>
                                                    </div>
                                                    <span class="${typeClass}">${typeLabel}</span>
                                                </div>
                                                <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300">${escapeHtml(itemStart)} - ${escapeHtml(itemEnd)}</p>
                                            </li>
                                        `);

                                        if (nextRow && isBreakRow(nextRow)) {
                                            deferredConnectorHtml = connectorCard;
                                        } else {
                                            if (deferredConnectorHtml !== '') {
                                                rowsHtml.push(deferredConnectorHtml);
                                                deferredConnectorHtml = '';
                                            }
                                            if (connectorCard !== '') rowsHtml.push(connectorCard);
                                        }
                                    });
                                    if (deferredConnectorHtml !== '') rowsHtml.push(deferredConnectorHtml);
                                    return `${startConnectorItem}${rowsHtml.join('')}`;
                                })()
                                : (isComplete
                                    ? ''
                                    : `<p class="rounded-md border border-dashed border-gray-300 px-2.5 py-2 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">${i18n.noScheduleItems}</p>`);
                            const incompleteReasons = Array.isArray(dayCompletionStatusByDay[day]?.reasons)
                                ? dayCompletionStatusByDay[day].reasons
                                : [];
                            const incompleteReasonsHtml = (!isComplete && incompleteReasons.length > 0)
                                ? `
                                    <div class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-2 text-xs text-amber-800 dark:border-amber-700/60 dark:bg-amber-900/20 dark:text-amber-200">
                                        <p class="font-semibold">${i18n.incompleteReasonsTitle}</p>
                                        <ul class="mt-1 space-y-1">
                                            ${incompleteReasons.map((reason) => `<li class="list-none">- ${escapeHtml(reason)}</li>`).join('')}
                                        </ul>
                                    </div>
                                `
                                : '';

                            const dayItemsHtml = `
                                <div class="rounded-md border border-gray-200 bg-white px-2.5 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">${i18n.startPoint}</p>
                                    <p class="mt-1 text-xs font-medium text-gray-800 dark:text-gray-100">${escapeHtml(startPointText)}</p>
                                    <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300"><span class="font-semibold">Start Time:</span> ${escapeHtml(startTimeText)}</p>
                                </div>
                                ${scheduleItemsHtml}
                                ${incompleteReasonsHtml}
                                <div class="rounded-md border border-gray-200 bg-white px-2.5 py-2 dark:border-gray-700 dark:bg-gray-900/50">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">${i18n.endPoint}</p>
                                    <p class="mt-1 text-xs font-medium text-gray-800 dark:text-gray-100">${escapeHtml(endPointText)}</p>
                                    <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300"><span class="font-semibold">End Time:</span> ${escapeHtml(endTimeText)}</p>
                                </div>
                            `;

                            dayCards.push(`
                                <article class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/30">
                                    <div class="flex items-center justify-between gap-2">
                                        <h5 class="text-sm font-semibold text-gray-800 dark:text-gray-100">${i18n.day} ${day}</h5>
                                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold ${statusClass}">${statusLabel}</span>
                                    </div>
                                    <div class="mt-2 grid grid-cols-1 gap-1 text-xs text-gray-700 dark:text-gray-200">
                                        <p><span class="font-semibold">${i18n.tourTime}:</span> ${escapeHtml(startTimeText)} - ${escapeHtml(endTimeText)}</p>
                                        <p><span class="font-semibold">${i18n.transport}:</span> ${escapeHtml(transportText)}</p>
                                        <p><span class="font-semibold">${i18n.startPoint}:</span> ${escapeHtml(startPointText)}</p>
                                        <p><span class="font-semibold">${i18n.endPoint}:</span> ${escapeHtml(endPointText)}</p>
                                    </div>
                                    <div class="mt-2 space-y-1">${dayItemsHtml}</div>
                                </article>
                            `);
                        }
                        reviewDaysEl.innerHTML = dayCards.join('');

                    // hide review cards when their content is effectively empty
                    try {
                        const basicCardEl = wizardRoot.querySelector('[data-wizard-review-card="basic-info"]');
                        const dayCardEl = wizardRoot.querySelector('[data-wizard-review-card="day-planner"]');
                        const includeCardEl = wizardRoot.querySelector('[data-wizard-review-card="include-exclude"]');
                        const isBlank = (v) => String(v || '').trim() === '' || String(v || '').trim() === '-';
                        const inquiryHasValue = inquiryOptionText !== '' && inquiryOptionText !== i18n.independentItinerary;
                        const basicEmpty = isBlank(titleText) && !inquiryHasValue && isBlank(destinationText) && isBlank(descriptionText) && selectedItemCount === 0;
                        if (basicCardEl) basicCardEl.classList.toggle('hidden', basicEmpty);
                        const daysEmpty = selectedItemCount === 0;
                        if (dayCardEl) dayCardEl.classList.toggle('hidden', daysEmpty);
                        const includeEmpty = isBlank(includeText) && isBlank(excludeText) && isBlank(termConditionsText);
                        if (includeCardEl) includeCardEl.classList.toggle('hidden', includeEmpty);
                    } catch (__) {}
                    }
                };
                const renderDayWizardTabs = () => {
                    if (!dayWizardTabsContainers.length) return;
                    applyDayCompletionIndicators();
                    const totalDays = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                    let html = '';
                    for (let day = 1; day <= totalDays; day++) {
                        const activeClass = wizardActiveDay === day ? ' is-active' : '';
                        const isComplete = dayCompletionStatusByDay[day]?.complete === true;
                        const stateLabel = isComplete ? i18n.statusComplete : i18n.statusIncomplete;
                        const stateClass = isComplete ? 'is-complete' : 'is-incomplete';
                        html += `<button type="button" class="itinerary-day-wizard-tab${activeClass}" data-day-wizard-tab="${day}"><span>${i18n.day} ${day}</span><span class="itinerary-day-wizard-tab__state ${stateClass}">${stateLabel}</span></button>`;
                    }
                    dayWizardTabsContainers.forEach((container) => {
                        container.innerHTML = html;
                    });
                };
                const setWizardDay = (day) => {
                    if (!wizardRoot) return;
                    wizardActiveDay = clampWizardDay(day);
                    mapSelectedDay = wizardActiveDay;
                    const totalDays = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                    const showDayNavButtons = totalDays > 1;
                    normalizeWizardDaySections().forEach((section) => {
                        const dayNumber = Number(section.dataset.day || '0');
                        section.dataset.dayHidden = wizardStep === 2 && dayNumber !== wizardActiveDay ? '1' : '0';
                    });
                    dayWizardPrevButtons.forEach((button) => {
                        button.classList.toggle('hidden', !showDayNavButtons);
                        button.disabled = wizardActiveDay <= 1;
                    });
                    dayWizardNextButtons.forEach((button) => {
                        button.classList.toggle('hidden', !showDayNavButtons);
                        button.disabled = wizardActiveDay >= totalDays;
                    });
                    renderDayWizardTabs();
                    setTimeout(() => {
                        try {
                            requestRenderItineraryMap();
                        } catch (_) {
                            // Ignore render queue call before map renderer is initialized.
                        }
                    }, 0);
                };
                const validateWizardStepOne = () => {
                    const panel = wizardRoot?.querySelector('[data-wizard-step="1"]');
                    if (!panel) return true;
                    const candidates = [...panel.querySelectorAll('input, select, textarea')]
                        .filter((field) => field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement);
                    for (const field of candidates) {
                        if (field.hasAttribute('required') && typeof field.reportValidity === 'function' && !field.checkValidity()) {
                            field.reportValidity();
                            field.focus();
                            return false;
                        }
                    }
                    return true;
                };
                const normalizeValidationMessage = (value, fallback = '') => {
                    const text = String(value || '').trim();
                    return text !== '' ? text : fallback;
                };
                const clearValidationFieldState = (field) => {
                    if (!(field instanceof HTMLElement)) return;
                    field.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                };
                const markValidationFieldState = (field) => {
                    if (!(field instanceof HTMLElement)) return;
                    field.classList.add('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                };
                let activeValidationBlinkCleanup = null;
                const runBlinkFeedback = (elements = [], cssClass = 'itinerary-validation-blink-target') => {
                    const targets = elements.filter((element) => element instanceof HTMLElement);
                    if (targets.length === 0) return;
                    if (typeof activeValidationBlinkCleanup === 'function') {
                        activeValidationBlinkCleanup();
                    }
                    targets.forEach((target) => {
                        target.classList.remove(cssClass);
                        void target.offsetWidth;
                        target.classList.add(cssClass);
                    });
                    activeValidationBlinkCleanup = () => {
                        targets.forEach((target) => target.classList.remove(cssClass));
                    };
                    window.setTimeout(() => {
                        if (typeof activeValidationBlinkCleanup === 'function') {
                            activeValidationBlinkCleanup();
                            activeValidationBlinkCleanup = null;
                        }
                    }, 1700);
                };
                const resolveValidationHighlightTarget = (field) => {
                    if (!(field instanceof HTMLElement)) return null;
                    return field.closest('.travel-connector')
                        || field.closest('.schedule-row')
                        || field.closest('.point-card')
                        || field.closest('.day-section')
                        || field;
                };
                const focusValidationIssue = (issue) => {
                    if (!issue || !(issue.field instanceof HTMLElement)) return;
                    const highlightTarget = resolveValidationHighlightTarget(issue.field);
                    if (highlightTarget) {
                        highlightTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        runBlinkFeedback([highlightTarget], 'itinerary-validation-blink-target');
                    } else {
                        issue.field.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    issue.field.focus();
                };
                const validateWizardStepOneDetailed = () => {
                    const panel = wizardRoot?.querySelector('[data-wizard-step="1"]');
                    if (!panel) return { valid: true };
                    const candidates = [...panel.querySelectorAll('input, select, textarea')]
                        .filter((field) => field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement);
                    for (const field of candidates) {
                        if (field.hasAttribute('required') && !field.disabled) {
                            clearValidationFieldState(field);
                            if (typeof field.checkValidity === 'function' && !field.checkValidity()) {
                                markValidationFieldState(field);
                                return {
                                    valid: false,
                                    issue: {
                                        step: 1,
                                        day: null,
                                        field,
                                        message: normalizeValidationMessage(
                                            typeof field.validationMessage === 'string' ? field.validationMessage : '',
                                            @json(ui_phrase('Please complete required fields in Basic Info.'))
                                        ),
                                    },
                                };
                            }
                        }
                    }
                    return { valid: true };
                };
                const setWizardStep = (targetStep) => {
                    if (!wizardRoot) return;
                    wizardStep = clampWizardStep(targetStep);
                    wizardStepPanels.forEach((panel) => {
                        const panelStep = clampWizardStep(panel.dataset.wizardStep || WIZARD_STEP_MIN);
                        panel.classList.toggle('hidden', panelStep !== wizardStep);
                    });
                    wizardStepChips.forEach((chip) => {
                        const chipStep = clampWizardStep(chip.dataset.wizardStepChip || WIZARD_STEP_MIN);
                        chip.classList.toggle('is-active', chipStep === wizardStep);
                    });
                    wizardSidebarPanels.forEach((panel) => {
                        const panelStep = clampWizardStep(panel.dataset.wizardSidebarPanel || WIZARD_STEP_MIN);
                        const isPersistent = panel.hasAttribute('data-wizard-sidebar-persistent');
                        panel.classList.toggle('hidden', !isPersistent && panelStep !== wizardStep);
                    });
                    if (wizardProgressFill) {
                        wizardProgressFill.style.width = `${(wizardStep / WIZARD_STEP_MAX) * 100}%`;
                    }
                    wizardPrevButton?.classList.toggle('hidden', wizardStep === WIZARD_STEP_MIN);
                    wizardNextButton?.classList.toggle('hidden', wizardStep === WIZARD_STEP_MAX);
                    wizardSubmitButton?.classList.toggle('hidden', wizardStep !== WIZARD_STEP_MAX);
                    if (wizardSubmitButton) {
                        wizardSubmitButton.disabled = wizardStep !== WIZARD_STEP_MAX;
                    }
                    if (dayWizardBottomContainer) {
                        dayWizardBottomContainer.classList.toggle('hidden', wizardStep !== 2);
                    }
                    setWizardDay(wizardActiveDay);
                    updateWizardReview();
                    if (wizardStep === WIZARD_STEP_MAX) {
                        Promise.resolve(recalcNoConnectorRebuildSkipAuto())
                            .then(() => {
                                updateWizardReview();
                            })
                            .catch((error) => {
                                console.warn('Review recalculation failed.', error);
                            });
                    }
                };
                const syncWizardAfterDurationChange = () => {
                    if (!wizardRoot) return;
                    wizardActiveDay = clampWizardDay(wizardActiveDay);
                    setWizardDay(wizardActiveDay);
                    updateWizardReview();
                };
                let itineraryMap = null;
                let itineraryMarkerLayer = null;
                let itineraryRouteLayers = [];
                const routePalette = ['#2563eb', '#16a34a', '#ea580c', '#7c3aed', '#db2777', '#0891b2'];
                const toMin = (t) => /^\d{2}:\d{2}$/.test(t || '') ? (parseInt(t.slice(0, 2), 10) * 60) + parseInt(t.slice(
                    3, 5), 10) : null;
                const fromMin = (m) => {
                    const n = Math.max(0, Math.min(1439, m));
                    return `${String(Math.floor(n/60)).padStart(2,'0')}:${String(n%60).padStart(2,'0')}`;
                };
                const normalizePointType = (value, fallback = '') => {
                    const type = String(value || '').trim();
                    return type !== '' ? type : fallback;
                };
                const isSelfBookedHotelMode = (value) => {
                    const mode = String(value || '').trim().toLowerCase();
                    return mode === 'self' || mode === 'self-booked' || mode === 'self_booked' || mode === 'delft-booked' || mode === 'delft_booked';
                };
                const isHotelPointType = (value) => normalizePointType(value) === 'hotel';
                const isBreakRow = (row) =>
                    row?.classList?.contains('schedule-break-row')
                    || String(row?.dataset?.breakRow || '') === '1';
                const getRowSelection = (row) => {
                    if (isBreakRow(row)) {
                        const select = row.querySelector('.item-break-duration');
                        const option = select?.selectedOptions?.[0] || null;
                        return {
                            type: 'break',
                            select,
                            option,
                            source: 'break-row',
                        };
                    }
                    const typeFieldValue = String(row.querySelector('.item-type')?.value || '').trim();
                    const datasetTypeValue = String(row.dataset.itemType || '').trim();
                    const candidates = [{
                            type: 'attraction',
                            select: row.querySelector('.item-attraction')
                        },
                        {
                            type: 'activity',
                            select: row.querySelector('.item-activity')
                        },
                        {
                            type: 'transfer',
                            select: row.querySelector('.item-transfer')
                        },
                        {
                            type: 'fnb',
                            select: row.querySelector('.item-fnb')
                        },
                    ];
                    const byType = {};
                    candidates.forEach((candidate) => {
                        byType[candidate.type] = candidate.select;
                    });
                    const fallbackType = typeFieldValue === 'activity' || typeFieldValue === 'transfer' || typeFieldValue === 'fnb' ?
                        typeFieldValue :
                        (datasetTypeValue === 'activity' || datasetTypeValue === 'transfer' || datasetTypeValue === 'fnb' ? datasetTypeValue :
                            'attraction');
                    const preferredTypes = [];
                    [typeFieldValue, datasetTypeValue].forEach((type) => {
                        if ((type === 'attraction' || type === 'activity' || type === 'transfer' || type === 'fnb') &&
                            !preferredTypes.includes(type)) {
                            preferredTypes.push(type);
                        }
                    });
                    candidates.forEach((candidate) => {
                        if (!preferredTypes.includes(candidate.type)) {
                            preferredTypes.push(candidate.type);
                        }
                    });

                    const resolveOption = (select) => {
                        if (!select) return null;
                        const option = select.selectedOptions?.[0] || null;
                        const value = String(select.value || '').trim();
                        if (!option || value === '') return null;
                        return option;
                    };

                    for (const type of preferredTypes) {
                        const select = byType[type] || null;
                        const option = resolveOption(select);
                        if (option) {
                            return {
                                type,
                                select,
                                option,
                                source: type === typeFieldValue ? 'type-field' : (type === datasetTypeValue ?
                                    'dataset' : 'fallback')
                            };
                        }
                    }

                    return {
                        type: fallbackType,
                        select: byType[fallbackType] || byType.attraction || null,
                        option: null,
                        source: 'empty'
                    };
                };
                const rowType = (r) => getRowSelection(r).type;
                const activeSelect = (r) => getRowSelection(r).select;
                const selected = (r) => getRowSelection(r).option !== null;
                const getAttractionElements = (row) => ({
                    wrap: row?.querySelector('.item-attraction-wrap') || null,
                    input: row?.querySelector('.item-attraction-search') || null,
                    dropdown: row?.querySelector('.item-attraction-dropdown') || null,
                    notice: row?.querySelector('.item-attraction-notice') || null,
                    select: row?.querySelector('.item-attraction') || null,
                });
                const setAttractionNotice = (row, message = '', tone = 'info') => {
                    const { notice, input } = getAttractionElements(row);
                    if (!notice) return;
                    if (String(message || '').trim() === '') {
                        notice.textContent = i18n.exampleAttraction;
                        notice.classList.remove('text-rose-600', 'dark:text-rose-300', 'text-emerald-700', 'dark:text-emerald-300');
                        notice.classList.add('text-gray-500', 'dark:text-gray-400');
                        if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    notice.textContent = String(message);
                    notice.classList.remove('text-gray-500', 'dark:text-gray-400', 'text-rose-600', 'dark:text-rose-300', 'text-emerald-700', 'dark:text-emerald-300');
                    if (tone === 'error') {
                        notice.classList.add('text-rose-600', 'dark:text-rose-300');
                        if (input) input.classList.add('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    if (tone === 'success') {
                        notice.classList.add('text-emerald-700', 'dark:text-emerald-300');
                        if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    notice.classList.add('text-gray-500', 'dark:text-gray-400');
                    if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                };
                const normalizeAttractionKeyword = (value) =>
                    String(value || '')
                        .toLowerCase()
                        .trim()
                        .replace(/\s+/g, ' ');
                const upsertAttractionOption = (select, item, preserveSelection = true) => {
                    if (!select || !item) return null;
                    const itemId = String(item.id ?? '').trim();
                    if (itemId === '') return null;
                    let option = [...select.options].find((candidate) => String(candidate.value) === itemId) || null;
                    if (!option) {
                        option = document.createElement('option');
                        option.value = itemId;
                        select.appendChild(option);
                    }
                    option.textContent = String(item.label || item.name || '').trim();
                    option.dataset.duration = String(Math.max(1, parseInt(String(item.ideal_visit_minutes || '120'), 10) || 120));
                    option.dataset.destination = String(item.destination || '');
                    option.dataset.location = String(item.location || '');
                    option.dataset.city = String(item.city || '');
                    option.dataset.province = String(item.province || '');
                    option.dataset.latitude = String(item.latitude ?? '');
                    option.dataset.longitude = String(item.longitude ?? '');
                    if (preserveSelection) {
                        select.value = itemId;
                    }
                    return option;
                };
                const syncAttractionInputFromSelect = (row) => {
                    const { input, select } = getAttractionElements(row);
                    if (!input || !select) return;
                    const selectedOption = select.selectedOptions?.[0] || null;
                    const selectedValue = String(select.value || '').trim();
                    if (selectedValue === '' || !selectedOption) {
                        input.value = '';
                        return;
                    }
                    input.value = String(selectedOption.textContent || '').trim();
                };
                const readAttractionSuggestionItems = (row) => {
                    try {
                        const parsed = JSON.parse(String(row?.dataset?.attractionSuggestionItems || '[]'));
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (_) {
                        return [];
                    }
                };
                const hideAttractionDropdown = (row) => {
                    const { dropdown } = getAttractionElements(row);
                    if (!dropdown) return;
                    dropdown.classList.add('hidden');
                    dropdown.innerHTML = '';
                    delete row.dataset.attractionActiveIndex;
                };
                const setAttractionDropdownActiveItem = (row, index) => {
                    const { dropdown } = getAttractionElements(row);
                    if (!dropdown) return;
                    const options = [...dropdown.querySelectorAll('[data-attraction-option]')];
                    if (!options.length) {
                        delete row.dataset.attractionActiveIndex;
                        return;
                    }
                    let safeIndex = Number.isFinite(index) ? index : -1;
                    if (safeIndex < 0) safeIndex = options.length - 1;
                    if (safeIndex >= options.length) safeIndex = 0;
                    row.dataset.attractionActiveIndex = String(safeIndex);
                    options.forEach((option, optionIndex) => {
                        const isActive = optionIndex === safeIndex;
                        option.classList.toggle('bg-blue-50', isActive);
                        option.classList.toggle('dark:bg-blue-900/30', isActive);
                        option.classList.toggle('text-blue-700', isActive);
                        option.classList.toggle('dark:text-blue-200', isActive);
                    });
                };
                const fetchAttractionSuggestions = async (keyword, region = '') => {
                    const trimmed = String(keyword || '').trim();
                    const trimmedRegion = String(region || '').trim();
                    const destinationKeyword = String(itineraryDestinationInput?.value || '').trim();
                    const params = new URLSearchParams({
                        q: trimmed,
                        destination: destinationKeyword,
                        region: trimmedRegion,
                    });
                    const response = await fetch(`${attractionSuggestionEndpoint}?${params.toString()}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                        },
                    });
                    if (!response.ok) {
                        throw new Error(i18n.failedFetchAttraction);
                    }
                    const payload = await response.json();
                    return Array.isArray(payload?.data) ? payload.data : [];
                };
                const createAttractionFromKeyword = async (keyword) => {
                    const trimmed = String(keyword || '').trim();
                    if (trimmed === '') return null;
                    const response = await fetch(attractionCreateEndpoint, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            name: trimmed,
                            ideal_visit_minutes: 120,
                        }),
                    });
                    if (!response.ok) {
                        let message = i18n.failedCreateAttraction;
                        try {
                            const errorPayload = await response.json();
                            const nameErrors = Array.isArray(errorPayload?.errors?.name) ? errorPayload.errors.name : [];
                            const firstNameError = String(nameErrors[0] || '').trim();
                            const fallbackMessage = String(errorPayload?.message || '').trim();
                            message = firstNameError || fallbackMessage || message;
                        } catch (_) {}
                        throw new Error(message);
                    }
                    const payload = await response.json();
                    return payload?.data || null;
                };
                const renderAttractionDropdown = (row, suggestions, keyword) => {
                    const { dropdown, select } = getAttractionElements(row);
                    if (!dropdown || !select) return;
                    const escapeHtml = (value) =>
                        String(value || '')
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;')
                            .replace(/'/g, '&#039;');
                    const items = Array.isArray(suggestions) ? suggestions : [];
                    const normalizedKeyword = normalizeAttractionKeyword(keyword);
                    const hasExact = items.some((item) => normalizeAttractionKeyword(item?.name || item?.label || '') === normalizedKeyword);
                    let html = '';
                    items.forEach((item, index) => {
                        const label = String(item?.label || item?.name || '').trim();
                        if (!label) return;
                        html += `
                            <button type="button" data-attraction-option="existing" data-attraction-index="${index}" data-attraction-id="${String(item.id || '')}"
                                class="flex w-full items-start rounded-md px-2 py-1.5 text-left text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 dark:text-gray-200 dark:hover:bg-blue-900/30 dark:hover:text-blue-200">
                                <span class="truncate">${label}</span>
                            </button>
                        `;
                    });
                    if (normalizedKeyword !== '' && !hasExact) {
                        const safeKeyword = escapeHtml(String(keyword || '').trim());
                        html += `
                            <button type="button" data-attraction-option="create" data-attraction-keyword="${safeKeyword}"
                                class="mt-1 flex w-full items-start rounded-md border border-dashed border-emerald-300 px-2 py-1.5 text-left text-sm text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-300 dark:hover:bg-emerald-900/20">
                                <span class="truncate">+ ${i18n.addNewAttraction} "${safeKeyword}"</span>
                            </button>
                        `;
                    }
                    dropdown.innerHTML = html;
                    if (html === '') {
                        hideAttractionDropdown(row);
                        return;
                    }
                    dropdown.classList.remove('hidden');
                    row.dataset.attractionSuggestionItems = JSON.stringify(items);
                    setAttractionDropdownActiveItem(row, 0);
                };
                const applyAttractionSelection = (row, item) => {
                    const { select, input } = getAttractionElements(row);
                    if (!select || !item) return;
                    const selectedOption = upsertAttractionOption(select, item, true);
                    const itemId = String(item.id ?? '').trim();
                    if (itemId !== '') {
                        select.value = itemId;
                        if (String(select.value || '').trim() !== itemId && selectedOption) {
                            selectedOption.selected = true;
                        }
                    }
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    if (input) {
                        input.value = String(selectedOption?.textContent || item?.label || item?.name || '').trim();
                    }
                    syncAttractionInputFromSelect(row);
                    setAttractionNotice(row, '', 'info');
                    hideAttractionDropdown(row);
                    syncRegionFromSelectedItem(row, true);
                    recalc();
                };
                const attractionAutocompleteBoundRows = new WeakSet();
                const bindAttractionAutocomplete = (row) => {
                    if (!row || attractionAutocompleteBoundRows.has(row)) return;
                    attractionAutocompleteBoundRows.add(row);
                    const { input, select, dropdown } = getAttractionElements(row);
                    if (!input || !select || !dropdown) return;
                    const suggestionCache = new Map();
                    let debounceTimer = null;
                    let fetchToken = 0;
                    let creating = false;
                    syncAttractionInputFromSelect(row);
                    setAttractionNotice(row, '', 'info');

                    const getAttractionSearchKey = (keyword, region) => [
                        normalizeAttractionKeyword(itineraryDestinationInput?.value || ''),
                        normalizeAttractionKeyword(region),
                        normalizeAttractionKeyword(keyword),
                    ].join('|');
                    const renderCachedAttractionSuggestions = (keyword) => {
                        const selectedRegion = String(row.querySelector('.item-region')?.value || '').trim();
                        const keywordKey = normalizeAttractionKeyword(keyword);
                        const exactKey = getAttractionSearchKey(keyword, selectedRegion);
                        let suggestions = suggestionCache.get(exactKey) || null;
                        if (!suggestions) {
                            const baseSuggestions = suggestionCache.get(getAttractionSearchKey('', selectedRegion)) || [];
                            suggestions = keywordKey === ''
                                ? baseSuggestions
                                : baseSuggestions.filter((item) => normalizeAttractionKeyword(item?.label || item?.name || '').includes(keywordKey));
                        }
                        renderAttractionDropdown(row, suggestions, keyword);
                    };
                    const runSearch = async (keyword) => {
                        const token = ++fetchToken;
                        const selectedRegion = String(row.querySelector('.item-region')?.value || '').trim();
                        const searchKey = getAttractionSearchKey(keyword, selectedRegion);
                        if (suggestionCache.has(searchKey)) {
                            renderAttractionDropdown(row, suggestionCache.get(searchKey), keyword);
                        }
                        try {
                            const suggestions = await fetchAttractionSuggestions(keyword, selectedRegion);
                            if (token !== fetchToken) return;
                            suggestionCache.set(searchKey, suggestions);
                            renderAttractionDropdown(row, suggestions, keyword);
                        } catch (_) {
                            if (token === fetchToken) {
                                hideAttractionDropdown(row);
                            }
                        }
                    };

                    input.addEventListener('focus', () => {
                        setAttractionNotice(row, '', 'info');
                        runSearch(input.value || '');
                    });
                    input.addEventListener('click', () => {
                        runSearch(input.value || '');
                    });
                    input.addEventListener('input', () => {
                        fetchToken += 1;
                        select.value = '';
                        setAttractionNotice(row, '', 'info');
                        renderCachedAttractionSuggestions(input.value || '');
                        if (debounceTimer) clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(() => runSearch(input.value || ''), 120);
                    });
                    input.addEventListener('keydown', async (event) => {
                        const options = [...dropdown.querySelectorAll('[data-attraction-option]')];
                        if (!options.length) return;
                        const currentIndex = parseInt(String(row.dataset.attractionActiveIndex || '-1'), 10);
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            setAttractionDropdownActiveItem(row, currentIndex + 1);
                            return;
                        }
                        if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            setAttractionDropdownActiveItem(row, currentIndex - 1);
                            return;
                        }
                        if (event.key === 'Escape') {
                            hideAttractionDropdown(row);
                            return;
                        }
                        if (event.key !== 'Enter') return;
                        event.preventDefault();
                        const safeIndex = Number.isFinite(currentIndex) && currentIndex >= 0 ? currentIndex : 0;
                        const activeOption = options[safeIndex];
                        if (!activeOption) return;
                        if (activeOption.dataset.attractionOption === 'existing') {
                            const items = readAttractionSuggestionItems(row);
                            const itemIndex = parseInt(String(activeOption.dataset.attractionIndex || '-1'), 10);
                            const chosen = Number.isFinite(itemIndex) && itemIndex >= 0 ? items[itemIndex] : null;
                            if (chosen) applyAttractionSelection(row, chosen);
                            return;
                        }
                        if (activeOption.dataset.attractionOption === 'create' && !creating) {
                            creating = true;
                            try {
                                const created = await createAttractionFromKeyword(activeOption.dataset.attractionKeyword || input.value || '');
                                if (created) {
                                    applyAttractionSelection(row, created);
                                    setAttractionNotice(row, 'New attraction saved successfully.', 'success');
                                }
                            } catch (error) {
                                setAttractionNotice(row, String(error?.message || 'Invalid manual format.'), 'error');
                            } finally {
                                creating = false;
                            }
                        }
                    });

                    const handleAttractionDropdownPick = async (target) => {
                        if (!target) return;
                        if (target.dataset.attractionOption === 'existing') {
                            const items = readAttractionSuggestionItems(row);
                            const itemIndex = parseInt(String(target.dataset.attractionIndex || '-1'), 10);
                            const chosen = Number.isFinite(itemIndex) && itemIndex >= 0 ? items[itemIndex] : null;
                            if (chosen) applyAttractionSelection(row, chosen);
                            return;
                        }
                        if (target.dataset.attractionOption === 'create' && !creating) {
                            creating = true;
                            try {
                                const created = await createAttractionFromKeyword(target.dataset.attractionKeyword || input.value || '');
                                if (created) {
                                    applyAttractionSelection(row, created);
                                    setAttractionNotice(row, 'New attraction saved successfully.', 'success');
                                }
                            } catch (error) {
                                setAttractionNotice(row, String(error?.message || 'Invalid manual format.'), 'error');
                            } finally {
                                creating = false;
                            }
                        }
                    };
                    dropdown.addEventListener('pointerdown', async (event) => {
                        const target = event.target instanceof HTMLElement
                            ? event.target.closest('[data-attraction-option]')
                            : null;
                        if (!target) return;
                        event.preventDefault();
                        event.stopPropagation();
                        await handleAttractionDropdownPick(target);
                    });
                    input.addEventListener('blur', () => {
                        setTimeout(() => {
                            const currentInputValue = normalizeAttractionKeyword(input.value || '');
                            const selectedOption = select.selectedOptions?.[0] || null;
                            const selectedText = normalizeAttractionKeyword(selectedOption?.textContent || '');
                            if (String(select.value || '').trim() !== '') {
                                syncAttractionInputFromSelect(row);
                                setAttractionNotice(row, '', 'info');
                            } else if (currentInputValue === '') {
                                select.value = '';
                                syncAttractionInputFromSelect(row);
                                setAttractionNotice(row, '', 'info');
                            }
                            hideAttractionDropdown(row);
                        }, 120);
                    });

                    select.addEventListener('change', () => {
                        syncAttractionInputFromSelect(row);
                    });
                };
                const getActivityElements = (row) => ({
                    wrap: row?.querySelector('.item-activity-wrap') || null,
                    input: row?.querySelector('.item-activity-search') || null,
                    dropdown: row?.querySelector('.item-activity-dropdown') || null,
                    notice: row?.querySelector('.item-activity-notice') || null,
                    select: row?.querySelector('.item-activity') || null,
                });
                const setActivityNotice = (row, message = '', tone = 'info') => {
                    const { notice, input } = getActivityElements(row);
                    if (!notice) return;
                    if (String(message || '').trim() === '') {
                        notice.textContent = i18n.exampleActivity;
                        notice.classList.remove('text-rose-600', 'dark:text-rose-300', 'text-emerald-700', 'dark:text-emerald-300');
                        notice.classList.add('text-gray-500', 'dark:text-gray-400');
                        if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    notice.textContent = String(message);
                    notice.classList.remove('text-gray-500', 'dark:text-gray-400', 'text-rose-600', 'dark:text-rose-300', 'text-emerald-700', 'dark:text-emerald-300');
                    if (tone === 'error') {
                        notice.classList.add('text-rose-600', 'dark:text-rose-300');
                        if (input) input.classList.add('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    if (tone === 'success') {
                        notice.classList.add('text-emerald-700', 'dark:text-emerald-300');
                        if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    notice.classList.add('text-gray-500', 'dark:text-gray-400');
                    if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                };
                const normalizeActivityKeyword = (value) =>
                    String(value || '')
                        .toLowerCase()
                        .trim()
                        .replace(/\s+/g, ' ');
                const upsertActivityOption = (select, activityItem, preserveSelection = true) => {
                    if (!select || !activityItem) return null;
                    const activityId = String(activityItem.id ?? '').trim();
                    if (activityId === '') return null;
                    let option = [...select.options].find((candidate) => String(candidate.value) === activityId) || null;
                    if (!option) {
                        option = document.createElement('option');
                        option.value = activityId;
                        select.appendChild(option);
                    }
                    option.textContent = String(activityItem.label || activityItem.name || '').trim();
                    option.dataset.duration = String(Math.max(1, parseInt(String(activityItem.duration_minutes || '60'), 10) || 60));
                    option.dataset.destination = String(activityItem.destination || '');
                    option.dataset.location = String(activityItem.location || '');
                    option.dataset.city = String(activityItem.city || '');
                    option.dataset.province = String(activityItem.province || '');
                    option.dataset.latitude = String(activityItem.latitude ?? '');
                    option.dataset.longitude = String(activityItem.longitude ?? '');
                    if (preserveSelection) {
                        select.value = activityId;
                    }
                    return option;
                };
                const syncActivityInputFromSelect = (row) => {
                    const { input, select } = getActivityElements(row);
                    if (!input || !select) return;
                    const selectedOption = select.selectedOptions?.[0] || null;
                    const selectedValue = String(select.value || '').trim();
                    if (selectedValue === '' || !selectedOption) {
                        input.value = '';
                        return;
                    }
                    input.value = String(selectedOption.textContent || '').trim();
                };
                const readActivitySuggestionItems = (row) => {
                    try {
                        const parsed = JSON.parse(String(row?.dataset?.activitySuggestionItems || '[]'));
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (_) {
                        return [];
                    }
                };
                const hideActivityDropdown = (row) => {
                    const { dropdown } = getActivityElements(row);
                    if (!dropdown) return;
                    dropdown.classList.add('hidden');
                    dropdown.innerHTML = '';
                    delete row.dataset.activityActiveIndex;
                };
                const setActivityDropdownActiveItem = (row, index) => {
                    const { dropdown } = getActivityElements(row);
                    if (!dropdown) return;
                    const options = [...dropdown.querySelectorAll('[data-activity-option]')];
                    if (!options.length) {
                        delete row.dataset.activityActiveIndex;
                        return;
                    }
                    let safeIndex = Number.isFinite(index) ? index : -1;
                    if (safeIndex < 0) safeIndex = options.length - 1;
                    if (safeIndex >= options.length) safeIndex = 0;
                    row.dataset.activityActiveIndex = String(safeIndex);
                    options.forEach((option, optionIndex) => {
                        const isActive = optionIndex === safeIndex;
                        option.classList.toggle('bg-blue-50', isActive);
                        option.classList.toggle('dark:bg-blue-900/30', isActive);
                        option.classList.toggle('text-blue-700', isActive);
                        option.classList.toggle('dark:text-blue-200', isActive);
                    });
                };
                const fetchActivitySuggestions = async (keyword, region = '') => {
                    const trimmed = String(keyword || '').trim();
                    const trimmedRegion = String(region || '').trim();
                    const destinationKeyword = String(itineraryDestinationInput?.value || '').trim();
                    const params = new URLSearchParams({
                        q: trimmed,
                        destination: destinationKeyword,
                        region: trimmedRegion,
                    });
                    const response = await fetch(`${activitySuggestionEndpoint}?${params.toString()}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                        },
                    });
                    if (!response.ok) {
                        throw new Error(i18n.failedFetchActivity);
                    }
                    const payload = await response.json();
                    return Array.isArray(payload?.data) ? payload.data : [];
                };
                const createActivityFromKeyword = async (keyword) => {
                    const trimmed = String(keyword || '').trim();
                    if (trimmed === '') return null;
                    const response = await fetch(activityCreateEndpoint, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            name: trimmed,
                            duration_minutes: 60,
                        }),
                    });
                    if (!response.ok) {
                        let message = i18n.failedCreateActivity;
                        try {
                            const errorPayload = await response.json();
                            const nameErrors = Array.isArray(errorPayload?.errors?.name) ? errorPayload.errors.name : [];
                            const firstNameError = String(nameErrors[0] || '').trim();
                            const fallbackMessage = String(errorPayload?.message || '').trim();
                            message = firstNameError || fallbackMessage || message;
                        } catch (_) {}
                        throw new Error(message);
                    }
                    const payload = await response.json();
                    return payload?.data || null;
                };
                const renderActivityDropdown = (row, suggestions, keyword) => {
                    const { dropdown, select } = getActivityElements(row);
                    if (!dropdown || !select) return;
                    const escapeHtml = (value) =>
                        String(value || '')
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;')
                            .replace(/'/g, '&#039;');
                    const items = Array.isArray(suggestions) ? suggestions : [];
                    const normalizedKeyword = normalizeActivityKeyword(keyword);
                    const hasExact = items.some((item) => normalizeActivityKeyword(item?.name || item?.label || '') === normalizedKeyword);
                    let html = '';
                    items.forEach((item, index) => {
                        const label = String(item?.label || item?.name || '').trim();
                        if (!label) return;
                        html += `
                            <button type="button" data-activity-option="existing" data-activity-index="${index}" data-activity-id="${String(item.id || '')}"
                                class="flex w-full items-start rounded-md px-2 py-1.5 text-left text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 dark:text-gray-200 dark:hover:bg-blue-900/30 dark:hover:text-blue-200">
                                <span class="truncate">${label}</span>
                            </button>
                        `;
                    });
                    if (normalizedKeyword !== '' && !hasExact) {
                        const safeKeyword = escapeHtml(String(keyword || '').trim());
                        html += `
                            <button type="button" data-activity-option="create" data-activity-keyword="${safeKeyword}"
                                class="mt-1 flex w-full items-start rounded-md border border-dashed border-emerald-300 px-2 py-1.5 text-left text-sm text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-300 dark:hover:bg-emerald-900/20">
                                <span class="truncate">+ ${i18n.addNewActivity} "${safeKeyword}"</span>
                            </button>
                        `;
                    }
                    dropdown.innerHTML = html;
                    if (html === '') {
                        hideActivityDropdown(row);
                        return;
                    }
                    dropdown.classList.remove('hidden');
                    row.dataset.activitySuggestionItems = JSON.stringify(items);
                    setActivityDropdownActiveItem(row, 0);
                };
                const applyActivitySelection = (row, activityItem) => {
                    const { select, input } = getActivityElements(row);
                    if (!select || !activityItem) return;
                    const selectedOption = upsertActivityOption(select, activityItem, true);
                    const activityId = String(activityItem.id ?? '').trim();
                    if (activityId !== '') {
                        select.value = activityId;
                        if (String(select.value || '').trim() !== activityId && selectedOption) {
                            selectedOption.selected = true;
                        }
                    }
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    if (input) {
                        input.value = String(selectedOption?.textContent || activityItem?.label || activityItem?.name || '').trim();
                    }
                    syncActivityInputFromSelect(row);
                    setActivityNotice(row, '', 'info');
                    hideActivityDropdown(row);
                    syncRegionFromSelectedItem(row, true);
                    recalc();
                };
                const activityAutocompleteBoundRows = new WeakSet();
                const bindActivityAutocomplete = (row) => {
                    if (!row || activityAutocompleteBoundRows.has(row)) return;
                    activityAutocompleteBoundRows.add(row);
                    const { input, select, dropdown } = getActivityElements(row);
                    if (!input || !select || !dropdown) return;
                    const suggestionCache = new Map();
                    let debounceTimer = null;
                    let fetchToken = 0;
                    let creating = false;
                    syncActivityInputFromSelect(row);
                    setActivityNotice(row, '', 'info');

                    const getActivitySearchKey = (keyword, region) => [
                        normalizeActivityKeyword(itineraryDestinationInput?.value || ''),
                        normalizeActivityKeyword(region),
                        normalizeActivityKeyword(keyword),
                    ].join('|');
                    const renderCachedActivitySuggestions = (keyword) => {
                        const selectedRegion = String(row.querySelector('.item-region')?.value || '').trim();
                        const keywordKey = normalizeActivityKeyword(keyword);
                        const exactKey = getActivitySearchKey(keyword, selectedRegion);
                        let suggestions = suggestionCache.get(exactKey) || null;
                        if (!suggestions) {
                            const baseSuggestions = suggestionCache.get(getActivitySearchKey('', selectedRegion)) || [];
                            suggestions = keywordKey === ''
                                ? baseSuggestions
                                : baseSuggestions.filter((item) => normalizeActivityKeyword(item?.label || item?.name || '').includes(keywordKey));
                        }
                        renderActivityDropdown(row, suggestions, keyword);
                    };
                    const runSearch = async (keyword) => {
                        const token = ++fetchToken;
                        const selectedRegion = String(row.querySelector('.item-region')?.value || '').trim();
                        const searchKey = getActivitySearchKey(keyword, selectedRegion);
                        if (suggestionCache.has(searchKey)) {
                            renderActivityDropdown(row, suggestionCache.get(searchKey), keyword);
                        }
                        try {
                            const suggestions = await fetchActivitySuggestions(keyword, selectedRegion);
                            if (token !== fetchToken) return;
                            suggestionCache.set(searchKey, suggestions);
                            renderActivityDropdown(row, suggestions, keyword);
                        } catch (_) {
                            if (token === fetchToken) {
                                hideActivityDropdown(row);
                            }
                        }
                    };

                    input.addEventListener('focus', () => {
                        setActivityNotice(row, '', 'info');
                        runSearch(input.value || '');
                    });
                    input.addEventListener('click', () => {
                        runSearch(input.value || '');
                    });
                    input.addEventListener('input', () => {
                        fetchToken += 1;
                        select.value = '';
                        setActivityNotice(row, '', 'info');
                        renderCachedActivitySuggestions(input.value || '');
                        if (debounceTimer) clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(() => runSearch(input.value || ''), 120);
                    });
                    input.addEventListener('keydown', async (event) => {
                        const options = [...dropdown.querySelectorAll('[data-activity-option]')];
                        if (!options.length) return;
                        const currentIndex = parseInt(String(row.dataset.activityActiveIndex || '-1'), 10);
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            setActivityDropdownActiveItem(row, currentIndex + 1);
                            return;
                        }
                        if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            setActivityDropdownActiveItem(row, currentIndex - 1);
                            return;
                        }
                        if (event.key === 'Escape') {
                            hideActivityDropdown(row);
                            return;
                        }
                        if (event.key !== 'Enter') return;
                        event.preventDefault();
                        const safeIndex = Number.isFinite(currentIndex) && currentIndex >= 0 ? currentIndex : 0;
                        const activeOption = options[safeIndex];
                        if (!activeOption) return;
                        if (activeOption.dataset.activityOption === 'existing') {
                            const items = readActivitySuggestionItems(row);
                            const itemIndex = parseInt(String(activeOption.dataset.activityIndex || '-1'), 10);
                            const chosen = Number.isFinite(itemIndex) && itemIndex >= 0 ? items[itemIndex] : null;
                            if (chosen) applyActivitySelection(row, chosen);
                            return;
                        }
                        if (activeOption.dataset.activityOption === 'create' && !creating) {
                            creating = true;
                            try {
                                const created = await createActivityFromKeyword(activeOption.dataset.activityKeyword || input.value || '');
                                if (created) {
                                    applyActivitySelection(row, created);
                                    setActivityNotice(row, 'New activity saved successfully.', 'success');
                                }
                            } catch (error) {
                                setActivityNotice(row, String(error?.message || 'Invalid manual format.'), 'error');
                            } finally {
                                creating = false;
                            }
                        }
                    });

                    const handleActivityDropdownPick = async (target) => {
                        if (!target) return;
                        if (target.dataset.activityOption === 'existing') {
                            const items = readActivitySuggestionItems(row);
                            const itemIndex = parseInt(String(target.dataset.activityIndex || '-1'), 10);
                            const chosen = Number.isFinite(itemIndex) && itemIndex >= 0 ? items[itemIndex] : null;
                            if (chosen) applyActivitySelection(row, chosen);
                            return;
                        }
                        if (target.dataset.activityOption === 'create' && !creating) {
                            creating = true;
                            try {
                                const created = await createActivityFromKeyword(target.dataset.activityKeyword || input.value || '');
                                if (created) {
                                    applyActivitySelection(row, created);
                                    setActivityNotice(row, 'New activity saved successfully.', 'success');
                                }
                            } catch (error) {
                                setActivityNotice(row, String(error?.message || 'Invalid manual format.'), 'error');
                            } finally {
                                creating = false;
                            }
                        }
                    };
                    dropdown.addEventListener('pointerdown', async (event) => {
                        const target = event.target instanceof HTMLElement
                            ? event.target.closest('[data-activity-option]')
                            : null;
                        if (!target) return;
                        event.preventDefault();
                        event.stopPropagation();
                        await handleActivityDropdownPick(target);
                    });
                    input.addEventListener('blur', () => {
                        setTimeout(() => {
                            const currentInputValue = normalizeActivityKeyword(input.value || '');
                            const selectedOption = select.selectedOptions?.[0] || null;
                            const selectedText = normalizeActivityKeyword(selectedOption?.textContent || '');
                            if (String(select.value || '').trim() !== '') {
                                syncActivityInputFromSelect(row);
                                setActivityNotice(row, '', 'info');
                            } else if (currentInputValue === '') {
                                select.value = '';
                                syncActivityInputFromSelect(row);
                                setActivityNotice(row, '', 'info');
                            }
                            hideActivityDropdown(row);
                        }, 120);
                    });

                    select.addEventListener('change', () => {
                        syncActivityInputFromSelect(row);
                    });
                };
                const getFnbElements = (row) => ({
                    wrap: row?.querySelector('.item-fnb-wrap') || null,
                    input: row?.querySelector('.item-fnb-search') || null,
                    dropdown: row?.querySelector('.item-fnb-dropdown') || null,
                    notice: row?.querySelector('.item-fnb-notice') || null,
                    mealSlotBadge: row?.querySelector('.item-fnb-auto-meal-badge') || null,
                    select: row?.querySelector('.item-fnb') || null,
                });
                const setFnbNotice = (row, message = '', tone = 'info') => {
                    const { notice, input } = getFnbElements(row);
                    if (!notice) return;
                    if (String(message || '').trim() === '') {
                        notice.textContent = i18n.exampleFnb;
                        notice.classList.remove('text-rose-600', 'dark:text-rose-300', 'text-emerald-700', 'dark:text-emerald-300');
                        notice.classList.add('text-gray-500', 'dark:text-gray-400');
                        if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    notice.textContent = String(message);
                    notice.classList.remove('text-gray-500', 'dark:text-gray-400', 'text-rose-600', 'dark:text-rose-300', 'text-emerald-700', 'dark:text-emerald-300');
                    if (tone === 'error') {
                        notice.classList.add('text-rose-600', 'dark:text-rose-300');
                        if (input) input.classList.add('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    if (tone === 'success') {
                        notice.classList.add('text-emerald-700', 'dark:text-emerald-300');
                        if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                        return;
                    }
                    notice.classList.add('text-gray-500', 'dark:text-gray-400');
                    if (input) input.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                };
                const normalizeFnbKeyword = (value) =>
                    String(value || '')
                        .toLowerCase()
                        .trim()
                        .replace(/\s+/g, ' ');
                const mealPeriodOptions = @json($mealPeriodOptions);
                const mealPeriodKeys = Object.keys(mealPeriodOptions);
                const normalizeMealPeriodToken = (value) =>
                    String(value || '')
                        .toLowerCase()
                        .trim()
                        .replace(/tea[\s_-]*time/g, 'tea_time')
                        .replace(/-/g, '_');
                const normalizeMealPeriodTokens = (value) => {
                    const raw = normalizeMealPeriodToken(value);
                    if (raw === '') return [];
                    const parts = raw.split(/[\s,;\/|]+/g).map((part) => normalizeMealPeriodToken(part)).filter(Boolean);
                    const unique = [];
                    parts.forEach((part) => {
                        if (mealPeriodKeys.includes(part) && !unique.includes(part)) unique.push(part);
                    });
                    return mealPeriodKeys.filter((slot) => unique.includes(slot));
                };
                const mealSlotBadgeClasses = {
                    breakfast: 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-300',
                    lunch: 'border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-700 dark:bg-sky-900/20 dark:text-sky-300',
                    tea_time: 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-300',
                    dinner: 'border-violet-300 bg-violet-50 text-violet-700 dark:border-violet-700 dark:bg-violet-900/20 dark:text-violet-300',
                };
                const escapeFnbHtml = (value) =>
                    String(value || '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                const resolveFnbMealTokens = (source) => {
                    if (Array.isArray(source)) {
                        const normalizedSource = source.map((item) => normalizeMealPeriodToken(item));
                        return mealPeriodKeys.filter((slot) => normalizedSource.includes(slot));
                    }

                    return normalizeMealPeriodTokens(String(source || ''));
                };
                const getFnbMealTokensFromItem = (item) => resolveFnbMealTokens(
                    Array.isArray(item?.meal_period_tokens)
                        ? item.meal_period_tokens
                        : String(item?.meal_period || '')
                );
                const renderMealSlotBadgesHtml = (tokens) => {
                    const normalized = resolveFnbMealTokens(tokens);
                    if (!normalized.length) return '';

                    return normalized.map((slot) => {
                        const label = mealPeriodOptions[slot] || slot;
                        return `<span class="inline-flex items-center whitespace-nowrap rounded-full border px-2 py-0.5 text-[10px] font-semibold ${mealSlotBadgeClasses[slot] || 'border-gray-300 bg-gray-50 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'}">${escapeFnbHtml(label)}</span>`;
                    }).join('');
                };
                const setFnbMealSlotBadge = (row, tokens = []) => {
                    const { mealSlotBadge } = getFnbElements(row);
                    if (!mealSlotBadge) return;
                    const html = renderMealSlotBadgesHtml(tokens);
                    if (html === '') {
                        mealSlotBadge.innerHTML = '';
                        mealSlotBadge.classList.add('hidden');
                        mealSlotBadge.classList.remove('flex');
                        return;
                    }
                    mealSlotBadge.innerHTML = html;
                    mealSlotBadge.classList.remove('hidden');
                    mealSlotBadge.classList.add('flex');
                };
                const resolveMealSlotFromTimeValue = (value) => {
                    const raw = String(value || '').trim();
                    if (!/^\d{2}:\d{2}$/.test(raw)) return null;
                    const hour = parseInt(raw.slice(0, 2), 10);
                    const minute = parseInt(raw.slice(3, 5), 10);
                    if (!Number.isFinite(hour) || !Number.isFinite(minute)) return null;
                    const minutes = (hour * 60) + minute;
                    if (minutes < 11 * 60) return 'breakfast';
                    if (minutes < 15 * 60) return 'lunch';
                    if (minutes < 17 * 60) return 'tea_time';
                    return 'dinner';
                };
                const toMealSlotLabel = (slot) => {
                    return mealPeriodOptions[slot] || '';
                };
                const mealSlotDefaultStartTimes = {
                    breakfast: '08:00',
                    lunch: '12:30',
                    tea_time: '15:30',
                    dinner: '19:00',
                };
                const getFnbMealSlotForRow = (row) => resolveMealSlotFromTimeValue(row?.querySelector('.item-start')?.value || '');
                const isFnbOptionAllowedForMealSlot = (option, mealSlot) => {
                    if (!option) return false;
                    if (!mealSlot) return true;
                    const tokens = normalizeMealPeriodTokens(option.dataset.mealPeriod || '');
                    if (!tokens.length) return false;
                    return tokens.includes(mealSlot);
                };
                const applyFnbMealSlotFilter = (row, { clearInvalidSelection = true } = {}) => {
                    const { select, input } = getFnbElements(row);
                    if (!select) return;
                    const mealSlot = getFnbMealSlotForRow(row);
                    const selectedValue = String(select.value || '').trim();
                    let selectedStillAllowed = selectedValue === '';
                    [...select.options].forEach((option, index) => {
                        if (index === 0) {
                            option.hidden = false;
                            return;
                        }
                        const allowed = isFnbOptionAllowedForMealSlot(option, mealSlot);
                        const isSelected = String(option.value || '') === selectedValue;
                        option.hidden = !allowed && !isSelected;
                        if (isSelected && allowed) selectedStillAllowed = true;
                    });
                    if (clearInvalidSelection && selectedValue !== '' && !selectedStillAllowed) {
                        select.value = '';
                        if (input) input.value = '';
                    }
                    if (mealSlot) {
                        setFnbMealSlotBadge(row, [mealSlot]);
                    } else {
                        setFnbMealSlotBadge(row, '');
                    }
                };
                const syncFnbSelectionAfterMealSlotChanged = (row, previousStartValue, nextStartValue) => {
                    if (!row || String(rowType(row) || '') !== 'fnb') return;
                    const previousSlot = resolveMealSlotFromTimeValue(previousStartValue || '');
                    const nextSlot = resolveMealSlotFromTimeValue(nextStartValue || '');
                    if (!previousSlot || !nextSlot || previousSlot === nextSlot) return;
                    const { select, input, dropdown } = getFnbElements(row);
                    if (dropdown) {
                        dropdown.classList.add('hidden');
                        dropdown.innerHTML = '';
                    }
                    applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                    const selectedOption = select?.selectedOptions?.[0] || null;
                    const hasSelection = String(select?.value || '').trim() !== '';
                    if (!hasSelection) {
                        setFnbNotice(row, 'Meal slot changed. Please review the available F&B options.', 'info');
                        return;
                    }
                    if (selectedOption && !isFnbOptionAllowedForMealSlot(selectedOption, nextSlot)) {
                        setFnbNotice(row, 'Meal slot changed. Selected F&B is kept, but please review its meal-slot compatibility.', 'info');
                        return;
                    }
                    setFnbNotice(row, '', 'info');
                };
                const upsertFnbOption = (select, fnbItem, preserveSelection = true) => {
                    if (!select || !fnbItem) return null;
                    const fnbId = String(fnbItem.id ?? '').trim();
                    if (fnbId === '') return null;
                    let option = [...select.options].find((candidate) => String(candidate.value) === fnbId) || null;
                    if (!option) {
                        option = document.createElement('option');
                        option.value = fnbId;
                        select.appendChild(option);
                    }
                    option.textContent = String(fnbItem.label || fnbItem.name || '').trim();
                    option.dataset.duration = String(Math.max(1, parseInt(String(fnbItem.duration_minutes || '60'), 10) || 60));
                    option.dataset.destination = String(fnbItem.destination || '');
                    option.dataset.location = String(fnbItem.location || '');
                    option.dataset.city = String(fnbItem.city || '');
                    option.dataset.province = String(fnbItem.province || '');
                    option.dataset.latitude = String(fnbItem.latitude ?? '');
                    option.dataset.longitude = String(fnbItem.longitude ?? '');
                    const fnbMealTokens = Array.isArray(fnbItem.meal_period_tokens)
                        ? fnbItem.meal_period_tokens
                        : normalizeMealPeriodTokens(String(fnbItem.meal_period || ''));
                    option.dataset.mealPeriod = fnbMealTokens.join(',');
                    if (preserveSelection) {
                        select.value = fnbId;
                    }
                    return option;
                };
                const syncFnbInputFromSelect = (row) => {
                    const { input, select } = getFnbElements(row);
                    if (!input || !select) return;
                    const selectedOption = select.selectedOptions?.[0] || null;
                    const selectedValue = String(select.value || '').trim();
                    if (selectedValue === '' || !selectedOption) {
                        input.value = '';
                        return;
                    }
                    input.value = String(selectedOption.textContent || '').trim();
                };
                const readFnbSuggestionItems = (row) => {
                    try {
                        const parsed = JSON.parse(String(row?.dataset?.fnbSuggestionItems || '[]'));
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (_) {
                        return [];
                    }
                };
                const hideFnbDropdown = (row) => {
                    const { dropdown } = getFnbElements(row);
                    if (!dropdown) return;
                    dropdown.classList.add('hidden');
                    dropdown.innerHTML = '';
                    delete row.dataset.fnbActiveIndex;
                };
                const setFnbDropdownActiveItem = (row, index) => {
                    const { dropdown } = getFnbElements(row);
                    if (!dropdown) return;
                    const options = [...dropdown.querySelectorAll('[data-fnb-option]')];
                    if (!options.length) {
                        delete row.dataset.fnbActiveIndex;
                        return;
                    }
                    let safeIndex = Number.isFinite(index) ? index : -1;
                    if (safeIndex < 0) safeIndex = options.length - 1;
                    if (safeIndex >= options.length) safeIndex = 0;
                    row.dataset.fnbActiveIndex = String(safeIndex);
                    options.forEach((option, optionIndex) => {
                        const isActive = optionIndex === safeIndex;
                        option.classList.toggle('bg-blue-50', isActive);
                        option.classList.toggle('dark:bg-blue-900/30', isActive);
                        option.classList.toggle('text-blue-700', isActive);
                        option.classList.toggle('dark:text-blue-200', isActive);
                    });
                };
                const fetchFnbSuggestions = async (keyword, region = '', mealSlot = '') => {
                    const trimmed = String(keyword || '').trim();
                    const trimmedRegion = String(region || '').trim();
                    const normalizedMealSlot = normalizeMealPeriodToken(mealSlot || '');
                    const destinationKeyword = String(itineraryDestinationInput?.value || '').trim();
                    const params = new URLSearchParams({
                        q: trimmed,
                        destination: destinationKeyword,
                        region: trimmedRegion,
                    });
                    if (mealPeriodKeys.includes(normalizedMealSlot)) {
                        params.set('meal_slot', normalizedMealSlot);
                    }
                    const response = await fetch(`${fnbSuggestionEndpoint}?${params.toString()}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                        },
                    });
                    if (!response.ok) {
                        throw new Error(i18n.failedFetchFnb);
                    }
                    const payload = await response.json();
                    return Array.isArray(payload?.data) ? payload.data : [];
                };
                const createFnbFromKeywordForRow = async (row, keyword) => {
                    const trimmed = String(keyword || '').trim();
                    if (trimmed === '') return null;
                    const mealSlot = getFnbMealSlotForRow(row);
                    const response = await fetch(fnbCreateEndpoint, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            name: trimmed,
                            duration_minutes: 60,
                            meal_period: mealSlot || '',
                        }),
                    });
                    if (!response.ok) {
                        let message = i18n.failedCreateFnb;
                        try {
                            const errorPayload = await response.json();
                            const nameErrors = Array.isArray(errorPayload?.errors?.name) ? errorPayload.errors.name : [];
                            const firstNameError = String(nameErrors[0] || '').trim();
                            const fallbackMessage = String(errorPayload?.message || '').trim();
                            message = firstNameError || fallbackMessage || message;
                        } catch (_) {}
                        throw new Error(message);
                    }
                    const payload = await response.json();
                    return payload?.data || null;
                };
                const renderFnbDropdown = (row, suggestions, keyword) => {
                    const { dropdown, select } = getFnbElements(row);
                    if (!dropdown || !select) return;
                    const mealSlot = getFnbMealSlotForRow(row);
                    const items = (Array.isArray(suggestions) ? suggestions : []).filter((item) => {
                        if (!mealSlot) return true;
                        const tokens = getFnbMealTokensFromItem(item);
                        if (!tokens.length) return false;
                        return tokens.includes(mealSlot);
                    });
                    const normalizedKeyword = normalizeFnbKeyword(keyword);
                    const hasExact = items.some((item) => normalizeFnbKeyword(item?.name || item?.label || '') === normalizedKeyword);
                    let html = '';
                    items.forEach((item, index) => {
                        const label = String(item?.label || item?.name || '').trim();
                        if (!label) return;
                        const tokens = getFnbMealTokensFromItem(item);
                        const badges = renderMealSlotBadgesHtml(tokens);
                        html += `
                            <button type="button" data-fnb-option="existing" data-fnb-index="${index}" data-fnb-id="${String(item.id || '')}"
                                class="flex w-full items-start justify-between gap-2 rounded-md px-2 py-1.5 text-left text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 dark:text-gray-200 dark:hover:bg-blue-900/30 dark:hover:text-blue-200">
                                <span class="min-w-0 flex-1 truncate">${escapeFnbHtml(label)}</span>
                                ${badges ? `<span class="flex shrink-0 flex-wrap justify-end gap-1">${badges}</span>` : ''}
                            </button>
                        `;
                    });
                    if (normalizedKeyword !== '' && !hasExact) {
                        const safeKeyword = escapeFnbHtml(String(keyword || '').trim());
                        html += `
                            <button type="button" data-fnb-option="create" data-fnb-keyword="${safeKeyword}"
                                class="mt-1 flex w-full items-start rounded-md border border-dashed border-emerald-300 px-2 py-1.5 text-left text-sm text-emerald-700 hover:bg-emerald-50 dark:border-emerald-700 dark:text-emerald-300 dark:hover:bg-emerald-900/20">
                                <span class="truncate">+ ${i18n.addNewFnb} "${safeKeyword}"</span>
                            </button>
                        `;
                    }
                    dropdown.innerHTML = html;
                    if (html === '') {
                        hideFnbDropdown(row);
                        return;
                    }
                    dropdown.classList.remove('hidden');
                    row.dataset.fnbSuggestionItems = JSON.stringify(items);
                    setFnbDropdownActiveItem(row, 0);
                };
                const applyFnbSelection = (row, fnbItem) => {
                    const { select, input } = getFnbElements(row);
                    if (!select || !fnbItem) return;
                    const startInput = row?.querySelector('.item-start');
                    const startInputValue = String(startInput?.value || '').trim();
                    const selectedMealSlots = Array.isArray(fnbItem?.meal_period_tokens)
                        ? fnbItem.meal_period_tokens
                        : normalizeMealPeriodTokens(String(fnbItem?.meal_period || ''));
                    const currentSlot = getFnbMealSlotForRow(row);
                    const primarySlot = selectedMealSlots.includes(currentSlot)
                        ? currentSlot
                        : String(selectedMealSlots[0] || '').toLowerCase();
                    if (startInput && startInputValue === '' && selectedMealSlots.length > 0) {
                        const defaultStartTime = mealSlotDefaultStartTimes[primarySlot] || '';
                        if (defaultStartTime !== '') {
                            startInput.value = defaultStartTime;
                            startInput.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }
                    const selectedOption = upsertFnbOption(select, fnbItem, true);
                    const fnbId = String(fnbItem.id ?? '').trim();
                    if (fnbId !== '') {
                        select.value = fnbId;
                        if (String(select.value || '').trim() !== fnbId && selectedOption) {
                            selectedOption.selected = true;
                        }
                    }
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    if (input) {
                        input.value = String(selectedOption?.textContent || fnbItem?.label || fnbItem?.name || '').trim();
                    }
                    syncFnbInputFromSelect(row);
                    applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                    hideFnbDropdown(row);
                    syncRegionFromSelectedItem(row, true);
                    recalc();
                };
                const fnbAutocompleteBoundRows = new WeakSet();
                const bindFnbAutocomplete = (row) => {
                    if (!row || fnbAutocompleteBoundRows.has(row)) return;
                    fnbAutocompleteBoundRows.add(row);
                    const { input, select, dropdown } = getFnbElements(row);
                    if (!input || !select || !dropdown) return;
                    const suggestionCache = new Map();
                    let debounceTimer = null;
                    let fetchToken = 0;
                    let creating = false;
                    syncFnbInputFromSelect(row);
                    applyFnbMealSlotFilter(row, { clearInvalidSelection: false });

                    const getFnbSearchKey = (keyword, region, mealSlot = '') => [
                        normalizeFnbKeyword(itineraryDestinationInput?.value || ''),
                        normalizeFnbKeyword(region),
                        normalizeMealPeriodToken(mealSlot || ''),
                        normalizeFnbKeyword(keyword),
                    ].join('|');
                    const renderCachedFnbSuggestions = (keyword) => {
                        const selectedRegion = String(row.querySelector('.item-region')?.value || '').trim();
                        const mealSlot = getFnbMealSlotForRow(row) || '';
                        const keywordKey = normalizeFnbKeyword(keyword);
                        const exactKey = getFnbSearchKey(keyword, selectedRegion, mealSlot);
                        let suggestions = suggestionCache.get(exactKey) || null;
                        if (!suggestions) {
                            const baseSuggestions = suggestionCache.get(getFnbSearchKey('', selectedRegion, mealSlot)) || [];
                            suggestions = keywordKey === ''
                                ? baseSuggestions
                                : baseSuggestions.filter((item) => normalizeFnbKeyword(item?.label || item?.name || '').includes(keywordKey));
                        }
                        renderFnbDropdown(row, suggestions, keyword);
                    };
                    const runSearch = async (keyword) => {
                        const token = ++fetchToken;
                        const selectedRegion = String(row.querySelector('.item-region')?.value || '').trim();
                        const mealSlot = getFnbMealSlotForRow(row) || '';
                        const searchKey = getFnbSearchKey(keyword, selectedRegion, mealSlot);
                        if (suggestionCache.has(searchKey)) {
                            renderFnbDropdown(row, suggestionCache.get(searchKey), keyword);
                        }
                        try {
                            const suggestions = await fetchFnbSuggestions(keyword, selectedRegion, mealSlot);
                            if (token !== fetchToken) return;
                            suggestionCache.set(searchKey, suggestions);
                            renderFnbDropdown(row, suggestions, keyword);
                        } catch (_) {
                            if (token === fetchToken) {
                                hideFnbDropdown(row);
                            }
                        }
                    };

                    input.addEventListener('focus', () => {
                        applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                        runSearch(input.value || '');
                    });
                    input.addEventListener('click', () => {
                        applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                        runSearch(input.value || '');
                    });
                    input.addEventListener('input', () => {
                        fetchToken += 1;
                        select.value = '';
                        setFnbNotice(row, '', 'info');
                        renderCachedFnbSuggestions(input.value || '');
                        if (debounceTimer) clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(() => runSearch(input.value || ''), 120);
                    });
                    input.addEventListener('keydown', async (event) => {
                        const options = [...dropdown.querySelectorAll('[data-fnb-option]')];
                        if (!options.length) return;
                        const currentIndex = parseInt(String(row.dataset.fnbActiveIndex || '-1'), 10);
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            setFnbDropdownActiveItem(row, currentIndex + 1);
                            return;
                        }
                        if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            setFnbDropdownActiveItem(row, currentIndex - 1);
                            return;
                        }
                        if (event.key === 'Escape') {
                            hideFnbDropdown(row);
                            return;
                        }
                        if (event.key !== 'Enter') return;
                        event.preventDefault();
                        const safeIndex = Number.isFinite(currentIndex) && currentIndex >= 0 ? currentIndex : 0;
                        const activeOption = options[safeIndex];
                        if (!activeOption) return;
                        if (activeOption.dataset.fnbOption === 'existing') {
                            const items = readFnbSuggestionItems(row);
                            const itemIndex = parseInt(String(activeOption.dataset.fnbIndex || '-1'), 10);
                            const chosen = Number.isFinite(itemIndex) && itemIndex >= 0 ? items[itemIndex] : null;
                            if (chosen) applyFnbSelection(row, chosen);
                            return;
                        }
                        if (activeOption.dataset.fnbOption === 'create' && !creating) {
                            creating = true;
                            try {
                                const created = await createFnbFromKeywordForRow(row, activeOption.dataset.fnbKeyword || input.value || '');
                                if (created) {
                                    applyFnbSelection(row, created);
                                    setFnbNotice(row, 'New F&B saved successfully.', 'success');
                                }
                            } catch (error) {
                                setFnbNotice(row, String(error?.message || 'Invalid manual format.'), 'error');
                            } finally {
                                creating = false;
                            }
                        }
                    });

                    const handleFnbDropdownPick = async (target) => {
                        if (!target) return;
                        if (target.dataset.fnbOption === 'existing') {
                            const items = readFnbSuggestionItems(row);
                            const itemIndex = parseInt(String(target.dataset.fnbIndex || '-1'), 10);
                            const chosen = Number.isFinite(itemIndex) && itemIndex >= 0 ? items[itemIndex] : null;
                            if (chosen) applyFnbSelection(row, chosen);
                            return;
                        }
                        if (target.dataset.fnbOption === 'create' && !creating) {
                            creating = true;
                            try {
                                const created = await createFnbFromKeywordForRow(row, target.dataset.fnbKeyword || input.value || '');
                                if (created) {
                                    applyFnbSelection(row, created);
                                    setFnbNotice(row, 'New F&B saved successfully.', 'success');
                                }
                            } catch (error) {
                                setFnbNotice(row, String(error?.message || 'Invalid manual format.'), 'error');
                            } finally {
                                creating = false;
                            }
                        }
                    };
                    dropdown.addEventListener('pointerdown', async (event) => {
                        const target = event.target instanceof HTMLElement
                            ? event.target.closest('[data-fnb-option]')
                            : null;
                        if (!target) return;
                        event.preventDefault();
                        event.stopPropagation();
                        await handleFnbDropdownPick(target);
                    });
                    input.addEventListener('blur', () => {
                        setTimeout(() => {
                            const currentInputValue = normalizeFnbKeyword(input.value || '');
                            if (String(select.value || '').trim() !== '') {
                                syncFnbInputFromSelect(row);
                                applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                            } else if (currentInputValue === '') {
                                select.value = '';
                                syncFnbInputFromSelect(row);
                                applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                            }
                            hideFnbDropdown(row);
                        }, 120);
                    });
                    select.addEventListener('change', () => {
                        syncFnbInputFromSelect(row);
                        applyFnbMealSlotFilter(row, { clearInvalidSelection: false });
                    });
                    row.querySelector('.item-start')?.addEventListener('change', () => {
                        applyFnbMealSlotFilter(row);
                        if (String(rowType(row) || '') === 'fnb') {
                            runSearch(input.value || '');
                        }
                    });
                };
                const toggleType = (r, t, reset = true) => {
                    const type = t === 'activity' || t === 'transfer' || t === 'fnb' || t === 'break' ? t : 'attraction';
                    r.dataset.itemType = type;
                    r.querySelector('.item-type').value = type;
                    const a = r.querySelector('.item-attraction');
                    const aWrap = r.querySelector('.item-attraction-wrap');
                    const aSearch = r.querySelector('.item-attraction-search');
                    const aDropdown = r.querySelector('.item-attraction-dropdown');
                    const b = r.querySelector('.item-activity');
                    const bWrap = r.querySelector('.item-activity-wrap');
                    const bSearch = r.querySelector('.item-activity-search');
                    const bDropdown = r.querySelector('.item-activity-dropdown');
                    const tr = r.querySelector('.item-transfer');
                    const f = r.querySelector('.item-fnb');
                    const fWrap = r.querySelector('.item-fnb-wrap');
                    const fSearch = r.querySelector('.item-fnb-search');
                    const fDropdown = r.querySelector('.item-fnb-dropdown');
                    const typeWrap = r.querySelector('.item-type-wrap');
                    const typeSelect = r.querySelector('.item-type');
                    const timeTextWrap = r.querySelector('.item-time-text');
                    const seqBadge = r.querySelector('.item-seq-badge');
                    const highlightWrap = r.querySelector('.item-highlight-wrap');
                    const regionWrap = r.querySelector('.item-region-wrap');
                    const regionSelect = r.querySelector('.item-region');
                    const breakWrap = r.querySelector('.item-break-wrap');
                    const breakDuration = r.querySelector('.item-break-duration');
                    if (type === 'activity') {
                        r.classList.remove('schedule-break-row');
                        regionWrap?.classList.remove('hidden');
                        if (regionSelect) regionSelect.disabled = false;
                        typeWrap?.classList.remove('hidden');
                        if (typeSelect) typeSelect.disabled = false;
                        timeTextWrap?.classList.remove('hidden');
                        seqBadge?.classList.remove('hidden');
                        highlightWrap?.classList.remove('hidden');
                        aWrap?.classList.add('hidden');
                        aDropdown?.classList.add('hidden');
                        bWrap?.classList.remove('hidden');
                        tr.classList.add('hidden');
                        fWrap?.classList.add('hidden');
                        fDropdown?.classList.add('hidden');
                        f.classList.add('hidden');
                        breakWrap?.classList.add('hidden');
                        if (reset) {
                            a.value = '';
                            if (aSearch) aSearch.value = '';
                            tr.value = '';
                            f.value = '';
                            if (fSearch) fSearch.value = '';
                        }
                        setAttractionNotice(r, '', 'info');
                        setFnbNotice(r, '', 'info');
                        syncActivityInputFromSelect(r);
                    } else if (type === 'transfer') {
                        r.classList.remove('schedule-break-row');
                        regionWrap?.classList.remove('hidden');
                        if (regionSelect) regionSelect.disabled = false;
                        typeWrap?.classList.remove('hidden');
                        if (typeSelect) typeSelect.disabled = false;
                        timeTextWrap?.classList.remove('hidden');
                        seqBadge?.classList.remove('hidden');
                        highlightWrap?.classList.remove('hidden');
                        aWrap?.classList.add('hidden');
                        aDropdown?.classList.add('hidden');
                        bWrap?.classList.add('hidden');
                        bDropdown?.classList.add('hidden');
                        tr.classList.remove('hidden');
                        fWrap?.classList.add('hidden');
                        fDropdown?.classList.add('hidden');
                        f.classList.add('hidden');
                        breakWrap?.classList.add('hidden');
                        if (reset) {
                            a.value = '';
                            if (aSearch) aSearch.value = '';
                            b.value = '';
                            if (bSearch) bSearch.value = '';
                            f.value = '';
                            if (fSearch) fSearch.value = '';
                        }
                        setAttractionNotice(r, '', 'info');
                        setFnbNotice(r, '', 'info');
                    } else if (type === 'fnb') {
                        r.classList.remove('schedule-break-row');
                        regionWrap?.classList.remove('hidden');
                        if (regionSelect) regionSelect.disabled = false;
                        typeWrap?.classList.remove('hidden');
                        if (typeSelect) typeSelect.disabled = false;
                        timeTextWrap?.classList.remove('hidden');
                        seqBadge?.classList.remove('hidden');
                        highlightWrap?.classList.remove('hidden');
                        aWrap?.classList.add('hidden');
                        aDropdown?.classList.add('hidden');
                        bWrap?.classList.add('hidden');
                        bDropdown?.classList.add('hidden');
                        tr.classList.add('hidden');
                        fWrap?.classList.remove('hidden');
                        f.classList.add('hidden');
                        breakWrap?.classList.add('hidden');
                        if (reset) {
                            a.value = '';
                            if (aSearch) aSearch.value = '';
                            b.value = '';
                            if (bSearch) bSearch.value = '';
                            tr.value = '';
                            if (fSearch) fSearch.value = '';
                        }
                        setAttractionNotice(r, '', 'info');
                        syncFnbInputFromSelect(r);
                        applyFnbMealSlotFilter(r, { clearInvalidSelection: false });
                    } else if (type === 'break') {
                        r.classList.add('schedule-break-row');
                        r.dataset.breakRow = '1';
                        regionWrap?.classList.add('hidden');
                        typeWrap?.classList.add('hidden');
                        if (typeSelect) typeSelect.disabled = true;
                        timeTextWrap?.classList.add('hidden');
                        seqBadge?.classList.add('hidden');
                        highlightWrap?.classList.add('hidden');
                        if (regionSelect) {
                            const section = r.closest('.day-section');
                            const rows = section ? [...section.querySelectorAll('.schedule-row')] : [];
                            const index = rows.indexOf(r);
                            let inheritedRegion = '';
                            for (let i = index - 1; i >= 0; i--) {
                                const previousRow = rows[i];
                                if (!previousRow || rowType(previousRow) === 'break') continue;
                                const previousRegion = String(previousRow.querySelector('.item-region')?.value || '').trim();
                                if (previousRegion !== '') {
                                    inheritedRegion = previousRegion;
                                    break;
                                }
                            }
                            regionSelect.value = inheritedRegion;
                            regionSelect.disabled = true;
                        }
                        aWrap?.classList.add('hidden');
                        aDropdown?.classList.add('hidden');
                        bWrap?.classList.add('hidden');
                        bDropdown?.classList.add('hidden');
                        tr.classList.add('hidden');
                        fWrap?.classList.add('hidden');
                        fDropdown?.classList.add('hidden');
                        f.classList.add('hidden');
                        breakWrap?.classList.remove('hidden');
                        if (reset) {
                            a.value = '';
                            if (aSearch) aSearch.value = '';
                            b.value = '';
                            if (bSearch) bSearch.value = '';
                            tr.value = '';
                            f.value = '';
                            if (fSearch) fSearch.value = '';
                            if (breakDuration && String(breakDuration.value || '').trim() === '') {
                                breakDuration.value = '30';
                            }
                        }
                        setAttractionNotice(r, '', 'info');
                        setFnbNotice(r, '', 'info');
                    } else {
                        r.classList.remove('schedule-break-row');
                        delete r.dataset.breakRow;
                        regionWrap?.classList.remove('hidden');
                        if (regionSelect) regionSelect.disabled = false;
                        typeWrap?.classList.remove('hidden');
                        if (typeSelect) typeSelect.disabled = false;
                        timeTextWrap?.classList.remove('hidden');
                        seqBadge?.classList.remove('hidden');
                        highlightWrap?.classList.remove('hidden');
                        aWrap?.classList.remove('hidden');
                        bWrap?.classList.add('hidden');
                        bDropdown?.classList.add('hidden');
                        tr.classList.add('hidden');
                        fWrap?.classList.add('hidden');
                        fDropdown?.classList.add('hidden');
                        f.classList.add('hidden');
                        breakWrap?.classList.add('hidden');
                        if (reset) {
                            b.value = '';
                            if (bSearch) bSearch.value = '';
                            tr.value = '';
                            f.value = '';
                            if (fSearch) fSearch.value = '';
                        }
                        syncAttractionInputFromSelect(r);
                        setFnbNotice(r, '', 'info');
                    }
                    updateScheduleRowTheme(r);
                };
                const markRegionManualState = (row, isManual) => {
                    if (!row) return;
                    row.dataset.regionManual = isManual ? '1' : '0';
                };
                const getSelectedItemRegionValue = (row) => {
                    const select = activeSelect(row);
                    if (!select) return '';
                    const option = select.selectedOptions?.[0];
                    return String(
                        option?.dataset?.city
                        || option?.dataset?.province
                        || option?.dataset?.location
                        || ''
                    ).trim();
                };
                const getSelectedItemArea = (row) => {
                    const select = activeSelect(row);
                    const option = select?.selectedOptions?.[0];
                    return {
                        city: String(option?.dataset?.city || '').trim().toLowerCase(),
                        province: String(option?.dataset?.province || '').trim().toLowerCase(),
                    };
                };
                const syncRegionFromSelectedItem = (row, force = false) => {
                    if (!row) return;
                    const regionSelect = row.querySelector('.item-region');
                    if (!regionSelect) return;
                    const regionValue = getSelectedItemRegionValue(row);
                    if (!regionValue) return;
                    const hasOption = [...regionSelect.options].some((opt) => String(opt.value) === regionValue);
                    if (!hasOption) return;
                    const isManual = row.dataset.regionManual === '1';
                    const currentRegion = String(regionSelect.value || '').trim();
                    if (!force && isManual && currentRegion !== '') return;
                    if (currentRegion !== regionValue) {
                        regionSelect.value = regionValue;
                    }
                };
                let itineraryDataLayer = null;
                let mapBusy = false;
                let renderPendingAfterMove = false;
                let hardResetInProgress = false;
                let mapRenderSeq = 0;
                let activeRouteFetchController = null;
                let activeAutoTravelFetchController = null;
                let mapSelectedDay = clampWizardDay(wizardActiveDay);
                const initItineraryMap = () => {
                    if (!mapEl || typeof L === 'undefined') return null;
                    if (itineraryMap) return itineraryMap;
                    itineraryMap = L.map(mapEl, {
                        zoomControl: true,
                        preferCanvas: false,
                        renderer: L.svg(),
                    }).setView([-2.5, 118], 4);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).addTo(itineraryMap);
                    itineraryDataLayer = L.featureGroup().addTo(itineraryMap);
                    itineraryMarkerLayer = itineraryDataLayer;
                    itineraryMap.on('zoomstart movestart', () => {
                        mapBusy = true;
                    });
                    itineraryMap.on('zoomend moveend', () => {
                        mapBusy = false;
                        if (renderPendingAfterMove) {
                            renderPendingAfterMove = false;
                            requestRenderItineraryMap();
                        }
                    });
                    setTimeout(() => {
                        if (!itineraryMap) return;
                        itineraryMap.invalidateSize();
                    }, 0);
                    return itineraryMap;
                };
                const hardResetItineraryMap = () => {
                    if (hardResetInProgress) return;
                    hardResetInProgress = true;
                    try {
                        activeRouteFetchController?.abort();
                    } catch (_) {}
                    activeRouteFetchController = null;
                    try {
                        if (itineraryMap) {
                            itineraryMap.off();
                            itineraryMap.remove();
                        }
                    } catch (_) {}
                    itineraryMap = null;
                    itineraryDataLayer = null;
                    itineraryMarkerLayer = null;
                    itineraryRouteLayers = [];
                    mapBusy = false;
                    renderPendingAfterMove = false;
                    setTimeout(() => {
                        hardResetInProgress = false;
                        requestRenderItineraryMap();
                    }, 0);
                };
                const clearItineraryMapLayers = () => {
                    if (!itineraryMap) return;
                    if (itineraryDataLayer) {
                        try {
                            itineraryDataLayer.clearLayers();
                        } catch (_) {}
                    }
                    itineraryRouteLayers = [];
                };
                const canRenderMapNow = (mapInstance) => {
                    if (!mapEl || !mapInstance) return false;
                    if (!mapEl.isConnected) return false;
                    const rect = mapEl.getBoundingClientRect();
                    if (!Number.isFinite(rect.width) || !Number.isFinite(rect.height) || rect.width < 8 || rect.height < 8) {
                        return false;
                    }
                    return true;
                };
                const isLatitudeInRange = (value) => Number.isFinite(value) && value >= -90 && value <= 90;
                const isLongitudeInRange = (value) => Number.isFinite(value) && value >= -180 && value <= 180;
                const normalizeLatLngPair = (rawLat, rawLng) => {
                    let lat = Number(rawLat);
                    let lng = Number(rawLng);
                    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
                    if (isLatitudeInRange(lat) && isLongitudeInRange(lng)) {
                        return { lat, lng };
                    }
                    // Guard for swapped coordinates (common data-entry issue).
                    if (isLatitudeInRange(lng) && isLongitudeInRange(lat)) {
                        return { lat: lng, lng: lat };
                    }
                    return null;
                };
                const isFiniteLatLng = (point) => {
                    if (!point || typeof point !== 'object') return false;
                    const normalized = normalizeLatLngPair(point.lat, point.lng);
                    return normalized !== null;
                };
                const normalizeMapPointType = (rawType) => {
                    const type = String(rawType || '').trim().toLowerCase();
                    if (type === 'activity' || type === 'transfer' || type === 'fnb' || type === 'hotel' || type === 'airport' || type === 'attraction') {
                        return type;
                    }
                    return 'attraction';
                };
                const markerTypeClass = (type) => {
                    const normalized = normalizeMapPointType(type);
                    if (normalized === 'activity') return 'itinerary-map-marker--activity';
                    if (normalized === 'transfer') return 'itinerary-map-marker--transfer';
                    if (normalized === 'fnb') return 'itinerary-map-marker--fnb';
                    if (normalized === 'hotel') return 'itinerary-map-marker--hotel';
                    if (normalized === 'airport') return 'itinerary-map-marker--airport';
                    return 'itinerary-map-marker--attraction';
                };
                const markerTypeIcon = (type) => {
                    const normalized = normalizeMapPointType(type);
                    if (normalized === 'activity') return 'fa-solid fa-person-hiking';
                    if (normalized === 'transfer') return 'fa-solid fa-ship';
                    if (normalized === 'fnb') return 'fa-solid fa-utensils';
                    if (normalized === 'hotel') return 'fa-solid fa-bed';
                    if (normalized === 'airport') return 'fa-solid fa-plane';
                    return 'fa-solid fa-location-dot';
                };
                const markerByTypeWithOrder = (type, order) => L.divIcon({
                    className: '',
                    html: `<span class="itinerary-map-marker ${markerTypeClass(type)}"><i class="${markerTypeIcon(type)}"></i><span class="itinerary-map-marker-number">${order}</span></span>`,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                });
                const parseOptionPoint = (option, typeHint = null) => {
                    if (!option) return null;
                    const normalized = normalizeLatLngPair(
                        parseFloat(option.dataset.latitude || ''),
                        parseFloat(option.dataset.longitude || ''),
                    );
                    if (!normalized) return null;
                    return {
                        lat: normalized.lat,
                        lng: normalized.lng,
                        name: String(option.textContent || '').trim() || '-',
                        type: normalizeMapPointType(typeHint || option.dataset.pointType || ''),
                    };
                };
                const parseAreaPoint = (areaSelect, fallbackLabel = '-') => {
                    if (!areaSelect) return null;
                    const option = areaSelect.selectedOptions?.[0] || null;
                    if (!option || String(option.value || '').trim() === '') return null;
                    const normalized = normalizeLatLngPair(
                        parseFloat(option.dataset.latitude || ''),
                        parseFloat(option.dataset.longitude || ''),
                    );
                    if (!normalized) return null;
                    const label = String(option.textContent || '').trim();
                    return {
                        lat: normalized.lat,
                        lng: normalized.lng,
                        name: label !== '' ? label : fallbackLabel,
                        type: 'hotel',
                    };
                };
                const parseTransferRouteCoords = (option) => {
                    if (!option) return null;
                    const raw = String(option.dataset.routeGeojson || '').trim();
                    const decodeHtmlEntities = (value) => {
                        const source = String(value || '');
                        if (!source || !/[&][a-z#0-9]+;/i.test(source)) return source;
                        const textarea = document.createElement('textarea');
                        textarea.innerHTML = source;
                        return textarea.value || source;
                    };
                    const rawDecoded = decodeHtmlEntities(raw);
                    let coordinates = [];
                    const extractLineCoordinates = (value) => {
                        if (!value) return [];
                        if (Array.isArray(value)) {
                            if (value.length && Array.isArray(value[0])) return value;
                            return [];
                        }
                        if (typeof value === 'string') {
                            const trimmed = value.trim();
                            if (!trimmed) return [];
                            try {
                                return extractLineCoordinates(JSON.parse(trimmed));
                            } catch (_) {
                                return [];
                            }
                        }
                        if (typeof value !== 'object') return [];
                        if (value.type === 'LineString' && Array.isArray(value.coordinates)) {
                            return value.coordinates;
                        }
                        if (value.type === 'LineString' && typeof value.coordinates === 'string') {
                            try {
                                const parsedCoordinates = JSON.parse(value.coordinates);
                                return Array.isArray(parsedCoordinates) ? parsedCoordinates : [];
                            } catch (_) {
                                return [];
                            }
                        }
                        if (value.type === 'Feature' && value.geometry) {
                            return extractLineCoordinates(value.geometry);
                        }
                        if (value.type === 'FeatureCollection' && Array.isArray(value.features)) {
                            for (const feature of value.features) {
                                const found = extractLineCoordinates(feature);
                                if (Array.isArray(found) && found.length >= 2) return found;
                            }
                        }
                        return [];
                    };
                    if (rawDecoded !== '' && rawDecoded !== 'null') {
                        try {
                            coordinates = extractLineCoordinates(JSON.parse(rawDecoded));
                        } catch (_) {
                            coordinates = extractLineCoordinates(rawDecoded);
                        }
                    }
                    const routePoints = [];
                    coordinates.forEach((coord) => {
                        if (!Array.isArray(coord) || coord.length < 2) return;
                        const normalized = normalizeLatLngPair(Number(coord[1]), Number(coord[0]));
                        if (!normalized) return;
                        routePoints.push(normalized);
                    });
                    if (routePoints.length < 2) return null;
                    return routePoints;
                };
                const toLeafletLatLng = (rawLat, rawLng) => {
                    const normalized = normalizeLatLngPair(rawLat, rawLng);
                    if (!normalized) return null;
                    try {
                        const latLng = L.latLng(normalized.lat, normalized.lng);
                        if (!Number.isFinite(latLng.lat) || !Number.isFinite(latLng.lng)) return null;
                        return latLng;
                    } catch (_) {
                        return null;
                    }
                };
                const closestPointOnRoute = (routeCoords, targetLatLng) => {
                    if (!Array.isArray(routeCoords) || routeCoords.length === 0 || !targetLatLng) return null;
                    let best = null;
                    let bestDistance = Number.POSITIVE_INFINITY;
                    routeCoords.forEach((coord) => {
                        if (!coord || !Number.isFinite(coord.lat) || !Number.isFinite(coord.lng)) return;
                        const dLat = coord.lat - targetLatLng.lat;
                        const dLng = coord.lng - targetLatLng.lng;
                        const distanceSq = (dLat * dLat) + (dLng * dLng);
                        if (distanceSq < bestDistance) {
                            bestDistance = distanceSq;
                            best = coord;
                        }
                    });
                    return best;
                };
                const orientSegmentCoords = (segmentCoords, fromPoint, toPoint) => {
                    if (!Array.isArray(segmentCoords) || segmentCoords.length < 2 || !fromPoint || !toPoint) {
                        return Array.isArray(segmentCoords) ? segmentCoords : [];
                    }
                    const first = segmentCoords[0];
                    const last = segmentCoords[segmentCoords.length - 1];
                    if (!first || !last) return segmentCoords;
                    const distanceSq = (a, b) => {
                        const dLat = Number(a.lat) - Number(b.lat);
                        const dLng = Number(a.lng) - Number(b.lng);
                        return (dLat * dLat) + (dLng * dLng);
                    };
                    const normalScore = distanceSq(first, fromPoint) + distanceSq(last, toPoint);
                    const reversedScore = distanceSq(last, fromPoint) + distanceSq(first, toPoint);
                    if (reversedScore + 1e-12 < normalScore) {
                        return segmentCoords.slice().reverse();
                    }
                    return segmentCoords;
                };
                const routeDurationCache = new Map();
                const roundUpTravelMinutesToStep = (minutes, step = 30) => {
                    const safeStep = Number.isFinite(step) && step > 0 ? step : 30;
                    const safeMinutes = Number.isFinite(minutes) ? Math.max(0, minutes) : 0;
                    if (safeMinutes <= 0) return 0;
                    return Math.ceil(safeMinutes / safeStep) * safeStep;
                };
                const buildRouteDurationCacheKey = (latLngPoints) => {
                    if (!Array.isArray(latLngPoints) || latLngPoints.length < 2) return '';
                    const first = latLngPoints[0];
                    const second = latLngPoints[1];
                    if (!first || !second) return '';
                    return [
                        Number(first.lat).toFixed(6),
                        Number(first.lng).toFixed(6),
                        Number(second.lat).toFixed(6),
                        Number(second.lng).toFixed(6),
                    ].join('|');
                };
                const fetchRoadRouteData = async (latLngPoints, signal) => {
                    if (!Array.isArray(latLngPoints) || latLngPoints.length < 2) return null;
                    const cacheKey = buildRouteDurationCacheKey(latLngPoints);
                    if (cacheKey && routeDurationCache.has(cacheKey)) {
                        const cached = routeDurationCache.get(cacheKey);
                        if (cached) {
                            return {
                                routePoints: Array.isArray(cached.routePoints) ? cached.routePoints.slice() : null,
                                durationMinutes: Number.isFinite(cached.durationMinutes) ? cached.durationMinutes : null,
                            };
                        }
                    }
                    const coordinateString = latLngPoints
                        .map((point) => `${point.lng},${point.lat}`)
                        .join(';');
                    const endpoint =
                        `https://router.project-osrm.org/route/v1/driving/${coordinateString}?overview=full&geometries=geojson`;
                    const response = await fetch(endpoint, {
                        method: 'GET',
                        headers: {
                            Accept: 'application/json',
                        },
                        signal,
                    });
                    if (!response.ok) return null;
                    const payload = await response.json();
                    const primaryRoute = payload?.routes?.[0];
                    const coordinates = primaryRoute?.geometry?.coordinates;
                    if (!Array.isArray(coordinates) || coordinates.length < 2) return null;
                    const routePoints = [];
                    coordinates.forEach((coord) => {
                        if (!Array.isArray(coord) || coord.length < 2) return;
                        const latLng = toLeafletLatLng(coord[1], coord[0]);
                        if (latLng) routePoints.push(latLng);
                    });
                    if (routePoints.length < 2) return null;
                    const durationSeconds = Number(primaryRoute?.duration ?? Number.NaN);
                    const durationMinutes = Number.isFinite(durationSeconds)
                        ? roundUpTravelMinutesToStep(durationSeconds / 60, 30)
                        : null;
                    const routeData = {
                        routePoints,
                        durationMinutes,
                    };
                    if (cacheKey) {
                        routeDurationCache.set(cacheKey, routeData);
                    }
                    return routeData;
                };
                const fetchRoadRouteGeometry = async (latLngPoints, signal) => {
                    const routeData = await fetchRoadRouteData(latLngPoints, signal);
                    return Array.isArray(routeData?.routePoints) ? routeData.routePoints : null;
                };
                const getDayEndPoint = (day) => {
                    const section = daySections.querySelector(`.day-section[data-day="${day}"]`);
                    if (!section) return null;
                    const endType = normalizePointType(section.querySelector('.day-end-point-type')?.value || '');
                    if (endType !== 'airport' && endType !== 'hotel') return null;
                    const endBookingMode = String(section.querySelector('.day-end-booking-mode')?.value || 'arranged');
                    if (endType === 'hotel' && isSelfBookedHotelMode(endBookingMode)) {
                        const areaPoint = parseAreaPoint(section.querySelector('.day-end-point-area'), i18n.selfBookedHotel);
                        if (areaPoint) return areaPoint;
                    }
                    return parseOptionPoint(section.querySelector('.day-end-point-item')?.selectedOptions?.[0] || null, endType);
                };
                const collectDayRoutePoints = (day) => {
                    const section = daySections.querySelector(`.day-section[data-day="${day}"]`);
                    if (!section) return [];
                    const points = [];
                    const startType = normalizePointType(section.querySelector('.day-start-point-type')?.value || '');
                    const startBookingMode = String(section.querySelector('.day-start-booking-mode')?.value || 'arranged');
                    let startPoint = null;
                    if (startType === 'previous_day_end' && day > 1) {
                        startPoint = getDayEndPoint(day - 1);
                    } else if (startType === 'hotel' && isSelfBookedHotelMode(startBookingMode)) {
                        startPoint = parseAreaPoint(section.querySelector('.day-start-point-area'), i18n.selfBookedHotel);
                    } else {
                        const startOpt = section.querySelector('.day-start-point-item')?.selectedOptions?.[0] || null;
                        startPoint = parseOptionPoint(startOpt, startType);
                    }
                    if ((startType === 'airport' || startType === 'hotel') && startPoint) {
                        points.push({
                            day,
                            role: 'start',
                            mapOrder: 0,
                            type: startPoint.type || normalizeMapPointType(startType),
                            lat: startPoint.lat,
                            lng: startPoint.lng,
                            name: startPoint.name,
                            travelMinutes: Math.max(0, parseInt(section.querySelector('.day-start-travel')?.value || '0', 10) || 0),
                            travelInputEl: section.querySelector('.day-start-travel') || null,
                        });
                    } else if (startType === 'previous_day_end' && startPoint) {
                        points.push({
                            day,
                            role: 'start',
                            mapOrder: 0,
                            type: startPoint.type || 'hotel',
                            lat: startPoint.lat,
                            lng: startPoint.lng,
                            name: startPoint.name,
                            travelMinutes: Math.max(0, parseInt(section.querySelector('.day-start-travel')?.value || '0', 10) || 0),
                            travelInputEl: section.querySelector('.day-start-travel') || null,
                        });
                    }
                    const rows = [...section.querySelectorAll('.schedule-row')];
                    rows.forEach((row) => {
                        if (!selected(row)) return;
                        if (isBreakRow(row)) return;
                        const selection = getRowSelection(row);
                        const option = selection.option;
                        if (selection.type === 'transfer' && option) {
                            let departure = normalizeLatLngPair(
                                parseFloat(option.dataset.departureLatitude || ''),
                                parseFloat(option.dataset.departureLongitude || ''),
                            );
                            let arrival = normalizeLatLngPair(
                                parseFloat(option.dataset.arrivalLatitude || ''),
                                parseFloat(option.dataset.arrivalLongitude || ''),
                            );
                            const order = Number(row.querySelector('.item-order')?.value || '0');
                            const safeOrder = Number.isFinite(order) && order > 0 ? order : 9999;
                            const transferId = String(option.value || '').trim() || String(safeOrder);
                            const transferPairKey = `transfer-${transferId}-day-${day}-order-${safeOrder}`;
                            const routeToNextCoords = parseTransferRouteCoords(option);
                            if (Array.isArray(routeToNextCoords) && routeToNextCoords.length >= 2) {
                                if (!departure) departure = routeToNextCoords[0];
                                if (!arrival) arrival = routeToNextCoords[routeToNextCoords.length - 1];
                            }
                            if (departure) {
                                points.push({
                                    day,
                                    role: 'schedule',
                                    order: safeOrder,
                                    mapOrder: (safeOrder * 10),
                                    type: 'transfer',
                                    lat: departure.lat,
                                    lng: departure.lng,
                                    name: `${String(option.textContent || '').trim()} (Departure)`,
                                    travelMinutes: 0,
                                    travelInputEl: null,
                                    routeToNextCoords,
                                    transferRole: 'departure',
                                    transferPairKey,
                                });
                            }
                            if (arrival) {
                                points.push({
                                    day,
                                    role: 'schedule',
                                    order: safeOrder + 0.01,
                                    mapOrder: (safeOrder * 10) + 1,
                                    type: 'transfer',
                                    lat: arrival.lat,
                                    lng: arrival.lng,
                                    name: `${String(option.textContent || '').trim()} (Arrival)`,
                                    travelMinutes: Math.max(0, parseInt(row.querySelector('.item-travel')?.value || '0', 10) || 0),
                                    travelInputEl: row.querySelector('.item-travel') || null,
                                    transferRole: 'arrival',
                                    transferPairKey,
                                });
                            }
                            return;
                        }
                        const point = parseOptionPoint(option, selection.type);
                        if (!point) return;
                        const order = Number(row.querySelector('.item-order')?.value || '0');
                        const safeOrder = Number.isFinite(order) && order > 0 ? order : 9999;
                        points.push({
                            day,
                            role: 'schedule',
                            order: safeOrder,
                            mapOrder: safeOrder * 10,
                            type: selection.type,
                            lat: point.lat,
                            lng: point.lng,
                            name: point.name,
                            travelMinutes: Math.max(0, parseInt(row.querySelector('.item-travel')?.value || '0', 10) || 0),
                            travelInputEl: row.querySelector('.item-travel') || null,
                        });
                    });
                    points.sort((a, b) => {
                        const aOrder = Number(a.mapOrder ?? (a.order || 0));
                        const bOrder = Number(b.mapOrder ?? (b.order || 0));
                        if (aOrder !== bOrder) return aOrder - bOrder;
                        const aRank = a.role === 'start' ? 0 : (a.role === 'schedule' ? 1 : 2);
                        const bRank = b.role === 'start' ? 0 : (b.role === 'schedule' ? 1 : 2);
                        if (aRank !== bRank) return aRank - bRank;
                        return Number(a.order || 0) - Number(b.order || 0);
                    });
                    const endType = normalizePointType(section.querySelector('.day-end-point-type')?.value || '');
                    const endBookingMode = String(section.querySelector('.day-end-booking-mode')?.value || 'arranged');
                    const endPoint = (endType === 'hotel' && isSelfBookedHotelMode(endBookingMode))
                        ? parseAreaPoint(section.querySelector('.day-end-point-area'), i18n.selfBookedHotel)
                        : parseOptionPoint(section.querySelector('.day-end-point-item')?.selectedOptions?.[0] || null, endType);
                    if ((endType === 'airport' || endType === 'hotel') && endPoint) {
                        points.push({
                            day,
                            role: 'end',
                            mapOrder: 9999999,
                            type: endPoint.type || normalizeMapPointType(endType),
                            lat: endPoint.lat,
                            lng: endPoint.lng,
                            name: endPoint.name,
                            travelMinutes: 0,
                            travelInputEl: null,
                        });
                    }
                    return points;
                };
                const syncTravelConnectorInputsFromHidden = (section) => {
                    if (!section) return;
                    const rows = [...section.querySelectorAll('.day-items .schedule-row')]
                        .filter((row) =>
                            !row.classList.contains('schedule-row-template') &&
                            !row.classList.contains('hidden')
                        );
                    rows.forEach((row) => {
                        if (isBreakRow(row)) return;
                        const hiddenTravel = row.querySelector('.item-travel');
                        if (!hiddenTravel) return;
                        const connectorInput = row.nextElementSibling?.classList?.contains('travel-connector')
                            ? row.nextElementSibling.querySelector('.travel-connector-input')
                            : null;
                        if (!connectorInput || document.activeElement === connectorInput) return;
                        connectorInput.value = hiddenTravel.value || '';
                    });
                };
                const autoFillDayTravelMinutesFromMap = async (section, signal) => {
                    if (!section) return false;
                    const day = Number(section.dataset.day || '0');
                    if (!Number.isFinite(day) || day <= 0) return false;
                    const dayRoutePoints = collectDayRoutePoints(day).filter(isFiniteLatLng);
                    if (dayRoutePoints.length < 2) return false;
                    let hasChanges = false;
                    for (let i = 0; i < dayRoutePoints.length - 1; i++) {
                        const from = dayRoutePoints[i];
                        const to = dayRoutePoints[i + 1];
                        const targetInput = from?.travelInputEl;
                        if (!(targetInput instanceof HTMLInputElement)) continue;
                        if (document.activeElement === targetInput) continue;
                        if (String(targetInput.dataset.travelManual || '') === '1') continue;
                        const fromLatLng = toLeafletLatLng(from.lat, from.lng);
                        const toLatLng = toLeafletLatLng(to.lat, to.lng);
                        if (!fromLatLng || !toLatLng) continue;
                        try {
                            const routeData = await fetchRoadRouteData([fromLatLng, toLatLng], signal);
                            const minutes = Number(routeData?.durationMinutes ?? Number.NaN);
                            if (!Number.isFinite(minutes)) continue;
                            const normalizedValue = String(Math.max(0, Math.round(minutes)));
                            if (String(targetInput.value || '').trim() !== normalizedValue) {
                                targetInput.value = normalizedValue;
                                hasChanges = true;
                            }
                        } catch (fetchError) {
                            if (fetchError?.name === 'AbortError') {
                                throw fetchError;
                            }
                            console.warn('Auto travel-time route fetch failed.', fetchError);
                        }
                    }
                    if (hasChanges) {
                        syncTravelConnectorInputsFromHidden(section);
                        syncConnectorWarningStatesForSection(section);
                    }
                    return hasChanges;
                };
                const autoFillAllTravelMinutesFromMap = async () => {
                    const sections = [...daySections.querySelectorAll('.day-section')]
                        .sort((a, b) => Number(a.dataset.day || 0) - Number(b.dataset.day || 0));
                    if (!sections.length) return false;
                    try {
                        activeAutoTravelFetchController?.abort();
                    } catch (_) {}
                    activeAutoTravelFetchController = typeof AbortController !== 'undefined'
                        ? new AbortController()
                        : null;
                    const signal = activeAutoTravelFetchController?.signal;
                    let changed = false;
                    for (const section of sections) {
                        const sectionChanged = await autoFillDayTravelMinutesFromMap(section, signal);
                        changed = changed || sectionChanged;
                    }
                    return changed;
                };
                const refreshMapDayOptions = () => {
                    const totalDays = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                    mapSelectedDay = Math.max(1, Math.min(totalDays, clampWizardDay(wizardActiveDay)));
                    if (mapDayTabsEl) {
                        mapDayTabsEl.innerHTML = '';
                    }
                };
                const renderMapLegend = (dayList) => {
                    if (!mapLegendEl) return;
                    if (!Array.isArray(dayList) || dayList.length === 0) {
                        mapLegendEl.innerHTML = `<span class="text-[11px] text-gray-500 dark:text-gray-400">${@json(__('No day route selected.'))}</span>`;
                        return;
                    }
                    let html = '';
                    dayList.forEach((day) => {
                        const color = routePalette[(Number(day) - 1) % routePalette.length];
                        html += `
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white/90 px-2 py-0.5 dark:border-gray-700 dark:bg-gray-800/80">
                                <span class="inline-block h-2.5 w-2.5 rounded-full" style="background:${color}"></span>
                                <span>${i18n.dayLabelPattern.replace(':day', String(day))}</span>
                            </span>
                        `;
                    });
                    mapLegendEl.innerHTML = html;
                };
                const renderItineraryMap = async () => {
                    const map = initItineraryMap();
                    if (!map || !itineraryDataLayer) return;
                    if (!canRenderMapNow(map)) {
                        renderPendingAfterMove = true;
                        return;
                    }
                    if (mapBusy) {
                        renderPendingAfterMove = true;
                        return;
                    }
                    try {
                        const renderSeq = ++mapRenderSeq;
                        try {
                            activeRouteFetchController?.abort();
                        } catch (_) {}
                        activeRouteFetchController = typeof AbortController !== 'undefined' ? new AbortController() :
                            null;
                        const routeSignal = activeRouteFetchController?.signal;
                        map.invalidateSize(false);
                        refreshMapDayOptions();
                        clearItineraryMapLayers();
                        const totalDays = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                        const dayFilter = mapSelectedDay !== null && mapSelectedDay >= 1 && mapSelectedDay <= totalDays ?
                            mapSelectedDay : null;
                        const dayList = dayFilter ? [dayFilter] : Array.from({ length: totalDays }, (_, idx) => idx + 1);
                        renderMapLegend(dayList);
                        const groupedRoutes = dayList.map((day) => ({
                            day,
                            points: collectDayRoutePoints(day).filter(isFiniteLatLng),
                        })).filter((entry) => entry.points.length > 0);
                        if (!groupedRoutes.length) {
                            map.setView([-2.5, 118], 4);
                            return;
                        }
                        const bounds = [];
                        let markerIndex = 1;
                        for (const {
                                day,
                                points
                            }
                            of groupedRoutes) {
                            if (renderSeq !== mapRenderSeq) return;
                            const safePoints = points.filter(isFiniteLatLng);
                            if (!safePoints.length) continue;
                            safePoints.forEach((point) => {
                                const latLng = toLeafletLatLng(point.lat, point.lng);
                                if (!latLng) return;
                                bounds.push([latLng.lat, latLng.lng]);
                                const markerType = normalizeMapPointType(point.type || (point.role === 'end' || point.role === 'start' ? 'hotel' : 'attraction'));
                                const marker = L.marker(latLng, {
                                    icon: markerByTypeWithOrder(markerType, markerIndex),
                                }).addTo(itineraryDataLayer);
                                marker.bindPopup(`#${markerIndex} | ${i18n.dayLabelPattern.replace(':day', String(day))} | ${markerType.toUpperCase()} | ${point.name}`);
                                markerIndex += 1;
                            });
                            for (let i = 0; i < safePoints.length - 1; i++) {
                                const from = safePoints[i];
                                const to = safePoints[i + 1];
                                if (!isFiniteLatLng(from) || !isFiniteLatLng(to)) continue;
                                const fromLatLng = toLeafletLatLng(from.lat, from.lng);
                                const toLatLng = toLeafletLatLng(to.lat, to.lng);
                                if (!fromLatLng || !toLatLng) continue;
                                let segmentCoords = [fromLatLng, toLatLng];
                                const isTransferSegment =
                                    normalizeMapPointType(from.type) === 'transfer' &&
                                    normalizeMapPointType(to.type) === 'transfer';
                                const isMatchingTransferPair =
                                    isTransferSegment &&
                                    String(from.transferRole || '') === 'departure' &&
                                    String(to.transferRole || '') === 'arrival' &&
                                    String(from.transferPairKey || '') !== '' &&
                                    String(from.transferPairKey || '') === String(to.transferPairKey || '');
                                if (isMatchingTransferPair && Array.isArray(from.routeToNextCoords) && from.routeToNextCoords.length >= 2) {
                                    const customCoords = from.routeToNextCoords
                                        .map((coord) => toLeafletLatLng(coord.lat, coord.lng))
                                        .filter((coord) => coord && Number.isFinite(coord.lat) && Number.isFinite(coord.lng));
                                    if (customCoords.length >= 2) {
                                        segmentCoords = orientSegmentCoords(customCoords, fromLatLng, toLatLng);
                                    }
                                } else if (isMatchingTransferPair) {
                                    continue;
                                } else {
                                    try {
                                        const roadRoute = await fetchRoadRouteGeometry([fromLatLng, toLatLng], routeSignal);
                                        if (renderSeq !== mapRenderSeq) return;
                                        if (Array.isArray(roadRoute) && roadRoute.length >= 2) {
                                            segmentCoords = orientSegmentCoords(roadRoute, fromLatLng, toLatLng);
                                        }
                                    } catch (fetchError) {
                                        if (renderSeq !== mapRenderSeq) return;
                                        if (fetchError?.name !== 'AbortError') {
                                            console.warn('Road route fetch failed, fallback to straight segment.', fetchError);
                                        }
                                    }
                                }
                                const route = L.polyline(segmentCoords, {
                                    color: routePalette[(Number(day) - 1) % routePalette.length],
                                    weight: 4,
                                    opacity: 0.95,
                                    interactive: false,
                                    bubblingMouseEvents: false,
                                }).addTo(itineraryDataLayer);
                                itineraryRouteLayers.push(route);
                                const minutes = Math.max(0, Number(from.travelMinutes || 0));
                                if (minutes <= 0) continue;
                                const normFrom = normalizeLatLngPair(from.lat, from.lng);
                                const normTo = normalizeLatLngPair(to.lat, to.lng);
                                if (!normFrom || !normTo) continue;
                                const midLat = (normFrom.lat + normTo.lat) / 2;
                                const midLng = (normFrom.lng + normTo.lng) / 2;
                                const midLatLng = toLeafletLatLng(midLat, midLng);
                                if (!midLatLng) continue;
                                const badgeLatLng = closestPointOnRoute(segmentCoords, midLatLng) || midLatLng;
                                const badge = L.tooltip({
                                    permanent: true,
                                    direction: 'top',
                                    className: 'itinerary-map-travel-badge',
                                    offset: [0, -6],
                                    interactive: false,
                                })
                                    .setLatLng(badgeLatLng)
                                    .setContent(`${minutes}m`)
                                    .addTo(itineraryDataLayer);
                                itineraryRouteLayers.push(badge);
                            }
                        }
                        const validBounds = bounds
                            .filter((coord) =>
                                Array.isArray(coord) &&
                                normalizeLatLngPair(coord[0], coord[1]) !== null
                            );
                        if (validBounds.length === 0) {
                            map.setView([-2.5, 118], 4);
                            return;
                        }
                        if (validBounds.length === 1) {
                            map.setView(validBounds[0], 13);
                        } else {
                            map.fitBounds(validBounds, { padding: [24, 24] });
                        }
                    } catch (error) {
                        if (error?.name !== 'AbortError') {
                            console.error('Failed to render itinerary map:', error);
                        }
                        setTimeout(() => {
                            hardResetItineraryMap();
                        }, 0);
                    }
                };
                let renderQueued = false;
                const requestRenderItineraryMap = () => {
                    if (renderQueued) return;
                    renderQueued = true;
                    const runner = () => {
                        renderQueued = false;
                        renderItineraryMap();
                    };
                    if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
                        window.requestAnimationFrame(runner);
                    } else {
                        setTimeout(runner, 0);
                    }
                };
                const setConnectorWarningState = (inputEl, warningEl, message = i18n.connectorEstimateHint) => {
                    if (!(inputEl instanceof HTMLElement) || !(warningEl instanceof HTMLElement)) return;
                    const rawValue = String(inputEl.value || '').trim();
                    const hasValue = rawValue !== '';
                    warningEl.textContent = message;
                    warningEl.classList.toggle('hidden', hasValue);
                    inputEl.classList.toggle('bg-amber-50', !hasValue);
                    inputEl.classList.toggle('border-amber-400', !hasValue);
                    inputEl.classList.toggle('text-amber-900', !hasValue);
                    inputEl.classList.toggle('placeholder-amber-500', !hasValue);
                };
                const setTravelManualState = (inputEl, isManual) => {
                    if (!(inputEl instanceof HTMLInputElement)) return;
                    if (isManual) {
                        inputEl.dataset.travelManual = '1';
                    } else {
                        delete inputEl.dataset.travelManual;
                    }
                };
                const primeTravelManualState = (inputEl) => {
                    if (!(inputEl instanceof HTMLInputElement)) return;
                    if (String(inputEl.dataset.travelManual || '') === '1') return;
                    setTravelManualState(inputEl, String(inputEl.value || '').trim() !== '');
                };
                const primeTravelManualStateForSection = (section) => {
                    if (!section) return;
                    primeTravelManualState(section.querySelector('.day-start-travel'));
                    section.querySelectorAll('.item-travel').forEach((inputEl) => {
                        primeTravelManualState(inputEl);
                    });
                };
                const syncConnectorWarningStatesForSection = (section) => {
                    if (!section) return;
                    const startInput = section.querySelector('.day-start-travel');
                    const startWarning = section.querySelector('.day-start-travel-warning');
                    if (startInput && startWarning) {
                        setConnectorWarningState(startInput, startWarning);
                    }
                    section.querySelectorAll('.travel-connector').forEach((connector) => {
                        const visibleInput = connector.querySelector('.travel-connector-input');
                        const warning = connector.querySelector('.travel-connector-warning');
                        if (visibleInput && warning) {
                            setConnectorWarningState(visibleInput, warning);
                        }
                    });
                };
                const rebuildTravelConnectors = (sec) => {
                    const container = sec.querySelector('.day-items');
                    if (!container) return;
                    container.querySelectorAll('.travel-connector').forEach((el) => el.remove());
                    const rows = [...container.querySelectorAll('.schedule-row')]
                        .filter((row) =>
                            !row.classList.contains('schedule-row-template') &&
                            !row.classList.contains('hidden')
                        );
                    rows.forEach((row, index) => {
                        if (isBreakRow(row)) {
                            return;
                        }
                        const hiddenTravel = row.querySelector('.item-travel');
                        if (!hiddenTravel) return;
                        const nextRow = rows[index + 1] || null;
                        const isLast = index === rows.length - 1;
                        const connector = document.createElement('div');
                connector.className = 'travel-connector mt-2 w-full';
                connector.innerHTML = `
                <div class="flex flex-wrap items-center gap-2 md:flex-nowrap">
                    <div class="input-with-left-affix w-full md:w-1/2">
                        <span class="input-left-affix">
                            <svg viewBox="0 0 24 24" class="h-4 w-4 fill-current" aria-hidden="true" focusable="false">
                                <path d="M5.5 11.5L7.3 6.9C7.6 6.1 8.3 5.5 9.2 5.5h5.6c.9 0 1.6.6 1.9 1.4l1.8 4.6c1 .2 1.8 1.1 1.8 2.2v2.3c0 .8-.7 1.5-1.5 1.5h-.5a2.3 2.3 0 01-4.6 0h-4.4a2.3 2.3 0 01-4.6 0h-.5c-.8 0-1.5-.7-1.5-1.5v-2.3c0-1.1.8-2 1.8-2.2zm3.1-4.2L7.2 11h9.6l-1.4-3.7a.8.8 0 00-.7-.5H9.3c-.3 0-.6.2-.7.5zM8.2 18.9c.5 0 .9-.4.9-.9s-.4-.9-.9-.9-.9.4-.9.9.4.9.9.9zm7.6 0c.5 0 .9-.4.9-.9s-.4-.9-.9-.9-.9.4-.9.9.4.9.9.9z"/>
                            </svg>
                        </span>
                        <input type="number" min="0" step="5" class="travel-connector-input dark:border-gray-600 app-input" placeholder="${isLast ? i18n.estimateEndPoint : i18n.estimateNextItem}">
                    </div>
                    <span class="travel-connector-warning hidden text-xs font-medium text-amber-700 dark:text-amber-300">${i18n.connectorEstimateHint}</span>
                </div>
            `;
                        const input = connector.querySelector('.travel-connector-input');
                        const warning = connector.querySelector('.travel-connector-warning');
                        input.value = hiddenTravel.value || '';
                        if (warning) {
                            setConnectorWarningState(input, warning);
                        }
                        input.addEventListener('input', () => {
                            const rawValue = String(input.value || '').trim();
                            const parsed = parseInt(rawValue, 10);
                            if (rawValue === '') {
                                hiddenTravel.value = '';
                                setTravelManualState(hiddenTravel, false);
                            } else if (Number.isFinite(parsed)) {
                                hiddenTravel.value = String(Math.max(0, parsed));
                                setTravelManualState(hiddenTravel, true);
                            } else {
                                hiddenTravel.value = '';
                                setTravelManualState(hiddenTravel, false);
                            }
                            if (warning) {
                                setConnectorWarningState(input, warning);
                            }
                            recalcNoConnectorRebuildSkipAuto();
                        });
                        const insertAfterRow = nextRow && isBreakRow(nextRow) ? nextRow : row;
                        insertAfterRow.insertAdjacentElement('afterend', connector);
                    });
                    syncConnectorWarningStatesForSection(sec);
                };
                const syncDayStartTravelPlaceholder = (section, activeRows = null) => {
                    if (!section) return;
                    const input = section.querySelector('.day-start-travel');
                    if (!input) return;
                    const nextLabel = String(input.dataset.nextPlaceholder || i18n.estimateNextItem);
                    const endPointLabel = String(input.dataset.endpointPlaceholder || i18n.estimateEndPoint);
                    const rows = Array.isArray(activeRows)
                        ? activeRows
                        : [...section.querySelectorAll('.schedule-row')]
                            .filter((row) =>
                                !row.classList.contains('schedule-row-template') &&
                                !row.classList.contains('hidden')
                            );
                    input.placeholder = rows.length > 0 ? nextLabel : endPointLabel;
                };
                const getPointLabelFromTypeAndItem = (typeSelect, itemSelect, previousDayEndLabel = i18n.notSet, bookingSelect = null, areaSelect = null) => {
                    const type = normalizePointType(typeSelect?.value || '');
                    if (type === 'previous_day_end') {
                        return previousDayEndLabel || i18n.notSet;
                    }
                    if (!isHotelPointType(type) && type !== 'airport') {
                        return i18n.notSet;
                    }
                    if (isHotelPointType(type) && isSelfBookedHotelMode(bookingSelect?.value || '')) {
                        const hotelOption = itemSelect?.selectedOptions?.[0];
                        const hotelValue = String(hotelOption?.value || '').trim();
                        if (hotelValue !== '') {
                            const hotelText = String(hotelOption?.textContent || '').trim();
                            return hotelText !== '' ? `${hotelText} (${i18n.selfBookedSuffix})` : i18n.selfBookedHotel;
                        }
                        const areaText = String(areaSelect?.selectedOptions?.[0]?.textContent || areaSelect?.value || '').trim();
                        if (areaText !== '') {
                            return `${i18n.selfBookedHotel} - ${areaText}`;
                        }
                        return i18n.selfBookedHotel;
                    }
                    const optionValue = String(itemSelect?.value || '').trim();
                    const option = itemSelect?.selectedOptions?.[0];
                    if (!option || optionValue === '') {
                        return i18n.notSet;
                    }
                    return (option.textContent || '').trim() || i18n.notSet;
                };
                const syncRowTimeText = (row) => {
                    if (!row) return;
                    const startInput = row.querySelector('.item-start');
                    const endInput = row.querySelector('.item-end');
                    const startText = row.querySelector('.item-start-text');
                    const endText = row.querySelector('.item-end-text');
                    const breakStartText = row.querySelector('.item-break-start-text');
                    const breakEndText = row.querySelector('.item-break-end-text');
                    if (startText) startText.textContent = (startInput?.value || '').trim() || '--:-- --';
                    if (endText) endText.textContent = (endInput?.value || '').trim() || '--:-- --';
                    if (breakStartText) breakStartText.textContent = (startInput?.value || '').trim() || '--:-- --';
                    if (breakEndText) breakEndText.textContent = (endInput?.value || '').trim() || '--:-- --';
                };
                const resetRowAsTemplate = (row) => {
                    if (!row) return;
                    row.dataset.itemType = 'attraction';
                    row.dataset.rowTemplate = '1';
                    row.classList.add('hidden', 'schedule-row-template');
                    row.classList.remove(
                        'ring-2',
                        'ring-amber-300',
                        'border-amber-400',
                        'bg-amber-50/40',
                        'dark:border-amber-500/60',
                        'dark:bg-amber-900/10'
                    );
                    const typeSelect = row.querySelector('.item-type');
                    const regionSelect = row.querySelector('.item-region');
                    const attractionSelect = row.querySelector('.item-attraction');
                    const attractionSearchInput = row.querySelector('.item-attraction-search');
                    const attractionDropdown = row.querySelector('.item-attraction-dropdown');
                    const activitySelect = row.querySelector('.item-activity');
                    const activitySearchInput = row.querySelector('.item-activity-search');
                    const activityDropdown = row.querySelector('.item-activity-dropdown');
                    const transferSelect = row.querySelector('.item-transfer');
                    const fnbSelect = row.querySelector('.item-fnb');
                    const breakDurationSelect = row.querySelector('.item-break-duration');
                    const paxInput = row.querySelector('.item-pax');
                    const paxAdultInput = row.querySelector('.item-pax-adult');
                    const paxChildInput = row.querySelector('.item-pax-child');
                    const startInput = row.querySelector('.item-start');
                    const endInput = row.querySelector('.item-end');
                    const travelInput = row.querySelector('.item-travel');
                    const orderInput = row.querySelector('.item-order');
                    const mainCheckbox = row.querySelector('.item-main-experience');
                    const seqBadge = row.querySelector('.item-seq-badge');

                    if (typeSelect) typeSelect.value = 'attraction';
                    if (regionSelect) regionSelect.value = '';
                    if (attractionSelect) attractionSelect.value = '';
                    if (attractionSearchInput) attractionSearchInput.value = '';
                    if (attractionDropdown) {
                        attractionDropdown.classList.add('hidden');
                        attractionDropdown.innerHTML = '';
                    }
                    setAttractionNotice(row, '', 'info');
                    if (activitySelect) activitySelect.value = '';
                    if (activitySearchInput) activitySearchInput.value = '';
                    if (activityDropdown) {
                        activityDropdown.classList.add('hidden');
                        activityDropdown.innerHTML = '';
                    }
                    setActivityNotice(row, '', 'info');
                    if (transferSelect) transferSelect.value = '';
                    if (fnbSelect) fnbSelect.value = '';
                    if (breakDurationSelect) breakDurationSelect.value = '30';
                    if (paxInput) paxInput.value = '1';
                    if (paxAdultInput) paxAdultInput.value = '1';
                    if (paxChildInput) paxChildInput.value = '0';
                    if (startInput) startInput.value = '';
                    if (endInput) endInput.value = '';
                    if (travelInput) travelInput.value = '';
                    setTravelManualState(travelInput, false);
                    if (orderInput) orderInput.value = '';
                    if (mainCheckbox) mainCheckbox.checked = false;
                    if (seqBadge) seqBadge.textContent = '-';
                    markRegionManualState(row, false);
                    toggleType(row, 'attraction', false);
                    updateScheduleRowTheme(row);
                    syncRowTimeText(row);
                };
                const recalcDay = async (sec) => {
                    const rows = [...sec.querySelectorAll('.schedule-row')];
                    const activeRows = rows.filter((row) =>
                        !row.classList.contains('schedule-row-template') &&
                        !row.classList.contains('hidden')
                    );
                    const chosen = activeRows;
                    syncDayStartTravelPlaceholder(sec, activeRows);
                    syncMainExperienceSelection(sec);
                    const start = toMin(sec.querySelector('.day-start-time')?.value || '');
                    const startTravelRaw = sec.querySelector('.day-start-travel')?.value || '';
                    const startTravelMinutes = startTravelRaw !== '' ? Math.max(0, parseInt(startTravelRaw, 10)) :
                    0;
                    const day = Number(sec.dataset.day || '1');
                    const prevSec = day > 1 ? daySections.querySelector(`.day-section[data-day="${day - 1}"]`) :
                        null;
                    const prevEndLabel = prevSec ?
                        getPointLabelFromTypeAndItem(
                            prevSec.querySelector('.day-end-point-type'),
                            prevSec.querySelector('.day-end-point-item'),
                            i18n.notSet,
                            prevSec.querySelector('.day-end-booking-mode'),
                            prevSec.querySelector('.day-end-point-area'),
                        ) :
                        i18n.notSet;
                    const startPointLabel = getPointLabelFromTypeAndItem(
                        sec.querySelector('.day-start-point-type'),
                        sec.querySelector('.day-start-point-item'),
                        prevEndLabel,
                        sec.querySelector('.day-start-booking-mode'),
                        sec.querySelector('.day-start-point-area'),
                    );
                    const endPointLabel = getPointLabelFromTypeAndItem(
                        sec.querySelector('.day-end-point-type'),
                        sec.querySelector('.day-end-point-item'),
                        i18n.notSet,
                        sec.querySelector('.day-end-booking-mode'),
                        sec.querySelector('.day-end-point-area'),
                    );
                    const startAtLabel = sec.querySelector('.day-starts-at-label');
                    const endsAtLabel = sec.querySelector('.day-ends-at-label');
                    const dayEndTimeInput = sec.querySelector('.day-end-time');
                    const dayEndTimeEndpointText = sec.querySelector('.day-end-time-endpoint-text');
                    const dayBreakStartInput = sec.querySelector('.day-break-start-time');
                    const dayBreakEndInput = sec.querySelector('.day-break-end-time');
                    let dayBreakStartValue = '';
                    let dayBreakEndValue = '';
                    if (startAtLabel) startAtLabel.textContent = startPointLabel;
                    if (endsAtLabel) endsAtLabel.textContent = endPointLabel;
                    let cur = start;
                    rows.forEach((r) => {
                        const seq = r.querySelector('.item-seq-badge');
                        if (!chosen.includes(r)) {
                            r.querySelector('.item-start').value = '';
                            r.querySelector('.item-end').value = '';
                            r.querySelector('.item-order').value = '';
                            syncRowTimeText(r);
                            if (seq) seq.textContent = '-';
                        }
                    });
                    let logicalOrder = 0;
                    chosen.forEach((r) => {
                        const orderInput = r.querySelector('.item-order');
                        const seq = r.querySelector('.item-seq-badge');
                        if (isBreakRow(r)) {
                            if (orderInput) orderInput.value = '';
                            if (seq) seq.textContent = '-';
                            return;
                        }
                        logicalOrder += 1;
                        if (orderInput) orderInput.value = String(logicalOrder);
                        if (seq) seq.textContent = String(logicalOrder);
                    });
                    const dayRoutePoints = collectDayRoutePoints(day);
                    const startRouteIndex = dayRoutePoints.findIndex((point) => point.role === 'start');
                    const endRouteIndex = dayRoutePoints.findIndex((point) => point.role === 'end');
                    const itemDisplayBase = startRouteIndex >= 0 ? 2 : 1;
                    let logicalDisplayIndex = 0;
                    chosen.forEach((r) => {
                        if (isBreakRow(r)) return;
                        const seq = r.querySelector('.item-seq-badge');
                        if (seq) seq.textContent = String(itemDisplayBase + logicalDisplayIndex);
                        logicalDisplayIndex += 1;
                    });
                    const startPointSeq = sec.querySelector('.day-start-point-seq');
                    const endPointSeq = sec.querySelector('.day-end-point-seq');
                    if (startPointSeq) {
                        startPointSeq.textContent = startRouteIndex >= 0 ? String(startRouteIndex + 1) : '-';
                    }
                    if (endPointSeq) {
                        endPointSeq.textContent = endRouteIndex >= 0 ? String(endRouteIndex + 1) : '-';
                    }
                    if (start === null) {
                        if (dayBreakStartInput) dayBreakStartInput.value = '';
                        if (dayBreakEndInput) dayBreakEndInput.value = '';
                        if (dayEndTimeInput) dayEndTimeInput.value = '';
                        if (dayEndTimeEndpointText) dayEndTimeEndpointText.textContent = '-';
                        return;
                    }
                    if (!chosen.length) {
                        if (dayBreakStartInput) dayBreakStartInput.value = '';
                        if (dayBreakEndInput) dayBreakEndInput.value = '';
                        const onlyPointEndTime = fromMin(start + (Number.isFinite(startTravelMinutes) ? startTravelMinutes : 0));
                        if (dayEndTimeInput) dayEndTimeInput.value = onlyPointEndTime || '';
                        if (dayEndTimeEndpointText) dayEndTimeEndpointText.textContent = onlyPointEndTime || '-';
                        return;
                    }
                    cur = start + (Number.isFinite(startTravelMinutes) ? startTravelMinutes : 0);
                    let deferredTravelAfterBreak = 0;
                    chosen.forEach((r, rowIndex) => {
                        const previousStartValue = String(r.querySelector('.item-start')?.value || '');
                        const hasSelection = selected(r);
                        const itemType = rowType(r);
                        const opt = activeSelect(r)?.selectedOptions?.[0];
                        const fallbackDuration = itemType === 'break' ? 30 : 120;
                        const dur = hasSelection ? Math.max(1, parseInt(opt?.dataset?.duration || String(fallbackDuration), 10)) : 0;
                        const nextStartValue = fromMin(cur);
                        r.querySelector('.item-start').value = nextStartValue;
                        r.querySelector('.item-end').value = dur > 0 ? fromMin(cur + dur) : '';
                        if (itemType === 'break' && dayBreakStartValue === '' && dur > 0) {
                            dayBreakStartValue = nextStartValue || '';
                            dayBreakEndValue = fromMin(cur + dur) || '';
                            const regionSelect = r.querySelector('.item-region');
                            if (regionSelect) {
                                let inheritedRegion = '';
                                for (let previousIndex = rowIndex - 1; previousIndex >= 0; previousIndex--) {
                                    const previousRow = chosen[previousIndex];
                                    if (!previousRow || rowType(previousRow) === 'break') continue;
                                    const previousRegion = String(previousRow.querySelector('.item-region')?.value || '').trim();
                                    if (previousRegion !== '') {
                                        inheritedRegion = previousRegion;
                                        break;
                                    }
                                }
                                regionSelect.value = inheritedRegion;
                            }
                        }
                        syncFnbSelectionAfterMealSlotChanged(r, previousStartValue, nextStartValue);
                        syncRowTimeText(r);
                        let travel = itemType === 'break'
                            ? 0
                            : Math.max(0, parseInt(r.querySelector('.item-travel').value || '0', 10));

                        if (itemType !== 'break') {
                            const nextRow = chosen[rowIndex + 1] || null;
                            if (nextRow && isBreakRow(nextRow)) {
                                deferredTravelAfterBreak = travel;
                                travel = 0;
                            }
                        } else if (deferredTravelAfterBreak > 0) {
                            travel = deferredTravelAfterBreak;
                            deferredTravelAfterBreak = 0;
                        }

                        if (itemType === 'break') {
                            const travelInput = r.querySelector('.item-travel');
                            if (travelInput) {
                                travelInput.value = '';
                                setTravelManualState(travelInput, false);
                            }
                        }
                        cur += dur + travel;
                    });
                    if (dayBreakStartInput) dayBreakStartInput.value = dayBreakStartValue;
                    if (dayBreakEndInput) dayBreakEndInput.value = dayBreakEndValue;
                    const endTimeText = fromMin(cur);
                    if (dayEndTimeInput) dayEndTimeInput.value = endTimeText;
                    if (dayEndTimeEndpointText) dayEndTimeEndpointText.textContent = endTimeText || '-';
                };
                const recalcAll = async () => {
                    for (const sec of [...daySections.querySelectorAll('.day-section')].sort((a, b) => Number(a
                            .dataset.day) - Number(b.dataset.day))) await recalcDay(sec);
                };
                const reindex = () => {
                    let ai = 0,
                        bi = 0,
                        ti = 0,
                        fi = 0;
                    [...daySections.querySelectorAll('.day-section')].sort((a, b) => Number(a.dataset.day) - Number(b
                        .dataset.day)).forEach((sec) => {
                        let order = 0;
                        const day = Number(sec.dataset.day || '1');
                        sec.querySelectorAll('.schedule-row').forEach((r) => {
                            const a = r.querySelector('.item-attraction'),
                                b = r.querySelector('.item-activity'),
                                tr = r.querySelector('.item-transfer'),
                                f = r.querySelector('.item-fnb'),
                                p = r.querySelector('.item-pax'),
                                pa = r.querySelector('.item-pax-adult'),
                                pc = r.querySelector('.item-pax-child'),
                                d = r.querySelector('.item-day'),
                                s = r.querySelector('.item-start'),
                                e = r.querySelector('.item-end'),
                                t = r.querySelector('.item-travel'),
                                o = r.querySelector('.item-order');
                            [a, b, tr, f, p, pa, pc, d, s, e, t, o].forEach((el) => el?.removeAttribute('name'));
                            d.value = String(day);
                            if (!selected(r)) return;
                            if (rowType(r) === 'break') {
                                o.value = '';
                                return;
                            }
                            order += 1;
                            o.value = String(order);
                            if (rowType(r) === 'activity') {
                                if (b) b.name = `itinerary_activity_items[${bi}][activity_id]`;
                                d.name = `itinerary_activity_items[${bi}][day_number]`;
                                p.name = `itinerary_activity_items[${bi}][pax]`;
                                if (pa) pa.name = `itinerary_activity_items[${bi}][pax_adult]`;
                                if (pc) pc.name = `itinerary_activity_items[${bi}][pax_child]`;
                                s.name = `itinerary_activity_items[${bi}][start_time]`;
                                e.name = `itinerary_activity_items[${bi}][end_time]`;
                                t.name = `itinerary_activity_items[${bi}][travel_minutes_to_next]`;
                                o.name = `itinerary_activity_items[${bi}][visit_order]`;
                                bi++;
                            } else if (rowType(r) === 'transfer') {
                                if (tr) tr.name = `itinerary_island_transfer_items[${ti}][island_transfer_id]`;
                                d.name = `itinerary_island_transfer_items[${ti}][day_number]`;
                                p.name = `itinerary_island_transfer_items[${ti}][pax]`;
                                s.name = `itinerary_island_transfer_items[${ti}][start_time]`;
                                e.name = `itinerary_island_transfer_items[${ti}][end_time]`;
                                t.name = `itinerary_island_transfer_items[${ti}][travel_minutes_to_next]`;
                                o.name = `itinerary_island_transfer_items[${ti}][visit_order]`;
                                ti++;
                            } else if (rowType(r) === 'fnb') {
                                f.name = `itinerary_food_beverage_items[${fi}][food_beverage_id]`;
                                d.name = `itinerary_food_beverage_items[${fi}][day_number]`;
                                p.name = `itinerary_food_beverage_items[${fi}][pax]`;
                                if (pa) pa.name = `itinerary_food_beverage_items[${fi}][pax_adult]`;
                                if (pc) pc.name = `itinerary_food_beverage_items[${fi}][pax_child]`;
                                s.name = `itinerary_food_beverage_items[${fi}][start_time]`;
                                e.name = `itinerary_food_beverage_items[${fi}][end_time]`;
                                t.name = `itinerary_food_beverage_items[${fi}][travel_minutes_to_next]`;
                                o.name = `itinerary_food_beverage_items[${fi}][visit_order]`;
                                fi++;
                            } else {
                                a.name = `itinerary_items[${ai}][tourist_attraction_id]`;
                                d.name = `itinerary_items[${ai}][day_number]`;
                                s.name = `itinerary_items[${ai}][start_time]`;
                                e.name = `itinerary_items[${ai}][end_time]`;
                                t.name = `itinerary_items[${ai}][travel_minutes_to_next]`;
                                o.name = `itinerary_items[${ai}][visit_order]`;
                                ai++;
                            }
                        });
                    });
                };
                const MAX_TRANSPORT_UNITS_PER_DAY = 10;
                const getTransportRows = (section) => [...section.querySelectorAll('.day-transport-row')];
                const toggleTransportButtonsState = (section) => {
                    const rows = getTransportRows(section);
                    const removeButtons = section.querySelectorAll('[data-remove-transport="1"]');
                    removeButtons.forEach((button) => {
                        button.classList.toggle('hidden', rows.length <= 1);
                    });
                    const addButton = section.querySelector('[data-add-transport="1"]');
                    if (addButton) {
                        const reachedMax = rows.length >= MAX_TRANSPORT_UNITS_PER_DAY;
                        addButton.disabled = reachedMax;
                        addButton.classList.toggle('opacity-60', reachedMax);
                        addButton.classList.toggle('cursor-not-allowed', reachedMax);
                    }
                };
                const reindexTransportRows = () => {
                    const sections = [...daySections.querySelectorAll('.day-section')].sort((a, b) => Number(a.dataset.day) - Number(b.dataset.day));
                    let transportIndex = 0;
                    sections.forEach((section) => {
                        const day = Number(section.dataset.day || 0);
                        getTransportRows(section).forEach((row) => {
                            const transportUnit = row.querySelector('.day-transport-unit');
                            const transportDay = row.querySelector('.day-transport-day');
                            if (transportUnit) {
                                transportUnit.name = `daily_transport_units[${transportIndex}][transport_unit_id]`;
                            }
                            if (transportDay) {
                                transportDay.name = `daily_transport_units[${transportIndex}][day_number]`;
                                transportDay.value = String(day);
                            }
                            transportIndex += 1;
                        });
                        toggleTransportButtonsState(section);
                    });
                };
                const addTransportRow = (section) => {
                    if (!section) return;
                    const rows = getTransportRows(section);
                    if (rows.length >= MAX_TRANSPORT_UNITS_PER_DAY) return;
                    const firstRow = rows[0];
                    if (!firstRow) return;
                    const clone = firstRow.cloneNode(true);
                    const transportUnit = clone.querySelector('.day-transport-unit');
                    const transportDay = clone.querySelector('.day-transport-day');
                    if (transportUnit) {
                        transportUnit.value = '';
                    }
                    if (transportDay) {
                        transportDay.value = section.dataset.day || '';
                    }
                    const container = section.querySelector('.day-transport-units');
                    container?.appendChild(clone);
                    reindexTransportRows();
                    recalcNoConnectorRebuild();
                };
                const bindTransportEvents = (section) => {
                    if (!section || section.dataset.transportBound === '1') return;
                    section.dataset.transportBound = '1';
                    const addButton = section.querySelector('[data-add-transport="1"]');
                    addButton?.addEventListener('click', () => addTransportRow(section));
                    section.addEventListener('click', (event) => {
                        const button = event.target instanceof HTMLElement
                            ? event.target.closest('[data-remove-transport="1"]')
                            : null;
                        if (!button) return;
                        const row = button.closest('.day-transport-row');
                        if (!row) return;
                        const rows = getTransportRows(section);
                        if (rows.length <= 1) return;
                        row.remove();
                        reindexTransportRows();
                        recalcNoConnectorRebuildSkipAuto();
                    });
                    section.addEventListener('change', (event) => {
                        const input = event.target instanceof HTMLElement
                            ? event.target.closest('.day-transport-unit')
                            : null;
                        if (!input) return;
                        recalcNoConnectorRebuild();
                    });
                    toggleTransportButtonsState(section);
                };
                const syncDayPointOptionRules = () => {
                    const sections = [...daySections.querySelectorAll('.day-section')].sort((a, b) => Number(a.dataset
                        .day) - Number(b.dataset.day));
                    const totalDays = sections.length;
                    sections.forEach((section, idx) => {
                        const day = idx + 1;
                        section.dataset.day = String(day);
                        section.querySelector('.day-title-label') && (section.querySelector('.day-title-label')
                            .textContent = i18n.dayLabelPattern.replace(':day', String(day)));
                        section.querySelector('.day-start-point-label') && (section.querySelector(
                            '.day-start-point-label').innerHTML = `<span class="mr-2 day-start-point-seq inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">-</span><span>${i18n.dayStartPointPattern.replace(':day', String(day))}</span>`);
                        section.querySelector('.day-end-point-label') && (section.querySelector(
                            '.day-end-point-label').innerHTML = `<span class="mr-2 day-end-point-seq inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">-</span><span>${i18n.dayEndPointPattern.replace(':day', String(day))}</span>`);
                        const startType = section.querySelector('.day-start-point-type');
                        const startItem = section.querySelector('.day-start-point-item');
                        const startRoomSelect = section.querySelector('.day-start-room-select');
                        const startBookingSelect = section.querySelector('.day-start-booking-mode');
                        const startAreaSelect = section.querySelector('.day-start-point-area');
                        const startRoom = section.querySelector('.day-start-room-count');
                        const endType = section.querySelector('.day-end-point-type');
                        const endItem = section.querySelector('.day-end-point-item');
                        const endAreaSelect = section.querySelector('.day-end-point-area');
                        const endRoomSelect = section.querySelector('.day-end-room-select');
                        const endBookingSelect = section.querySelector('.day-end-booking-mode');
                        const endRoom = section.querySelector('.day-end-room-count');
                        const dayStartTimeInput = section.querySelector('.day-start-time');
                        const dayBreakStartTimeInput = section.querySelector('.day-break-start-time');
                        const dayBreakEndTimeInput = section.querySelector('.day-break-end-time');
                        const startTravelInput = section.querySelector('.day-start-travel');
                        const mainExperienceTypeInput = section.querySelector('.day-main-experience-type');
                        const mainExperienceItemInput = section.querySelector('.day-main-experience-item');

                        if (startType) startType.name = `daily_start_point_types[${day}]`;
                        if (startItem) startItem.name = `daily_start_point_items[${day}]`;
                        if (startRoomSelect) startRoomSelect.name = `daily_start_point_room_ids[${day}]`;
                        if (startBookingSelect) startBookingSelect.name =
                            `daily_start_hotel_booking_modes[${day}]`;
                        if (startAreaSelect) startAreaSelect.name = `daily_start_point_areas[${day}]`;
                        if (startRoom) startRoom.name = `daily_start_point_room_counts[${day}]`;
                        if (endType) endType.name = `daily_end_point_types[${day}]`;
                        if (endItem) endItem.name = `daily_end_point_items[${day}]`;
                        if (endAreaSelect) endAreaSelect.name = `daily_end_point_areas[${day}]`;
                        if (endRoomSelect) endRoomSelect.name = `daily_end_point_room_ids[${day}]`;
                        if (endBookingSelect) endBookingSelect.name = `daily_end_hotel_booking_modes[${day}]`;
                        if (endRoom) endRoom.name = `daily_end_point_room_counts[${day}]`;
                        if (dayStartTimeInput) dayStartTimeInput.name = `day_start_times[${day}]`;
                        if (dayBreakStartTimeInput) dayBreakStartTimeInput.name = `break_start_times[${day}]`;
                        if (dayBreakEndTimeInput) dayBreakEndTimeInput.name = `break_end_times[${day}]`;
                        if (startTravelInput) startTravelInput.name = `day_start_travel_minutes[${day}]`;
                        if (mainExperienceTypeInput) mainExperienceTypeInput.name =
                            `daily_main_experience_types[${day}]`;
                        if (mainExperienceItemInput) mainExperienceItemInput.name =
                            `daily_main_experience_items[${day}]`;

                        if (startType) {
                            const previousOption = startType.querySelector('option[value="previous_day_end"]');
                            if (day === 1) {
                                previousOption?.remove();
                                if (startType.value === 'previous_day_end') {
                                    startType.value = '';
                                }
                            } else {
                                if (!previousOption) {
                                    startType.insertAdjacentHTML('afterbegin',
                                        '<option value="previous_day_end">' + @json(ui_phrase('Previous Day Endpoint (Auto)')) + '</option>'
                                        );
                                }
                            }
                        }

                        if (endType) {
                            const airportOption = endType.querySelector('option[value="airport"]');
                            if (!airportOption) {
                                endType.insertAdjacentHTML('beforeend', '<option value="airport">' + @json(ui_phrase('Airport')) + '</option>');
                            }
                        }
                    });
                    reindexTransportRows();
                };
                const updateDayPointTheme = (section) => {
                    if (!section) return;
                    const startCard = section.querySelector('.day-start-point-card');
                    const endCard = section.querySelector('.day-end-point-card');
                    if (startCard) {
                        startCard.classList.remove('theme-airport', 'theme-hotel');
                    }
                    if (endCard) {
                        endCard.classList.remove('theme-airport', 'theme-hotel');
                    }
                };
                const copyDayVisualClass = (section, baselineSection, selector) => {
                    if (!section || !baselineSection) return;
                    const target = section.querySelector(selector);
                    const baseline = baselineSection.querySelector(selector);
                    if (!target || !baseline) return;
                    target.className = baseline.className;
                };
                const standardizeDaySectionVisual = (section, baselineSection = null) => {
                    if (!section) return;
                    const baseline = baselineSection || daySections.querySelector('.day-section[data-day="1"]') || daySections
                        .querySelector('.day-section');
                    if (!baseline || baseline === section) return;
                    section.className = baseline.className;
                    [
                        '.day-card-header',
                        '.day-card-header-pill',
                        '.day-start-point-card',
                        '.day-end-point-card',
                        '.add-item',
                        '[data-add-transport="1"]',
                        '.day-start-time',
                        '.day-end-time',
                        '.day-transport-unit',
                        '.day-start-point-type',
                        '.day-start-point-item',
                        '.day-start-room-select',
                        '.day-start-booking-mode',
                        '.day-end-point-type',
                        '.day-end-point-item',
                        '.day-end-room-select',
                        '.day-end-booking-mode',
                        '.day-start-travel',
                    ].forEach((selector) => copyDayVisualClass(section, baseline, selector));
                };
                const standardizeAllDaySectionVisuals = () => {
                    const baseline = daySections.querySelector('.day-section[data-day="1"]') || daySections.querySelector(
                        '.day-section');
                    if (!baseline) return;
                    daySections.querySelectorAll('.day-section').forEach((section) => {
                        standardizeDaySectionVisual(section, baseline);
                    });
                };
                const resetClonedWysiwyg = (section) => {
                    if (!section) return;
                    section.querySelectorAll('.wysiwyg').forEach((wrapper) => wrapper.remove());
                    section.querySelectorAll('textarea[data-wysiwyg-initialized], textarea[data-wysiwyg-hidden]')
                        .forEach((textarea) => {
                            textarea.removeAttribute('data-wysiwyg-initialized');
                            textarea.removeAttribute('data-wysiwyg-hidden');
                            textarea.style.position = '';
                            textarea.style.left = '';
                            textarea.style.top = '';
                            textarea.style.width = '';
                            textarea.style.height = '';
                            textarea.style.opacity = '';
                            textarea.style.pointerEvents = '';
                        });
                };
                const updateScheduleRowTheme = (row) => {
                    if (!row) return;
                    const type = rowType(row);
                    row.classList.remove('item-theme-attraction', 'item-theme-activity', 'item-theme-transfer', 'item-theme-fnb', 'item-theme-break');
                    if (type === 'activity') {
                        row.classList.add('item-theme-activity');
                    } else if (type === 'transfer') {
                        row.classList.add('item-theme-transfer');
                    } else if (type === 'fnb') {
                        row.classList.add('item-theme-fnb');
                    } else if (type === 'break') {
                        row.classList.add('item-theme-break');
                    } else {
                        row.classList.add('item-theme-attraction');
                    }
                };
                const pointOptionCache = new WeakMap();
                const clonePointOptions = (sourceSelect, targetSelect) => {
                    if (!sourceSelect || !targetSelect) return;
                    let sourceOptions = pointOptionCache.get(sourceSelect);
                    if (!sourceOptions || sourceOptions.length === 0) {
                        sourceOptions = Array.from(sourceSelect.options).map((option) => {
                            const clone = option.cloneNode(true);
                            clone.hidden = false;
                            clone.disabled = false;
                            return clone;
                        });
                    }
                    const targetOptions = sourceOptions.map((option) => {
                        const clone = option.cloneNode(true);
                        clone.hidden = false;
                        clone.disabled = false;
                        return clone;
                    });
                    targetSelect.innerHTML = '';
                    targetOptions.forEach((option) => targetSelect.appendChild(option.cloneNode(true)));
                    pointOptionCache.set(targetSelect, targetOptions);
                };
                const destinationInput = document.getElementById('itinerary-destination');
                const normalizeDestination = (value) => String(value || '').toLowerCase().trim();
                const normalizeDestinationText = (value) => normalizeDestination(value).replace(/\s+/g, ' ');
                const tokenizeDestinationText = (value) =>
                    normalizeDestinationText(value)
                        .split(/[^a-z0-9]+/i)
                        .map((token) => token.trim())
                        .filter((token) => token !== '');
                const destinationFieldMatches = (value, keyword) => {
                    const normalizedValue = normalizeDestinationText(value);
                    const normalizedKeyword = normalizeDestinationText(keyword);
                    if (!normalizedKeyword) return true;
                    if (!normalizedValue) return false;
                    if (normalizedValue === normalizedKeyword) return true;

                    const valueTokens = tokenizeDestinationText(normalizedValue);
                    const keywordTokens = tokenizeDestinationText(normalizedKeyword);
                    if (keywordTokens.length === 0) return true;

                    return keywordTokens.every((keywordToken) => valueTokens.includes(keywordToken));
                };
                const matchesDestinationOption = (option) => {
                    const keyword = normalizeDestination(destinationInput?.value || '');
                    if (!keyword) return true;
                    const city = option.dataset.city || '';
                    const province = option.dataset.province || '';
                    const location = option.dataset.location || '';
                    const destination = option.dataset.destination || '';
                    return destinationFieldMatches(city, keyword)
                        || destinationFieldMatches(province, keyword)
                        || destinationFieldMatches(location, keyword)
                        || destinationFieldMatches(destination, keyword);
                };
                const findFieldLabel = (field) => {
                    if (!field) return null;
                    const wrappedLabel = field.closest('label');
                    if (wrappedLabel) return wrappedLabel;
                    const fieldId = String(field.id || '').trim();
                    if (fieldId !== '') {
                        const byFor = document.querySelector(`label[for="${fieldId}"]`);
                        if (byFor) return byFor;
                    }
                    let current = field.parentElement;
                    for (let depth = 0; depth < 4 && current; depth += 1) {
                        const directLabel = current.querySelector(':scope > label');
                        if (directLabel) return directLabel;
                        current = current.parentElement;
                    }
                    return null;
                };
                const refreshRequiredAsterisks = () => {
                    const root = document.querySelector('.itinerary-form-page');
                    if (!root) return;
                    const activeLabels = new Set();
                    root.querySelectorAll('input[required], select[required], textarea[required]').forEach((field) => {
                        if (field.disabled) return;
                        const label = findFieldLabel(field);
                        if (!label) return;
                        let asterisk = label.querySelector(':scope > .required-asterisk');
                        if (!asterisk) {
                            asterisk = document.createElement('span');
                            asterisk.className = 'required-asterisk';
                            asterisk.textContent = '*';
                            label.appendChild(asterisk);
                        }
                        activeLabels.add(label);
                    });
                    root.querySelectorAll('label > .required-asterisk').forEach((asterisk) => {
                        const label = asterisk.parentElement;
                        if (!activeLabels.has(label)) {
                            asterisk.remove();
                        }
                    });
                };
                const sortPointItemOptionsAlphabetically = (select) => {
                    if (!(select instanceof HTMLSelectElement)) return;
                    const options = Array.from(select.options);
                    if (options.length <= 2) return;
                    const placeholder = options[0];
                    const rest = options.slice(1);

                    rest.sort((left, right) => {
                        const leftText = String(left.textContent || '').trim().toLowerCase();
                        const rightText = String(right.textContent || '').trim().toLowerCase();
                        if (leftText === rightText) return 0;
                        return leftText < rightText ? -1 : 1;
                    });

                    select.innerHTML = '';
                    select.appendChild(placeholder);
                    rest.forEach((option) => select.appendChild(option));
                };
                const syncPointItemVisibility = () => {
                    daySections.querySelectorAll('.day-section').forEach((section) => {
                        const startType = section.querySelector('.day-start-point-type');
                        const startItem = section.querySelector('.day-start-point-item');
                        const startItemWrap = section.querySelector('.day-start-item-wrap');
                        const startRoomWrap = section.querySelector('.day-start-room-wrap');
                        const startRoomSelect = section.querySelector('.day-start-room-select');
                        const startBookingWrap = section.querySelector('.day-start-booking-wrap');
                        const startBookingSelect = section.querySelector('.day-start-booking-mode');
                        const startAreaWrap = section.querySelector('.day-start-area-wrap');
                        const startAreaSelect = section.querySelector('.day-start-point-area');
                        const startRoomInput = section.querySelector('.day-start-room-count');
                        const endType = section.querySelector('.day-end-point-type');
                        const endItem = section.querySelector('.day-end-point-item');
                        const endItemWrap = section.querySelector('.day-end-item-wrap');
                        const endRoomWrap = section.querySelector('.day-end-room-wrap');
                        const endRoomSelect = section.querySelector('.day-end-room-select');
                        const endBookingWrap = section.querySelector('.day-end-booking-wrap');
                        const endBookingSelect = section.querySelector('.day-end-booking-mode');
                        const endAreaWrap = section.querySelector('.day-end-area-wrap');
                        const endAreaSelect = section.querySelector('.day-end-point-area');
                        const endRoomInput = section.querySelector('.day-end-room-count');

                        const applyFilter = (typeSelect, itemSelect, isHotelSelfBooking = false) => {
                            if (!typeSelect || !itemSelect) return;
                            const selectedType = normalizePointType(typeSelect.value || '');
                            const supportsItem = selectedType === 'airport' || isHotelPointType(selectedType);
                            const requiresItem = selectedType === 'airport' || (isHotelPointType(selectedType) && !isHotelSelfBooking);

                            const selectedValue = String(itemSelect.value || '');
                            let selectedOptionStillValid = selectedValue === '';
                            Array.from(itemSelect.options).forEach((option, idx) => {
                                if (idx === 0) {
                                    option.hidden = false;
                                    option.disabled = false;
                                    return;
                                }

                                const optionType = normalizePointType(option.dataset.pointType || '');
                                const typeMatches = supportsItem && optionType === selectedType;
                                const destinationMatches = typeMatches ? matchesDestinationOption(option) : false;
                                const isVisible = typeMatches && destinationMatches;
                                const isSelected = String(option.value || '') === selectedValue;

                                option.hidden = !isVisible && !isSelected;
                                option.disabled = !isVisible;

                                if (isSelected && isVisible) {
                                    selectedOptionStillValid = true;
                                }
                            });

                            if (!selectedOptionStillValid) {
                                itemSelect.value = '';
                            }

                            itemSelect.disabled = !supportsItem;
                            itemSelect.required = supportsItem && requiresItem;
                            if (!supportsItem) {
                                itemSelect.value = '';
                            }
                        };

                        const startHotel = isHotelPointType(startType?.value || '');
                        const startHotelSelfBooking = startHotel && isSelfBookedHotelMode(startBookingSelect?.value || 'arranged');
                        sortPointItemOptionsAlphabetically(startItem);
                        applyFilter(startType, startItem, startHotelSelfBooking);
                        if (startItemWrap) startItemWrap.classList.toggle('hidden', startHotel && startHotelSelfBooking);
                        if (startRoomWrap) startRoomWrap.classList.toggle('hidden', !(startHotel && !startHotelSelfBooking));
                        if (startBookingWrap) startBookingWrap.classList.toggle('hidden', !startHotel);
                        if (startAreaWrap) startAreaWrap.classList.toggle('hidden', !(startHotel && startHotelSelfBooking));
                        if (startRoomSelect) {
                            const selectedHotelId = String(startItem?.value || '');
                            Array.from(startRoomSelect.options).forEach((option, idx) => {
                                if (idx === 0) {
                                    option.hidden = false;
                                    option.disabled = false;
                                    return;
                                }
                                const match = String(option.dataset.hotelId || '') ===
                                    selectedHotelId;
                                option.hidden = !match;
                                option.disabled = !match;
                            });
                            startRoomSelect.disabled = !startHotel || startHotelSelfBooking;
                            startRoomSelect.required = startHotel && !startHotelSelfBooking;
                            if (!startHotel || startHotelSelfBooking) {
                                startRoomSelect.value = '';
                            } else if (String(startRoomSelect.value || '') === '' || startRoomSelect
                                .selectedOptions?.[0]?.hidden) {
                                startRoomSelect.value = '';
                            }
                        }
                        if (startRoomInput) {
                            startRoomInput.disabled = !startHotel || startHotelSelfBooking;
                            if (!startHotel || startHotelSelfBooking) startRoomInput.value = '1';
                        }
                        if (startAreaSelect) {
                            startAreaSelect.disabled = !(startHotel && startHotelSelfBooking);
                            startAreaSelect.required = startHotel && startHotelSelfBooking;
                            if (!(startHotel && startHotelSelfBooking)) {
                                startAreaSelect.value = '';
                            }
                        }
                        if (startBookingSelect) {
                            startBookingSelect.disabled = !startHotel;
                            startBookingSelect.required = startHotel;
                            if (!startHotel) {
                                startBookingSelect.value = 'arranged';
                            } else if (isSelfBookedHotelMode(startBookingSelect.value || '')) {
                                startBookingSelect.value = 'self';
                            } else if (!['arranged', 'self'].includes(String(startBookingSelect.value || ''))) {
                                startBookingSelect.value = 'arranged';
                            }
                        }

                        const endHotel = isHotelPointType(endType?.value || '');
                        const endHotelSelfBooking = endHotel && isSelfBookedHotelMode(endBookingSelect?.value || 'arranged');
                        sortPointItemOptionsAlphabetically(endItem);
                        applyFilter(endType, endItem, endHotelSelfBooking);
                        if (endItemWrap) endItemWrap.classList.toggle('hidden', endHotel && endHotelSelfBooking);
                        if (endRoomWrap) endRoomWrap.classList.toggle('hidden', !(endHotel && !endHotelSelfBooking));
                        if (endBookingWrap) endBookingWrap.classList.toggle('hidden', !endHotel);
                        if (endAreaWrap) endAreaWrap.classList.toggle('hidden', !(endHotel && endHotelSelfBooking));
                        if (endRoomSelect) {
                            const selectedHotelId = String(endItem?.value || '');
                            Array.from(endRoomSelect.options).forEach((option, idx) => {
                                if (idx === 0) {
                                    option.hidden = false;
                                    option.disabled = false;
                                    return;
                                }
                                const match = String(option.dataset.hotelId || '') ===
                                    selectedHotelId;
                                option.hidden = !match;
                                option.disabled = !match;
                            });
                            endRoomSelect.disabled = !endHotel || endHotelSelfBooking;
                            endRoomSelect.required = endHotel && !endHotelSelfBooking;
                            if (!endHotel || endHotelSelfBooking) {
                                endRoomSelect.value = '';
                            } else if (String(endRoomSelect.value || '') === '' || endRoomSelect.selectedOptions
                                ?.[0]?.hidden) {
                                endRoomSelect.value = '';
                            }
                        }
                        if (endRoomInput) {
                            endRoomInput.disabled = !endHotel || endHotelSelfBooking;
                            if (!endHotel || endHotelSelfBooking) endRoomInput.value = '1';
                        }
                        if (endAreaSelect) {
                            endAreaSelect.disabled = !(endHotel && endHotelSelfBooking);
                            endAreaSelect.required = endHotel && endHotelSelfBooking;
                            if (!(endHotel && endHotelSelfBooking)) {
                                endAreaSelect.value = '';
                            }
                        }
                        if (endBookingSelect) {
                            endBookingSelect.disabled = !endHotel;
                            endBookingSelect.required = endHotel;
                            if (!endHotel) {
                                endBookingSelect.value = 'arranged';
                            } else if (isSelfBookedHotelMode(endBookingSelect.value || '')) {
                                endBookingSelect.value = 'self';
                            } else if (!['arranged', 'self'].includes(String(endBookingSelect.value || ''))) {
                                endBookingSelect.value = 'arranged';
                            }
                        }
                    });
                    refreshRequiredAsterisks();
                };
                const syncMainExperienceSelection = (section, changedRow = null) => {
                    if (!section) return;
                    const typeSelect = section.querySelector('.day-main-experience-type');
                    const itemSelect = section.querySelector('.day-main-experience-item');
                    if (!typeSelect || !itemSelect) return;
                    const rows = [...section.querySelectorAll('.schedule-row')];
                    if (changedRow && changedRow.querySelector('.item-main-experience')?.checked) {
                        rows.forEach((row) => {
                            if (row !== changedRow) {
                                const checkbox = row.querySelector('.item-main-experience');
                                if (checkbox) checkbox.checked = false;
                            }
                        });
                    }

                    let selectedMainRow = null;
                    rows.forEach((row) => {
                        const checkbox = row.querySelector('.item-main-experience');
                        const isEligible = selected(row) && rowType(row) !== 'transfer';
                        if (checkbox && !isEligible) {
                            checkbox.checked = false;
                        }
                        let isChecked = checkbox?.checked === true && isEligible;
                        if (isChecked && selectedMainRow && checkbox) {
                            checkbox.checked = false;
                            isChecked = false;
                        }
                        row.classList.toggle('ring-2', isChecked);
                        row.classList.toggle('ring-amber-300', isChecked);
                        row.classList.toggle('border-amber-400', isChecked);
                        row.classList.toggle('bg-amber-50/40', isChecked);
                        row.classList.toggle('dark:border-amber-500/60', isChecked);
                        row.classList.toggle('dark:bg-amber-900/10', isChecked);
                        if (isChecked && !selectedMainRow) {
                            selectedMainRow = row;
                        }
                    });

                    if (!selectedMainRow) {
                        typeSelect.value = '';
                        itemSelect.value = '';
                        return;
                    }

                    const type = rowType(selectedMainRow);
                    const itemId = String(activeSelect(selectedMainRow)?.value || '');
                    if (type === 'transfer') {
                        const checkbox = selectedMainRow.querySelector('.item-main-experience');
                        if (checkbox) checkbox.checked = false;
                        typeSelect.value = '';
                        itemSelect.value = '';
                        selectedMainRow.classList.remove('ring-2', 'ring-amber-300', 'border-amber-400',
                            'bg-amber-50/40', 'dark:border-amber-500/60', 'dark:bg-amber-900/10');
                        return;
                    }
                    if (itemId === '') {
                        const checkbox = selectedMainRow.querySelector('.item-main-experience');
                        if (checkbox) checkbox.checked = false;
                        typeSelect.value = '';
                        itemSelect.value = '';
                        selectedMainRow.classList.remove('ring-2', 'ring-amber-300', 'border-amber-400',
                            'bg-amber-50/40', 'dark:border-amber-500/60', 'dark:bg-amber-900/10');
                        return;
                    }

                    typeSelect.value = type;
                    itemSelect.value = itemId;
                };
                const buildHotelStaysPayload = (durationDays) => {
                    const perDay = [];
                    for (let day = 1; day <= durationDays; day++) {
                        const section = daySections.querySelector(`.day-section[data-day="${day}"]`);
                        const typeSelect = section?.querySelector('.day-end-point-type');
                        const itemSelect = section?.querySelector('.day-end-point-item');
                        const roomInput = section?.querySelector('.day-end-room-count');
                        const selectedType = normalizePointType(typeSelect?.value || '');
                        const hotelId = isHotelPointType(selectedType) ? parseInt(itemSelect?.value || '0', 10) : 0;
                        const roomCount = isHotelPointType(selectedType) ?
                            Math.max(1, parseInt(roomInput?.value || '1', 10)) :
                            0;
                        if (hotelId > 0) {
                            perDay.push({
                                day,
                                hotelId,
                                roomCount
                            });
                        }
                    }

                    const stays = [];
                    perDay.forEach((item) => {
                        const last = stays[stays.length - 1];
                        if (last && last.hotelId === item.hotelId && last.roomCount === item
                            .roomCount && (last.dayNumber + last.nightCount) === item.day) {
                            last.nightCount += 1;
                        } else {
                            stays.push({
                                hotelId: item.hotelId,
                                dayNumber: item.day,
                                nightCount: 1,
                                roomCount: item.roomCount,
                            });
                        }
                    });
                    return stays;
                };
                const syncHotelStaysHidden = () => {
                    if (!hotelStaysHidden) return;
                    const totalDays = clampDurationDays(durationInput.value || MIN_DURATION_DAYS);
                    const stays = buildHotelStaysPayload(totalDays);
                    let html = '';
                    stays.forEach((stay, index) => {
                        html += `
                        <input type="hidden" name="hotel_stays[${index}][hotel_id]" value="${stay.hotelId}" class="app-input">
                        <input type="hidden" name="hotel_stays[${index}][day_number]" value="${stay.dayNumber}" class="app-input">
                        <input type="hidden" name="hotel_stays[${index}][night_count]" value="${stay.nightCount}" class="app-input">
                        <input type="hidden" name="hotel_stays[${index}][room_count]" value="${stay.roomCount}" class="app-input">
                    `;
                    });
                    hotelStaysHidden.innerHTML = html;
                };
                const buildDayPointsPayload = () => {
                    const rows = [...daySections.querySelectorAll('.day-section')]
                        .sort((a, b) => Number(a.dataset.day || '0') - Number(b.dataset.day || '0'))
                        .map((section) => {
                            const day = Number(section.dataset.day || '0');
                            return {
                                day,
                                start_type: String(section.querySelector('.day-start-point-type')?.value || ''),
                                start_item: String(section.querySelector('.day-start-point-item')?.value || ''),
                                start_area: String(section.querySelector('.day-start-point-area')?.value || ''),
                                start_room_id: String(section.querySelector('.day-start-room-select')?.value || ''),
                                start_room_count: String(section.querySelector('.day-start-room-count')?.value || ''),
                                start_booking_mode: String(section.querySelector('.day-start-booking-mode')?.value || ''),
                                day_start_time: String(section.querySelector('.day-start-time')?.value || ''),
                                break_start_time: String(section.querySelector('.day-break-start-time')?.value || ''),
                                break_end_time: String(section.querySelector('.day-break-end-time')?.value || ''),
                                day_start_travel_minutes: String(section.querySelector('.day-start-travel')?.value || ''),
                                end_type: String(section.querySelector('.day-end-point-type')?.value || ''),
                                end_item: String(section.querySelector('.day-end-point-item')?.value || ''),
                                end_area: String(section.querySelector('.day-end-point-area')?.value || ''),
                                end_room_id: String(section.querySelector('.day-end-room-select')?.value || ''),
                                end_room_count: String(section.querySelector('.day-end-room-count')?.value || ''),
                                end_booking_mode: String(section.querySelector('.day-end-booking-mode')?.value || ''),
                            };
                        })
                        .filter((row) => Number.isFinite(row.day) && row.day > 0);
                    return JSON.stringify(rows);
                };
                const prepareDayPointFieldsForSubmit = () => {
                    daySections.querySelectorAll('.day-section').forEach((section) => {
                        section.querySelectorAll(
                            '.day-start-point-type, .day-start-point-item, .day-start-room-select, .day-start-booking-mode, .day-start-point-area, .day-start-room-count, .day-end-point-type, .day-end-point-item, .day-end-room-select, .day-end-booking-mode, .day-end-point-area, .day-end-room-count'
                        ).forEach((input) => {
                            input.disabled = false;
                        });
                    });
                };
                const updateDayEndpointBadges = () => {
                    const sections = [...daySections.querySelectorAll('.day-section')].sort((a, b) => Number(a.dataset
                        .day) - Number(b.dataset.day));
                    let previousEndLabel = i18n.notSet;
                    sections.forEach((section) => {
                        const startLabel = getPointLabelFromTypeAndItem(
                            section.querySelector('.day-start-point-type'),
                            section.querySelector('.day-start-point-item'),
                            previousEndLabel,
                            section.querySelector('.day-start-booking-mode'),
                            section.querySelector('.day-start-point-area'),
                        );
                        const endLabel = getPointLabelFromTypeAndItem(
                            section.querySelector('.day-end-point-type'),
                            section.querySelector('.day-end-point-item'),
                            i18n.notSet,
                            section.querySelector('.day-end-booking-mode'),
                            section.querySelector('.day-end-point-area'),
                        );
                        const startBadge = section.querySelector('.day-starts-at-label');
                        const endBadge = section.querySelector('.day-ends-at-label');
                        if (startBadge) startBadge.textContent = startLabel;
                        if (endBadge) endBadge.textContent = endLabel;
                        previousEndLabel = endLabel;
                    });
                };
                const recalcNoConnectorRebuild = async ({
                    skipAutoTravel = false
                } = {}) => {
                    syncDayPointOptionRules();
                    syncPointItemVisibility();
                    if (!skipAutoTravel) {
                        try {
                            await autoFillAllTravelMinutesFromMap();
                        } catch (error) {
                            if (error?.name !== 'AbortError') {
                                console.warn('Auto travel-time recalculation failed.', error);
                            }
                        }
                    }
                    await recalcAll();
                    reindex();
                    syncHotelStaysHidden();
                    updateDayEndpointBadges();
                    daySections.querySelectorAll('.day-section').forEach(updateDayPointTheme);
                    renderDayWizardTabs();
                    requestRenderItineraryMap();
                };
                const recalcNoConnectorRebuildSkipAuto = () => recalcNoConnectorRebuild({
                    skipAutoTravel: true
                });
                const recalc = async () => {
                    daySections.querySelectorAll('.day-section').forEach(rebuildTravelConnectors);
                    await recalcNoConnectorRebuild();
                };
                const clearEndPointValidationState = () => {
                    daySections.querySelectorAll('.day-end-point-select').forEach((select) => {
                        select.classList.remove('border-rose-500', 'focus:border-rose-500',
                            'focus:ring-rose-500');
                    });
                };
                const initSortable = (sec) => {
                    const container = sec.querySelector('.day-items');
                    if (!container || container.dataset.sortableInit || typeof Sortable === 'undefined') return;
                    Sortable.create(container, {
                        group: {
                            name: 'itinerary-day-items',
                            pull: true,
                            put: true,
                        },
                        animation: 200,
                        forceFallback: true,
                        fallbackOnBody: true,
                        fallbackTolerance: 8,
                        fallbackClass: 'schedule-row-fallback',
                        draggable: '.schedule-row:not(.schedule-row-template)',
                        handle: '.drag-handle',
                        ghostClass: 'schedule-row-ghost',
                        chosenClass: 'schedule-row-chosen',
                        onClone: (event) => {
                            const clone = event?.clone;
                            const item = event?.item;
                            if (!clone || !item) return;
                            const rect = item.getBoundingClientRect();
                            clone.style.width = `${Math.round(rect.width)}px`;
                            clone.style.height = `${Math.round(rect.height)}px`;
                        },
                        onEnd: () => recalc(),
                    });
                    container.dataset.sortableInit = '1';
                };
                const bindRow = (r) => {
                    bindAttractionAutocomplete(r);
                    bindActivityAutocomplete(r);
                    bindFnbAutocomplete(r);
                    updateScheduleRowTheme(r);
                    r.querySelector('.item-type')?.addEventListener('change', (e) => {
                        toggleType(r, e.target.value, true);
                        markRegionManualState(r, false);
                        syncRegionFromSelectedItem(r, true);
                        updateScheduleRowTheme(r);
                        recalc();
                    });
                    r.querySelector('.item-region')?.addEventListener('change', (event) => {
                        const value = String(event.target.value || '').trim();
                        markRegionManualState(r, value !== '');
                        const attractionSelect = r.querySelector('.item-attraction');
                        const attractionSearchInput = r.querySelector('.item-attraction-search');
                        const attractionDropdown = r.querySelector('.item-attraction-dropdown');
                        const activitySelect = r.querySelector('.item-activity');
                        const activitySearchInput = r.querySelector('.item-activity-search');
                        const activityDropdown = r.querySelector('.item-activity-dropdown');
                        const transferSelect = r.querySelector('.item-transfer');
                        const fnbSelect = r.querySelector('.item-fnb');
                        const fnbSearchInput = r.querySelector('.item-fnb-search');
                        const fnbDropdown = r.querySelector('.item-fnb-dropdown');
                        if (attractionSelect) attractionSelect.value = '';
                        if (attractionSearchInput) attractionSearchInput.value = '';
                        if (attractionDropdown) {
                            attractionDropdown.classList.add('hidden');
                            attractionDropdown.innerHTML = '';
                        }
                        setAttractionNotice(r, '', 'info');
                        if (activitySelect) activitySelect.value = '';
                        if (activitySearchInput) activitySearchInput.value = '';
                        if (activityDropdown) {
                            activityDropdown.classList.add('hidden');
                            activityDropdown.innerHTML = '';
                        }
                        setActivityNotice(r, '', 'info');
                        if (transferSelect) transferSelect.value = '';
                        if (fnbSelect) fnbSelect.value = '';
                        if (fnbSearchInput) fnbSearchInput.value = '';
                        if (fnbDropdown) {
                            fnbDropdown.classList.add('hidden');
                            fnbDropdown.innerHTML = '';
                        }
                        setFnbNotice(r, '', 'info');
                        recalcNoConnectorRebuild();
                    });
                    r.querySelector('.item-attraction')?.addEventListener('change', () => {
                        syncAttractionInputFromSelect(r);
                        syncRegionFromSelectedItem(r);
                        recalc();
                    });
                    r.querySelector('.item-activity')?.addEventListener('change', () => {
                        syncRegionFromSelectedItem(r);
                        recalc();
                    });
                    r.querySelector('.item-transfer')?.addEventListener('change', () => {
                        syncRegionFromSelectedItem(r);
                        recalc();
                    });
                    r.querySelector('.item-fnb')?.addEventListener('change', () => {
                        syncFnbInputFromSelect(r);
                        syncRegionFromSelectedItem(r);
                        recalc();
                    });
                    r.querySelector('.item-main-experience')?.addEventListener('change', () => {
                        const section = r.closest('.day-section');
                        syncMainExperienceSelection(section, r);
                        recalcNoConnectorRebuild();
                    });
                    r.querySelector('.item-break-duration')?.addEventListener('change', () => {
                        recalc();
                    });
                    r.querySelector('.remove-row')?.addEventListener('click', () => {
                        const section = r.closest('.day-section');
                        if (!section) return;
                        const activeRows = [...section.querySelectorAll('.schedule-row')]
                            .filter((row) => !row.classList.contains('schedule-row-template'));
                        if (activeRows.length <= 1) {
                            resetRowAsTemplate(r);
                        } else {
                            r.remove();
                        }
                        recalc();
                    });
                    toggleType(r, rowType(r), false);
                    if (String(r.querySelector('.item-region')?.value || '').trim() === '') {
                        markRegionManualState(r, false);
                        syncRegionFromSelectedItem(r);
                    } else {
                        markRegionManualState(r, true);
                    }
                    updateScheduleRowTheme(r);
                    syncRowTimeText(r);
                    applyFnbMealSlotFilter(r, { clearInvalidSelection: false });
                };
                const cloneRow = (sec, type, options = {}) => {
                    const silent = options && options.silent === true;
                    const durationMinutes = Number.parseInt(String(options?.durationMinutes ?? ''), 10);
                    const insertAfterRow = options?.insertAfterRow || null;
                    const src = sec.querySelector('.schedule-row');
                    if (!src) return;
                    const r = src.cloneNode(true);
                    r.classList.remove('hidden', 'schedule-row-template');
                    delete r.dataset.rowTemplate;
                    r.querySelector('.item-region').value = '';
                    markRegionManualState(r, false);
                    r.querySelector('.item-attraction').value = '';
                    const attractionSearchInput = r.querySelector('.item-attraction-search');
                    if (attractionSearchInput) attractionSearchInput.value = '';
                    const attractionDropdown = r.querySelector('.item-attraction-dropdown');
                    if (attractionDropdown) {
                        attractionDropdown.classList.add('hidden');
                        attractionDropdown.innerHTML = '';
                    }
                    setAttractionNotice(r, '', 'info');
                    r.querySelector('.item-activity').value = '';
                    const activitySearchInput = r.querySelector('.item-activity-search');
                    if (activitySearchInput) activitySearchInput.value = '';
                    const activityDropdown = r.querySelector('.item-activity-dropdown');
                    if (activityDropdown) {
                        activityDropdown.classList.add('hidden');
                        activityDropdown.innerHTML = '';
                    }
                    setActivityNotice(r, '', 'info');
                    const transferSelect = r.querySelector('.item-transfer');
                    if (transferSelect) transferSelect.value = '';
                    const fnbSelect = r.querySelector('.item-fnb');
                    const breakDurationSelect = r.querySelector('.item-break-duration');
                    if (fnbSelect) fnbSelect.value = '';
                    const fnbSearchInput = r.querySelector('.item-fnb-search');
                    if (fnbSearchInput) fnbSearchInput.value = '';
                    const fnbDropdown = r.querySelector('.item-fnb-dropdown');
                    if (fnbDropdown) {
                        fnbDropdown.classList.add('hidden');
                        fnbDropdown.innerHTML = '';
                    }
                    setFnbNotice(r, '', 'info');
                    r.querySelector('.item-pax').value = '1';
                    r.querySelector('.item-start').value = '';
                    r.querySelector('.item-end').value = '';
                    r.querySelector('.item-travel').value = '';
                    if (breakDurationSelect) breakDurationSelect.value = '30';
                    setTravelManualState(r.querySelector('.item-travel'), false);
                    r.querySelector('.item-order').value = '';
                    const mainCheckbox = r.querySelector('.item-main-experience');
                    if (mainCheckbox) mainCheckbox.checked = false;
                    const seq = r.querySelector('.item-seq-badge');
                    if (seq) seq.textContent = '-';
                    const dayItemsContainer = sec.querySelector('.day-items');
                    if (!dayItemsContainer) return;
                    if (type === 'break') {
                        const activeRows = [...dayItemsContainer.querySelectorAll('.schedule-row')]
                            .filter((row) => !row.classList.contains('schedule-row-template') && !row.classList.contains('hidden'));
                        const preferredAnchor = insertAfterRow && insertAfterRow.parentNode === dayItemsContainer
                            ? insertAfterRow
                            : null;
                        const lastNonBreakRow = [...activeRows].reverse().find((row) => !isBreakRow(row));
                        const anchorRow = preferredAnchor || lastNonBreakRow;
                        if (anchorRow && anchorRow.parentNode === dayItemsContainer) {
                            anchorRow.insertAdjacentElement('afterend', r);
                        } else {
                            dayItemsContainer.appendChild(r);
                        }
                    } else {
                        dayItemsContainer.appendChild(r);
                    }
                    bindRow(r);
                    toggleType(r, type, false);
                    if (type === 'break' && Number.isFinite(durationMinutes) && durationMinutes > 0) {
                        const breakDurationSelect = r.querySelector('.item-break-duration');
                        if (breakDurationSelect) {
                            const normalizedDuration = durationMinutes <= 45
                                ? '30'
                                : (durationMinutes <= 90 ? '60' : '120');
                            breakDurationSelect.value = normalizedDuration;
                        }
                    }
                    applyFnbMealSlotFilter(r, { clearInvalidSelection: false });
                    if (!silent) {
                        recalc();
                    }
                };
                const getNextItemType = (section) => {
                    const rows = [...(section?.querySelectorAll('.schedule-row') || [])];
                    const lastSelected = [...rows].reverse().find((row) => selected(row));
                    const currentType = rowType(lastSelected || rows[rows.length - 1]);
                    return ['attraction', 'activity', 'transfer', 'fnb'].includes(currentType) ? currentType : 'attraction';
                };
                const hasBreakRow = (section) => {
                    if (!section) return false;
                    return [...section.querySelectorAll('.schedule-row')]
                        .some((row) => !row.classList.contains('schedule-row-template') && !row.classList.contains('hidden') && rowType(row) === 'break');
                };
                const resolveBreakDurationMinutes = (startValue, endValue) => {
                    const startMinutes = toMin(String(startValue || ''));
                    const endMinutes = toMin(String(endValue || ''));
                    if (!Number.isFinite(startMinutes) || !Number.isFinite(endMinutes) || endMinutes <= startMinutes) {
                        return 30;
                    }
                    return endMinutes - startMinutes;
                };
                const restorePersistedBreakRows = () => {
                    let restoredCount = 0;
                    daySections.querySelectorAll('.day-section').forEach((section) => {
                        if (!section || hasBreakRow(section)) return;
                        const persistedBreakStart = String(section.querySelector('.day-break-start-time')?.value || '').trim();
                        const persistedBreakEnd = String(section.querySelector('.day-break-end-time')?.value || '').trim();
                        if (!/^\d{2}:\d{2}$/.test(persistedBreakStart) || !/^\d{2}:\d{2}$/.test(persistedBreakEnd)) return;

                        const activeNonBreakRows = [...section.querySelectorAll('.schedule-row')]
                            .filter((row) => !row.classList.contains('schedule-row-template') && !row.classList.contains('hidden') && !isBreakRow(row));
                        if (!activeNonBreakRows.length) return;

                        const breakStartMinutes = toMin(persistedBreakStart);
                        let anchorRow = activeNonBreakRows[0];
                        if (Number.isFinite(breakStartMinutes)) {
                            for (let index = 0; index < activeNonBreakRows.length; index++) {
                                const currentRow = activeNonBreakRows[index];
                                const currentEndMinutes = toMin(String(currentRow.querySelector('.item-end')?.value || ''));
                                const nextRow = activeNonBreakRows[index + 1] || null;
                                const nextStartMinutes = nextRow
                                    ? toMin(String(nextRow.querySelector('.item-start')?.value || ''))
                                    : null;
                                if (Number.isFinite(currentEndMinutes) && breakStartMinutes >= currentEndMinutes) {
                                    anchorRow = currentRow;
                                    if (!nextRow) break;
                                    if (!Number.isFinite(nextStartMinutes) || breakStartMinutes <= nextStartMinutes) {
                                        break;
                                    }
                                }
                            }
                        }

                        cloneRow(section, 'break', {
                            silent: true,
                            insertAfterRow: anchorRow,
                            durationMinutes: resolveBreakDurationMinutes(persistedBreakStart, persistedBreakEnd),
                        });
                        restoredCount += 1;
                    });
                    if (restoredCount > 0) {
                        recalcNoConnectorRebuildSkipAuto();
                    }
                };
                const syncDurationNights = ({
                    commitDays = false
                } = {}) => {
                    if (!durationNightsInput) return;
                    const rawDays = parseInt(String(durationInput.value ?? '').trim(), 10);
                    if (!Number.isFinite(rawDays) && !commitDays) {
                        return;
                    }
                    const days = clampDurationDays(Number.isFinite(rawDays) ? rawDays : MIN_DURATION_DAYS);
                    if (commitDays) {
                        durationInput.value = String(days);
                    }
                    const nights = deriveDurationNightsFromDays(days);
                    durationNightsInput.value = String(nights);
                };
                daySections.querySelectorAll('.day-section').forEach((sec) => {
                    sec.querySelectorAll('.schedule-row').forEach(bindRow);
                    sec.querySelector('.add-item')?.addEventListener('click', () => cloneRow(sec, getNextItemType(sec)));
                    sec.querySelector('.add-break-item')?.addEventListener('click', () => {
                        if (hasBreakRow(sec)) return;
                        cloneRow(sec, 'break');
                    });
                    bindTransportEvents(sec);
                    sec.querySelector('.day-start-point-type')?.addEventListener('change', () => {
                        updateDayPointTheme(sec);
                        syncPointItemVisibility();
                        recalcNoConnectorRebuild();
                    });
                    sec.querySelector('.day-start-point-item')?.addEventListener('change',
                    recalcNoConnectorRebuild);
                    sec.querySelector('.day-start-point-item')?.addEventListener('change', syncPointItemVisibility);
                    sec.querySelector('.day-start-room-select')?.addEventListener('change',
                        recalcNoConnectorRebuild);
                    sec.querySelector('.day-start-booking-mode')?.addEventListener('change', () => {
                        syncPointItemVisibility();
                        recalcNoConnectorRebuild();
                    });
                    sec.querySelector('.day-start-point-area')?.addEventListener('change',
                        recalcNoConnectorRebuild);
                    sec.querySelector('.day-start-room-count')?.addEventListener('input', recalcNoConnectorRebuild);
                    sec.querySelector('.day-end-point-type')?.addEventListener('change', () => {
                        updateDayPointTheme(sec);
                        syncPointItemVisibility();
                        recalcNoConnectorRebuild();
                    });
                    sec.querySelector('.day-end-point-select')?.addEventListener('change', (event) => {
                        event.target.classList.remove('border-rose-500', 'focus:border-rose-500',
                            'focus:ring-rose-500');
                        recalcNoConnectorRebuild();
                    });
                    sec.querySelector('.day-end-point-item')?.addEventListener('change', syncPointItemVisibility);
                    sec.querySelector('.day-end-point-area')?.addEventListener('change', recalcNoConnectorRebuild);
                    sec.querySelector('.day-end-room-select')?.addEventListener('change', recalcNoConnectorRebuild);
                    sec.querySelector('.day-end-booking-mode')?.addEventListener('change', () => {
                        syncPointItemVisibility();
                        recalcNoConnectorRebuild();
                    });
                    sec.querySelector('.day-end-room-count')?.addEventListener('input', recalcNoConnectorRebuild);
                    sec.querySelector('.day-start-travel')?.addEventListener('input', () => {
                        const startTravelInput = sec.querySelector('.day-start-travel');
                        setTravelManualState(startTravelInput, String(startTravelInput?.value || '').trim() !== '');
                        syncConnectorWarningStatesForSection(sec);
                        recalcNoConnectorRebuildSkipAuto();
                    });
                    sec.querySelector('.day-start-time')?.addEventListener('change', recalc);
                    initSortable(sec);
                    updateDayPointTheme(sec);
                    primeTravelManualStateForSection(sec);
                    syncConnectorWarningStatesForSection(sec);
                });
                document.addEventListener('click', (event) => {
                    const target = event.target instanceof HTMLElement ? event.target : null;
                    daySections.querySelectorAll('.schedule-row').forEach((row) => {
                        const { wrap: attractionWrap } = getAttractionElements(row);
                        if (attractionWrap && !(target && (target === attractionWrap || attractionWrap.contains(target)))) {
                            hideAttractionDropdown(row);
                        }
                        const { wrap } = getActivityElements(row);
                        if (!wrap) return;
                        if (target && (target === wrap || wrap.contains(target))) return;
                        hideActivityDropdown(row);
                    });
                });
                const closePlannerAutocompleteDropdowns = () => {
                    daySections.querySelectorAll('.schedule-row').forEach((row) => {
                        hideAttractionDropdown(row);
                        hideActivityDropdown(row);
                        hideFnbDropdown(row);
                    });
                };
                itineraryDestinationInput?.addEventListener('input', closePlannerAutocompleteDropdowns);
                itineraryDestinationInput?.addEventListener('change', closePlannerAutocompleteDropdowns);
                standardizeAllDaySectionVisuals();
                wizardStepChips.forEach((chip) => {
                    chip.addEventListener('click', () => {
                        const targetStep = clampWizardStep(chip.dataset.wizardStepChip || WIZARD_STEP_MIN);
                        if (targetStep > wizardStep) {
                            const validationResult = validateWizardUntilStep(targetStep - 1);
                            if (!validationResult.valid) {
                                handleWizardValidationFailure(validationResult);
                                return;
                            }
                        }
                        clearItineraryValidationNotice();
                        setWizardStep(targetStep);
                    });
                });
                wizardPrevButton?.addEventListener('click', () => {
                    setWizardStep(wizardStep - 1);
                });
                wizardNextButton?.addEventListener('click', () => {
                    const validationResult = validateWizardUntilStep(wizardStep);
                    if (!validationResult.valid) {
                        handleWizardValidationFailure(validationResult);
                        return;
                    }
                    clearItineraryValidationNotice();
                    setWizardStep(wizardStep + 1);
                });
                dayWizardPrevButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        setWizardDay(wizardActiveDay - 1);
                    });
                });
                dayWizardNextButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        setWizardDay(wizardActiveDay + 1);
                    });
                });
                dayWizardTabsContainers.forEach((container) => {
                    container.addEventListener('click', (event) => {
                        const target = event.target instanceof HTMLElement ? event.target.closest('[data-day-wizard-tab]') : null;
                        if (!target) return;
                        const selectedDay = Number.parseInt(String(target.dataset.dayWizardTab || ''), 10);
                        setWizardDay(selectedDay);
                    });
                });
                inquirySelect?.addEventListener('change', updateWizardReview);
                itineraryTitleInput?.addEventListener('input', updateWizardReview);
                itineraryDestinationInput?.addEventListener('input', updateWizardReview);
                itineraryDescriptionInput?.addEventListener('input', updateWizardReview);
                itineraryIncludeInput?.addEventListener('input', updateWizardReview);
                itineraryExcludeInput?.addEventListener('input', updateWizardReview);
                itineraryTermConditionsInput?.addEventListener('input', updateWizardReview);
                durationNightsInput?.addEventListener('input', updateWizardReview);
                daySections.addEventListener('change', updateWizardReview);
                daySections.addEventListener('input', updateWizardReview);
                durationInput.addEventListener('change', () => {
                    const rawDays = parseInt(String(durationInput.value ?? '').trim(), 10);
                    let d = clampDurationDays(Number.isFinite(rawDays) ? rawDays : MIN_DURATION_DAYS);
                    durationInput.value = String(d);
                    syncDurationNights({
                        commitDays: true
                    });
                    let secs = [...daySections.querySelectorAll('.day-section')];
                    for (let i = 1; i <= d; i++) {
                        if (!daySections.querySelector(`.day-section[data-day="${i}"]`) && secs.length) {
                            const c = secs[0].cloneNode(true);
                            resetClonedWysiwyg(c);
                            const sourceStartPointSelect = secs[0].querySelector('.day-start-point-item');
                            const sourceEndPointSelect = secs[0].querySelector('.day-end-point-item');
                            const cloneStartPointSelect = c.querySelector('.day-start-point-item');
                            const cloneEndPointSelect = c.querySelector('.day-end-point-item');
                            clonePointOptions(sourceStartPointSelect, cloneStartPointSelect);
                            clonePointOptions(sourceEndPointSelect, cloneEndPointSelect);
                            c.dataset.day = String(i);
                            const cloneDayTitle = c.querySelector('.day-title-label');
                            if (cloneDayTitle) cloneDayTitle.textContent = i18n.dayLabelPattern.replace(':day', String(i));
                            const cloneDayStartTime = c.querySelector('.day-start-time');
                            if (cloneDayStartTime) {
                                cloneDayStartTime.value = '';
                                cloneDayStartTime.name = `day_start_times[${i}]`;
                            }
                            const cloneDayEndTime = c.querySelector('.day-end-time');
                            if (cloneDayEndTime) cloneDayEndTime.value = '';
                            const cloneBreakStartTime = c.querySelector('.day-break-start-time');
                            if (cloneBreakStartTime) {
                                cloneBreakStartTime.value = '';
                                cloneBreakStartTime.name = `break_start_times[${i}]`;
                            }
                            const cloneBreakEndTime = c.querySelector('.day-break-end-time');
                            if (cloneBreakEndTime) {
                                cloneBreakEndTime.value = '';
                                cloneBreakEndTime.name = `break_end_times[${i}]`;
                            }
                            const cloneDayEndTimeText = c.querySelector('.day-end-time-endpoint-text');
                            if (cloneDayEndTimeText) cloneDayEndTimeText.textContent = '-';
                            const startsAtLabel = c.querySelector('.day-starts-at-label');
                            if (startsAtLabel) startsAtLabel.textContent = i18n.notSet;
                            const endsAtLabel = c.querySelector('.day-ends-at-label');
                            if (endsAtLabel) endsAtLabel.textContent = i18n.notSet;
                            const dayStartPointType = c.querySelector('.day-start-point-type');
                            if (dayStartPointType) {
                                dayStartPointType.name = `daily_start_point_types[${i}]`;
                                dayStartPointType.value = '';
                            }
                            const dayStartPointItem = c.querySelector('.day-start-point-item');
                            if (dayStartPointItem) {
                                dayStartPointItem.name = `daily_start_point_items[${i}]`;
                                dayStartPointItem.value = '';
                            }
                            const dayStartRoomSelect = c.querySelector('.day-start-room-select');
                            if (dayStartRoomSelect) {
                                dayStartRoomSelect.name = `daily_start_point_room_ids[${i}]`;
                                dayStartRoomSelect.value = '';
                                dayStartRoomSelect.disabled = true;
                            }
                            const dayStartRoomInput = c.querySelector('.day-start-room-count');
                            const dayStartRoomWrap = c.querySelector('.day-start-room-wrap');
                            const dayStartBookingSelect = c.querySelector('.day-start-booking-mode');
                            const dayStartBookingWrap = c.querySelector('.day-start-booking-wrap');
                            const dayStartItemWrap = c.querySelector('.day-start-item-wrap');
                            const dayStartAreaSelect = c.querySelector('.day-start-point-area');
                            const dayStartAreaWrap = c.querySelector('.day-start-area-wrap');
                            if (dayStartRoomInput) {
                                dayStartRoomInput.name = `daily_start_point_room_counts[${i}]`;
                                dayStartRoomInput.value = '1';
                                dayStartRoomInput.disabled = true;
                            }
                            if (dayStartBookingSelect) {
                                dayStartBookingSelect.name = `daily_start_hotel_booking_modes[${i}]`;
                                dayStartBookingSelect.value = 'arranged';
                                dayStartBookingSelect.disabled = true;
                            }
                            if (dayStartAreaSelect) {
                                dayStartAreaSelect.name = `daily_start_point_areas[${i}]`;
                                dayStartAreaSelect.value = '';
                                dayStartAreaSelect.disabled = true;
                            }
                            dayStartRoomWrap?.classList.add('hidden');
                            dayStartBookingWrap?.classList.add('hidden');
                            dayStartItemWrap?.classList.remove('hidden');
                            dayStartAreaWrap?.classList.add('hidden');
                            const dayEndPointType = c.querySelector('.day-end-point-type');
                            if (dayEndPointType) {
                                dayEndPointType.name = `daily_end_point_types[${i}]`;
                                dayEndPointType.value = '';
                            }
                            const dayEndPointSelect = c.querySelector('.day-end-point-item');
                            if (dayEndPointSelect) {
                                dayEndPointSelect.name = `daily_end_point_items[${i}]`;
                                dayEndPointSelect.value = '';
                            }
                            const dayEndAreaSelect = c.querySelector('.day-end-point-area');
                            if (dayEndAreaSelect) {
                                dayEndAreaSelect.name = `daily_end_point_areas[${i}]`;
                                dayEndAreaSelect.value = '';
                                dayEndAreaSelect.disabled = true;
                            }
                            const dayEndRoomSelect = c.querySelector('.day-end-room-select');
                            if (dayEndRoomSelect) {
                                dayEndRoomSelect.name = `daily_end_point_room_ids[${i}]`;
                                dayEndRoomSelect.value = '';
                                dayEndRoomSelect.disabled = true;
                            }
                            const dayEndBookingSelect = c.querySelector('.day-end-booking-mode');
                            if (dayEndBookingSelect) {
                                dayEndBookingSelect.name = `daily_end_hotel_booking_modes[${i}]`;
                                dayEndBookingSelect.value = 'arranged';
                                dayEndBookingSelect.disabled = true;
                            }
                            const dayEndRoomInput = c.querySelector('.day-end-room-count');
                            const dayEndRoomWrap = c.querySelector('.day-end-room-wrap');
                            const dayEndBookingWrap = c.querySelector('.day-end-booking-wrap');
                            const dayEndItemWrap = c.querySelector('.day-end-item-wrap');
                            const dayEndAreaWrap = c.querySelector('.day-end-area-wrap');
                            if (dayEndRoomInput) {
                                dayEndRoomInput.name = `daily_end_point_room_counts[${i}]`;
                                dayEndRoomInput.value = '1';
                                dayEndRoomInput.disabled = true;
                            }
                            dayEndRoomWrap?.classList.add('hidden');
                            dayEndBookingWrap?.classList.add('hidden');
                            dayEndItemWrap?.classList.remove('hidden');
                            dayEndAreaWrap?.classList.add('hidden');
                            const dayStartTravelInput = c.querySelector('.day-start-travel');
                            if (dayStartTravelInput) {
                                dayStartTravelInput.name = `day_start_travel_minutes[${i}]`;
                                dayStartTravelInput.value = '';
                                setTravelManualState(dayStartTravelInput, false);
                            }
                            const dayMainExperienceType = c.querySelector('.day-main-experience-type');
                            if (dayMainExperienceType) {
                                dayMainExperienceType.name = `daily_main_experience_types[${i}]`;
                                dayMainExperienceType.value = '';
                            }
                            const dayMainExperienceItem = c.querySelector('.day-main-experience-item');
                            if (dayMainExperienceItem) {
                                dayMainExperienceItem.name = `daily_main_experience_items[${i}]`;
                                dayMainExperienceItem.value = '';
                            }
                            const dayTransportRows = [...c.querySelectorAll('.day-transport-row')];
                            dayTransportRows.slice(1).forEach((row) => row.remove());
                            const firstTransportRow = c.querySelector('.day-transport-row');
                            if (firstTransportRow) {
                                const firstTransportUnit = firstTransportRow.querySelector('.day-transport-unit');
                                const firstTransportDay = firstTransportRow.querySelector('.day-transport-day');
                                if (firstTransportUnit) {
                                    firstTransportUnit.value = '';
                                }
                                if (firstTransportDay) {
                                    firstTransportDay.value = String(i);
                                }
                            }
                            // Keep "Day Start Point -> first item" connector.
                            // Only remove connectors inside schedule rows so they can be rebuilt safely.
                            c.querySelectorAll('.day-items .travel-connector').forEach((el) => el.remove());
                            const rows = [...c.querySelectorAll('.schedule-row')];
                            rows.slice(1).forEach((r) => r.remove());
                            const r = c.querySelector('.schedule-row');
                            if (r) {
                                r.querySelector('.item-day').value = String(i);
                                resetRowAsTemplate(r);
                            }
                            const dayItems = c.querySelector('.day-items');
                            if (dayItems) delete dayItems.dataset.sortableInit;
                            // Reset per-section binding flags copied from cloned day section.
                            delete c.dataset.transportBound;
                            daySections.appendChild(c);
                            c.querySelectorAll('.schedule-row').forEach(bindRow);
                            c.querySelector('.add-item')?.addEventListener('click', () => cloneRow(c, getNextItemType(c)));
                            c.querySelector('.add-break-item')?.addEventListener('click', () => {
                                if (hasBreakRow(c)) return;
                                cloneRow(c, 'break');
                            });
                            bindTransportEvents(c);
                            c.querySelector('.day-start-point-type')?.addEventListener('change', () => {
                                syncPointItemVisibility();
                                recalcNoConnectorRebuild();
                            });
                            c.querySelector('.day-start-point-item')?.addEventListener('change',
                                recalcNoConnectorRebuild);
                            c.querySelector('.day-start-point-item')?.addEventListener('change',
                                syncPointItemVisibility);
                            c.querySelector('.day-start-room-select')?.addEventListener('change',
                                recalcNoConnectorRebuild);
                            c.querySelector('.day-start-booking-mode')?.addEventListener('change',
                                () => {
                                    syncPointItemVisibility();
                                    recalcNoConnectorRebuild();
                                });
                            c.querySelector('.day-start-point-area')?.addEventListener('change',
                                (event) => {
                                    event.target.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                                    recalcNoConnectorRebuild();
                                });
                            c.querySelector('.day-start-room-count')?.addEventListener('input',
                                recalcNoConnectorRebuild);
                            c.querySelector('.day-end-point-type')?.addEventListener('change', () => {
                                syncPointItemVisibility();
                                recalcNoConnectorRebuild();
                            });
                            c.querySelector('.day-end-point-select')?.addEventListener('change', (event) => {
                                event.target.classList.remove('border-rose-500', 'focus:border-rose-500',
                                    'focus:ring-rose-500');
                                recalcNoConnectorRebuild();
                            });
                            c.querySelector('.day-end-point-item')?.addEventListener('change',
                                syncPointItemVisibility);
                            c.querySelector('.day-end-point-area')?.addEventListener('change',
                                (event) => {
                                    event.target.classList.remove('border-rose-500', 'focus:border-rose-500', 'focus:ring-rose-500');
                                    recalcNoConnectorRebuild();
                                });
                            c.querySelector('.day-end-room-select')?.addEventListener('change',
                                recalcNoConnectorRebuild);
                            c.querySelector('.day-end-booking-mode')?.addEventListener('change',
                                () => {
                                    syncPointItemVisibility();
                                    recalcNoConnectorRebuild();
                                });
                            c.querySelector('.day-end-room-count')?.addEventListener('input',
                                recalcNoConnectorRebuild);
                            c.querySelector('.day-start-travel')?.addEventListener('input', () => {
                                const startTravelInput = c.querySelector('.day-start-travel');
                                setTravelManualState(startTravelInput, String(startTravelInput?.value || '').trim() !== '');
                                syncConnectorWarningStatesForSection(c);
                                recalcNoConnectorRebuildSkipAuto();
                            });
                            c.querySelector('.day-start-time')?.addEventListener('change', recalc);
                            initSortable(c);
                            standardizeDaySectionVisual(c);
                            primeTravelManualStateForSection(c);
                            syncConnectorWarningStatesForSection(c);
                        }
                    } [...daySections.querySelectorAll('.day-section')].forEach((s) => {
                        if (Number(s.dataset.day) > d) s.remove();
                    });
                    standardizeAllDaySectionVisuals();
                    reindexTransportRows();
                    recalc();
                    syncWizardAfterDurationChange();
                });
                durationInput.addEventListener('blur', () => {
                    syncDurationNights({
                        commitDays: true
                    });
                });
                durationInput.addEventListener('input', () => {
                    syncDurationNights({
                        commitDays: true
                    });
                });
                durationNightsInput?.addEventListener('change', syncDurationNights);
                durationNightsInput?.addEventListener('input', syncDurationNights);
                syncDurationNights({
                    commitDays: true
                });
                refreshRequiredAsterisks();
                const showItineraryValidationNotice = (message) => {
                    if (!form) return;
                    let box = form.querySelector('[data-itinerary-validation-notice]');
                    if (!box) {
                        box = document.createElement('div');
                        box.setAttribute('data-itinerary-validation-notice', '1');
                        box.className = 'mb-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300';
                        form.prepend(box);
                    }
                    box.textContent = message;
                    runBlinkFeedback([box], 'itinerary-validation-blink-notice');
                };
                const clearItineraryValidationNotice = () => {
                    if (!form) return;
                    const box = form.querySelector('[data-itinerary-validation-notice]');
                    if (box) box.remove();
                };
                const getDayPlannerRows = (section) => [...section.querySelectorAll('.schedule-row')];
                const validateSinglePlannerDay = (section) => {
                    const day = Number.parseInt(String(section.dataset.day || '0'), 10) || 1;
                    const validatePoint = (pointKind) => {
                        const typeSelect = section.querySelector(pointKind === 'start' ? '.day-start-point-type' : '.day-end-point-type');
                        const itemSelect = section.querySelector(pointKind === 'start' ? '.day-start-point-item' : '.day-end-point-item');
                        const modeSelect = section.querySelector(pointKind === 'start' ? '.day-start-booking-mode' : '.day-end-booking-mode');
                        const areaSelect = section.querySelector(pointKind === 'start' ? '.day-start-point-area' : '.day-end-point-area');
                        if (!typeSelect) return null;
                        clearValidationFieldState(typeSelect);
                        clearValidationFieldState(itemSelect);
                        clearValidationFieldState(areaSelect);
                        const type = String(typeSelect.value || '').trim();
                        if (type === '') {
                            markValidationFieldState(typeSelect);
                            return {
                                step: 2,
                                day,
                                field: typeSelect,
                                message: pointKind === 'start'
                                    ? normalizeValidationMessage(i18n.incompleteReasonStartPoint, @json(ui_phrase('Start point is not fully configured.')))
                                    : normalizeValidationMessage(i18n.incompleteReasonEndPoint, @json(ui_phrase('End point is not fully configured.'))),
                            };
                        }
                        if (type === 'airport' && itemSelect && !itemSelect.disabled && String(itemSelect.value || '').trim() === '') {
                            markValidationFieldState(itemSelect);
                            return {
                                step: 2,
                                day,
                                field: itemSelect,
                                message: pointKind === 'start'
                                    ? normalizeValidationMessage(i18n.incompleteReasonStartPoint, @json(ui_phrase('Start point is not fully configured.')))
                                    : normalizeValidationMessage(i18n.incompleteReasonEndPoint, @json(ui_phrase('End point is not fully configured.'))),
                            };
                        }
                        if (type === 'hotel') {
                            const mode = String(modeSelect?.value || '').trim().toLowerCase();
                            if (isSelfBookedHotelMode(mode)) {
                                if (areaSelect && !areaSelect.disabled && String(areaSelect.value || '').trim() === '') {
                                    markValidationFieldState(areaSelect);
                                    return {
                                        step: 2,
                                        day,
                                        field: areaSelect,
                                        message: pointKind === 'start'
                                            ? normalizeValidationMessage(String(i18n.selfBookedStartAreaRequired || '').replace(':day', String(day)), @json(ui_phrase('Please select Hotel Area for self-booked hotel.')))
                                            : normalizeValidationMessage(String(i18n.selfBookedEndAreaRequired || '').replace(':day', String(day)), @json(ui_phrase('Please select Hotel Area for self-booked hotel.'))),
                                    };
                                }
                            } else if (itemSelect && !itemSelect.disabled && String(itemSelect.value || '').trim() === '') {
                                markValidationFieldState(itemSelect);
                                return {
                                    step: 2,
                                    day,
                                    field: itemSelect,
                                    message: pointKind === 'start'
                                        ? normalizeValidationMessage(i18n.incompleteReasonStartPoint, @json(ui_phrase('Start point is not fully configured.')))
                                        : normalizeValidationMessage(i18n.incompleteReasonEndPoint, @json(ui_phrase('End point is not fully configured.'))),
                                };
                            }
                        }
                        return null;
                    };
                    const startPointIssue = validatePoint('start');
                    if (startPointIssue) return { valid: false, issue: startPointIssue };
                    const endPointIssue = validatePoint('end');
                    if (endPointIssue) return { valid: false, issue: endPointIssue };

                    const selectedRows = [...section.querySelectorAll('.schedule-row')]
                        .filter((row) =>
                            !row.classList.contains('schedule-row-template')
                            && !row.classList.contains('hidden')
                            && selected(row));
                    if (selectedRows.length > 0) {
                        const dayStartConnectorInput = section.querySelector('.day-start-travel');
                        if (dayStartConnectorInput instanceof HTMLElement) {
                            clearValidationFieldState(dayStartConnectorInput);
                            if (String(dayStartConnectorInput.value || '').trim() === '') {
                                markValidationFieldState(dayStartConnectorInput);
                                return {
                                    valid: false,
                                    issue: {
                                        step: 2,
                                        day,
                                        field: dayStartConnectorInput,
                                        message: normalizeValidationMessage(i18n.incompleteReasonConnector, @json(__('itinerary_form.validation.connector_incomplete'))),
                                    },
                                };
                            }
                        }

                        for (const row of selectedRows) {
                            if (isBreakRow(row)) continue;
                            const hiddenConnectorInput = row.querySelector('.item-travel');
                            if (!(hiddenConnectorInput instanceof HTMLElement)) continue;
                            const visibleConnectorInput = row.nextElementSibling?.classList?.contains('travel-connector')
                                ? row.nextElementSibling.querySelector('.travel-connector-input')
                                : null;
                            if (visibleConnectorInput instanceof HTMLElement) {
                                clearValidationFieldState(visibleConnectorInput);
                            }
                            clearValidationFieldState(hiddenConnectorInput);
                            if (String(hiddenConnectorInput.value || '').trim() === '') {
                                if (visibleConnectorInput instanceof HTMLElement) {
                                    markValidationFieldState(visibleConnectorInput);
                                } else {
                                    markValidationFieldState(hiddenConnectorInput);
                                }
                                return {
                                    valid: false,
                                    issue: {
                                        step: 2,
                                        day,
                                        field: visibleConnectorInput instanceof HTMLElement ? visibleConnectorInput : hiddenConnectorInput,
                                        message: normalizeValidationMessage(i18n.incompleteReasonConnector, @json(__('itinerary_form.validation.connector_incomplete'))),
                                    },
                                };
                            }
                        }
                    }

                    return { valid: true };
                };
                const validateWizardStepTwoDetailed = () => {
                    const sections = normalizeWizardDaySections();
                    for (const section of sections) {
                        const result = validateSinglePlannerDay(section);
                        if (!result.valid) return result;
                    }
                    return { valid: true };
                };
                const validateWizardUntilStep = (targetStep) => {
                    const parsedStep = clampWizardStep(targetStep);
                    if (parsedStep >= 1) {
                        const stepOne = validateWizardStepOneDetailed();
                        if (!stepOne.valid) return stepOne;
                    }
                    if (parsedStep >= 2) {
                        const stepTwo = validateWizardStepTwoDetailed();
                        if (!stepTwo.valid) return stepTwo;
                    }
                    return { valid: true };
                };
                const handleWizardValidationFailure = (result) => {
                    if (!result || result.valid !== false || !result.issue) return;
                    const issue = result.issue;
                    const issueStep = clampWizardStep(issue.step || WIZARD_STEP_MIN);
                    clearItineraryValidationNotice();
                    setWizardStep(issueStep);
                    if (issueStep === 2 && Number.isFinite(Number(issue.day))) {
                        setWizardDay(Number(issue.day));
                    }
                    showItineraryValidationNotice(normalizeValidationMessage(issue.message, @json(ui_phrase('Please complete required data before continuing.'))));
                    window.setTimeout(() => {
                        focusValidationIssue(issue);
                    }, 180);
                };
                let isSubmittingItineraryForm = false;
                form?.addEventListener('submit', (e) => {
                    if (isSubmittingItineraryForm) {
                        return;
                    }
                    e.preventDefault();
                    clearItineraryValidationNotice();
                    const validationResult = validateWizardUntilStep(WIZARD_STEP_MAX);
                    if (!validationResult.valid) {
                        handleWizardValidationFailure(validationResult);
                        return;
                    }
                    isSubmittingItineraryForm = true;
                    reindex();
                    if (dayPointsPayloadInput) {
                        dayPointsPayloadInput.value = buildDayPointsPayload();
                    }
                    syncDayPointOptionRules();
                    syncPointItemVisibility();
                    syncHotelStaysHidden();
                    prepareDayPointFieldsForSubmit();
                    clearEndPointValidationState();
                    HTMLFormElement.prototype.submit.call(form);
                });
                restorePersistedBreakRows();
                recalc();
                normalizeWizardDaySections().forEach((section) => {
                    syncConnectorWarningStatesForSection(section);
                });
                const initialWizardStep = (() => {
                    const firstError = wizardRoot?.querySelector('[data-wizard-step] .text-rose-600');
                    if (!firstError) return WIZARD_STEP_MIN;
                    const parentStep = firstError.closest('[data-wizard-step]');
                    return parentStep ? clampWizardStep(parentStep.dataset.wizardStep || WIZARD_STEP_MIN) : WIZARD_STEP_MIN;
                })();
                setWizardStep(initialWizardStep);
                syncWizardAfterDurationChange();
            })
            ();
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const wizardRoot = document.querySelector('[data-itinerary-wizard]');
                if (!wizardRoot) return;

                const reviewTourHighlightsEl = wizardRoot.querySelector('[data-wizard-review-tour-highlights]');
                const tourHighlightsTextarea = wizardRoot.querySelector('textarea[name="tour_highlights"]');

                if (!reviewTourHighlightsEl || !tourHighlightsTextarea) return;

                const nl2br = (str) => {
                    if (typeof str === 'undefined' || str === null) {
                        return '';
                    }
                    return (str + '').replace(/([^>])\n/g, '$1<br/>');
                }

                const observer = new MutationObserver((mutationsList, observer) => {
                    for(const mutation of mutationsList) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                            const step4Panel = wizardRoot.querySelector('[data-wizard-step="4"]');
                            if (step4Panel && !step4Panel.classList.contains('hidden')) {
                                const tourHighlights = tourHighlightsTextarea.value.trim();
                                reviewTourHighlightsEl.innerHTML = tourHighlights ? nl2br(tourHighlights) : '-';
                            }
                        }
                    }
                });

                const step4Panel = wizardRoot.querySelector('[data-wizard-step="4"]');
                if(step4Panel) {
                    observer.observe(step4Panel, { attributes: true });
                }
            });
        </script>
    @endpush
@endonce

@once
    @push('scripts')
        <script>
            (function() {
                const destinationInput = document.getElementById('itinerary-destination');
                const destinationDropdown = document.getElementById('itinerary-destination-dropdown');
                if (!destinationInput || !destinationDropdown) return;

                const normalize = (value) => String(value || '').toLowerCase().trim();
                const endpoint = destinationInput.dataset.endpoint || '';
                const suggestionCache = new Map();
                let fetchToken = 0;
                let activeIndex = -1;

                const debounce = (fn, wait = 250) => {
                    let timer = null;
                    return (...args) => {
                        if (timer) clearTimeout(timer);
                        timer = setTimeout(() => fn(...args), wait);
                    };
                };

                const hideDropdown = () => {
                    destinationDropdown.classList.add('hidden');
                    destinationDropdown.innerHTML = '';
                    activeIndex = -1;
                };

                const setActiveItem = (idx) => {
                    const options = destinationDropdown.querySelectorAll('[data-destination-value]');
                    options.forEach((node, nodeIndex) => {
                        const active = nodeIndex === idx;
                        node.classList.toggle('bg-indigo-50', active);
                        node.classList.toggle('dark:bg-indigo-900/30', active);
                    });
                    activeIndex = idx;
                };

                const selectSuggestion = (value) => {
                    destinationInput.value = value;
                    hideDropdown();
                    destinationInput.dispatchEvent(new Event('change', {
                        bubbles: true
                    }));
                };

                const renderSuggestions = (items) => {
                    if (!items.length) {
                        hideDropdown();
                        return;
                    }
                    let html = '';
                    items.forEach((item, idx) => {
                        const safeValue = String(item).replace(/&/g, '&amp;').replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                        html +=
                            `<button type="button" data-index="${idx}" data-destination-value="${safeValue}"  class="block w-full rounded-md px-3 py-2 text-left text-sm text-gray-700 hover:bg-indigo-50 dark:text-gray-100 dark:hover:bg-indigo-900/30">${safeValue}</button>`;
                    });
                    destinationDropdown.innerHTML = html;
                    destinationDropdown.classList.remove('hidden');
                    destinationDropdown.style.display = '';
                    setActiveItem(-1);
                };

                const getSuggestionCacheKey = (keyword) => normalize(keyword);
                const filterCachedSuggestions = (keyword) => {
                    const key = getSuggestionCacheKey(keyword);
                    if (suggestionCache.has(key)) {
                        return suggestionCache.get(key);
                    }

                    const allSuggestions = suggestionCache.get('');
                    if (!allSuggestions || !key) {
                        return [];
                    }

                    return allSuggestions.filter((item) => normalize(item).includes(key));
                };
                const renderCachedSuggestions = (keyword) => {
                    const items = filterCachedSuggestions(keyword);
                    if (items.length) {
                        renderSuggestions(items);
                    } else {
                        hideDropdown();
                    }
                };

                const fetchSuggestions = async (keyword) => {
                    if (!endpoint) return;
                    const rawKeyword = String(keyword || '').trim();
                    const cacheKey = getSuggestionCacheKey(rawKeyword);
                    if (suggestionCache.has(cacheKey)) {
                        renderSuggestions(suggestionCache.get(cacheKey));
                    }
                    const token = ++fetchToken;
                    const params = new URLSearchParams({
                        q: rawKeyword,
                    });
                    try {
                        const response = await fetch(`${endpoint}?${params.toString()}`, {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                Accept: 'application/json',
                            },
                        });
                        if (!response.ok) {
                            if (token === fetchToken) {
                                hideDropdown();
                            }
                            return;
                        }
                        const payload = await response.json();
                        if (token !== fetchToken) return;
                        const items = Array.isArray(payload?.data) ? payload.data : [];
                        suggestionCache.set(cacheKey, items);
                        renderSuggestions(items);
                    } catch (_) {
                        if (token === fetchToken) {
                            hideDropdown();
                        }
                    }
                };

                const matchesDestination = (option, keyword) => {
                    if (!keyword) return true;
                    const city = normalize(option.dataset.city);
                    const province = normalize(option.dataset.province);
                    const location = normalize(option.dataset.location);
                    const destination = normalize(option.dataset.destination);
                    const keywords = String(keyword || '')
                        .split(',')
                        .map((part) => normalize(part))
                        .filter((part) => part !== '');
                    if (keywords.length === 0) return true;
                    return keywords.some((key) =>
                        city.includes(key) ||
                        province.includes(key) ||
                        location.includes(key) ||
                        destination.includes(key)
                    );
                };
                const matchesRegion = (option, regionKeyword) => {
                    if (!regionKeyword) return true;
                    const city = normalize(option.dataset.city);
                    const province = normalize(option.dataset.province);
                    const location = normalize(option.dataset.location);
                    return city.includes(regionKeyword)
                        || province.includes(regionKeyword)
                        || location.includes(regionKeyword);
                };
                const mealPeriodOptions = @json($mealPeriodOptions);
                const mealPeriodKeys = Object.keys(mealPeriodOptions);
                const normalizeMealPeriodToken = (value) =>
                    String(value || '')
                        .toLowerCase()
                        .trim()
                        .replace(/tea[\s_-]*time/g, 'tea_time')
                        .replace(/-/g, '_');
                const normalizeMealTokens = (value) =>
                    normalizeMealPeriodToken(value)
                        .split(/[\s,;\/|]+/g)
                        .map((item) => normalizeMealPeriodToken(item))
                        .filter((item) => mealPeriodKeys.includes(item));
                const resolveMealSlotFromTimeValue = (value) => {
                    const raw = String(value || '').trim();
                    if (!/^\d{2}:\d{2}$/.test(raw)) return null;
                    const hour = parseInt(raw.slice(0, 2), 10);
                    const minute = parseInt(raw.slice(3, 5), 10);
                    if (!Number.isFinite(hour) || !Number.isFinite(minute)) return null;
                    const minutes = (hour * 60) + minute;
                    if (minutes < 11 * 60) return 'breakfast';
                    if (minutes < 15 * 60) return 'lunch';
                    if (minutes < 17 * 60) return 'tea_time';
                    return 'dinner';
                };
                const matchesMealAvailability = (select, option, row) => {
                    if (!select.classList.contains('item-fnb')) return true;
                    const mealSlot = resolveMealSlotFromTimeValue(row?.querySelector('.item-start')?.value || '');
                    if (!mealSlot) return true;
                    const tokens = normalizeMealTokens(option.dataset.mealPeriod || '');
                    if (!tokens.length) return false;
                    return tokens.includes(mealSlot);
                };

                const applyFilterToSelect = (select) => {
                    if (!select) return;
                    const keyword = normalize(destinationInput.value);
                    const row = select.closest('.schedule-row');
                    const regionKeyword = normalize(row?.querySelector('.item-region')?.value || '');
                    const selectedValue = select.value;
                    const ignoreDestinationFilter = select.classList.contains('item-transfer');
                    Array.from(select.options).forEach((option, idx) => {
                        if (idx === 0) {
                            option.hidden = false;
                            option.disabled = false;
                            return;
                        }
                        const selected = option.value === selectedValue;
                        const visible = (
                            (ignoreDestinationFilter || matchesDestination(option, keyword)) &&
                            matchesRegion(option, regionKeyword) &&
                            matchesMealAvailability(select, option, row)
                        );
                        option.hidden = !visible && !selected;
                        option.disabled = !visible && !selected;
                    });
                };
                const applyFilterToAreaSelect = (select) => {
                    if (!select) return;
                    const keyword = normalize(destinationInput.value);
                    const selectedValue = String(select.value || '');
                    let hasVisibleSelected = false;
                    Array.from(select.options).forEach((option, idx) => {
                        if (idx === 0) {
                            option.hidden = false;
                            return;
                        }
                        const visible = matchesDestination(option, keyword);
                        option.hidden = !visible;
                        if (visible && option.value === selectedValue) {
                            hasVisibleSelected = true;
                        }
                    });
                    if (selectedValue !== '' && !hasVisibleSelected) {
                        select.value = '';
                    }
                };
                const applyFilterToRegionSelect = (select) => {
                    if (!select) return;
                    const keyword = normalize(destinationInput.value);
                    const selectedValue = String(select.value || '');
                    let hasVisibleSelected = selectedValue === '';
                    Array.from(select.options).forEach((option, idx) => {
                        if (idx === 0) {
                            option.hidden = false;
                            option.disabled = false;
                            return;
                        }
                        const visible = matchesDestination(option, keyword);
                        const selected = option.value === selectedValue;
                        option.hidden = !visible;
                        option.disabled = !visible;
                        if (visible && selected) {
                            hasVisibleSelected = true;
                        }
                    });
                    if (selectedValue !== '' && !hasVisibleSelected) {
                        select.value = '';
                    }
                };

                const applyDestinationFilter = () => {
                    document.querySelectorAll('.item-region')
                        .forEach(applyFilterToRegionSelect);
                    document.querySelectorAll(
                            '.item-attraction, .item-activity, .item-transfer, .item-fnb, .day-transport-unit'
                            )
                        .forEach(applyFilterToSelect);
                    document.querySelectorAll('.day-start-point-area, .day-end-point-area')
                        .forEach(applyFilterToAreaSelect);
                };

                const fetchSuggestionsDebounced = debounce((keyword) => {
                    fetchSuggestions(keyword);
                }, 120);

                destinationInput.addEventListener('input', () => {
                    fetchToken += 1;
                    const keyword = destinationInput.value.trim();
                    renderCachedSuggestions(keyword);
                    applyDestinationFilter();
                    syncPointItemVisibility();
                    fetchSuggestionsDebounced(keyword);
                });
                destinationInput.addEventListener('change', () => {
                    applyDestinationFilter();
                    syncPointItemVisibility();
                });
                document.addEventListener('change', (event) => {
                    if (event.target.matches('.day-start-point-type, .day-end-point-type, .item-region, .item-type')) {
                        applyDestinationFilter();
                        syncPointItemVisibility();
                    }
                });
                destinationInput.addEventListener('focus', () => {
                    fetchSuggestions(destinationInput.value.trim());
                });
                destinationInput.addEventListener('click', () => {
                    fetchSuggestions(destinationInput.value.trim());
                });
                destinationInput.addEventListener('keydown', (event) => {
                    const options = destinationDropdown.querySelectorAll('[data-destination-value]');
                    if (!options.length) return;

                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        const next = activeIndex < options.length - 1 ? activeIndex + 1 : 0;
                        setActiveItem(next);
                        return;
                    }
                    if (event.key === 'ArrowUp') {
                        event.preventDefault();
                        const next = activeIndex > 0 ? activeIndex - 1 : options.length - 1;
                        setActiveItem(next);
                        return;
                    }
                    if (event.key === 'Enter') {
                        if (activeIndex >= 0 && options[activeIndex]) {
                            event.preventDefault();
                            selectSuggestion(options[activeIndex].dataset.destinationValue || '');
                        } else {
                            hideDropdown();
                        }
                        return;
                    }
                    if (event.key === 'Escape') {
                        hideDropdown();
                    }
                });

                destinationDropdown.addEventListener('click', (event) => {
                    const target = event.target.closest('[data-destination-value]');
                    if (!target) return;
                    selectSuggestion(target.dataset.destinationValue || '');
                });

                document.addEventListener('click', (event) => {
                    if (event.target === destinationInput) return;
                    if (destinationDropdown.contains(event.target)) return;
                    hideDropdown();
                });

                const observer = new MutationObserver(() => {
                    applyDestinationFilter();
                });
                observer.observe(document.body, {
                    childList: true,
                    subtree: true
                });

                applyDestinationFilter();
            })
            ();
        </script>
@endpush
@endonce
