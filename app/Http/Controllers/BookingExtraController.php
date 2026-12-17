<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Services\BookingServiceCatalog;
use App\Services\BookingExtraService;
use App\Support\BookingServiceDateResolver;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingExtraController extends Controller
{
    public function create(Booking $booking, BookingServiceCatalog $catalog)
    {
        $this->authorize('update', $booking);
        if ($booking->isLockedForChanges()) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('This booking is finalized and cannot be changed.'));
        }

        $booking->load('quotation.itinerary');
        $extraItems = $booking->items()
            ->whereJsonContains('serviceable_meta->origin', 'booking_extra')
            ->with(['vendor:id,name', 'latestBookingLog'])
            ->latest('id')
            ->get();
        $extraCharges = $booking->adjustments()
            ->where('type', 'extra_charge')
            ->whereIn('status', ['approved', 'applied'])
            ->with('generatedInvoice')
            ->latest('id')
            ->get()
            ->filter(fn ($adjustment) => data_get($adjustment->metadata, 'source') === 'booking_extras')
            ->values();

        $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $currencySymbol = \App\Support\Currency::symbol($currencyCode, $booking->quotation?->currency_symbol);
        $serviceCategories = $catalog->categories();
        $durationDays = max(1, (int) ($booking->quotation?->duration_days ?? $booking->quotation?->itinerary?->duration_days ?? 1));
        $serviceDayOptions = collect(range(1, $durationDays))->mapWithKeys(function (int $dayNumber) use ($booking): array {
            $date = BookingServiceDateResolver::resolve($booking->travel_date, $dayNumber);
            return [$dayNumber => $date?->toDateString()];
        });
        return view('modules.bookings.extras.create', compact(
            'booking', 'extraItems', 'extraCharges', 'serviceCategories', 'serviceDayOptions', 'currencyCode', 'currencySymbol'
        ));
    }

    public function catalog(Request $request, Booking $booking, BookingServiceCatalog $catalog)
    {
        $this->authorize('update', $booking);
        $booking->loadMissing('quotation');
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys($catalog->categories()))],
            'q' => ['nullable', 'string', 'max:80'],
            'service_date' => ['nullable', 'date'],
        ]);

        $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')) ?: 'IDR';
        $exchangeRate = \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);
        $items = $catalog->search(
            (string) $validated['category'],
            (string) ($validated['q'] ?? ''),
            $validated['service_date'] ?? null
        )->map(function (array $item) use ($currencyCode, $exchangeRate): array {
            $item['default_price'] = round((float) $item['default_price_idr'] / $exchangeRate, 2);
            $item['currency_code'] = $currencyCode;
            unset($item['default_price_idr']);

            return $item;
        });

        return response()->json(['items' => $items]);
    }

    public function store(Request $request, Booking $booking, BookingExtraService $service)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'kind' => ['required', Rule::in(['scheduled_service', 'operational_service', 'additional_charge'])],
            'description' => ['required_if:kind,additional_charge', 'nullable', 'string', 'max:255'],
            'day_number' => ['required_if:kind,additional_charge', 'required_if:kind,scheduled_service', 'nullable', 'integer', 'min:1'],
            'service_entry' => ['required_if:service_source,manual', 'nullable', 'string', 'max:765'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['required', 'numeric', 'gt:0'],
            'service_category' => ['required_if:kind,operational_service', 'required_if:kind,scheduled_service', 'nullable', Rule::in(['hotels', 'activities', 'island_transfers', 'food_beverages', 'transports', 'tourist_attractions'])],
            'service_source' => ['required_if:kind,scheduled_service', 'nullable', Rule::in(['catalog', 'manual'])],
            'catalog_item_id' => ['required_if:kind,operational_service', 'required_if:service_source,catalog', 'nullable', 'integer', 'min:1'],
            'day_number' => ['required_if:kind,scheduled_service', 'nullable', 'integer', 'min:1'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'service_date' => ['required_if:kind,operational_service', 'nullable', 'date'],
            'service_already_provided' => ['nullable', 'boolean'],
            'vendor_provider_item_name' => ['required_if:kind,operational_service', 'nullable', 'string', 'max:255'],
            'contact_channel' => ['required_if:kind,operational_service', 'nullable', Rule::in(['phone', 'email', 'whatsapp', 'other'])],
            'contact_value' => ['nullable', 'string', 'max:255'],
            'contacted_person_name' => ['required_if:kind,operational_service', 'nullable', 'string', 'max:255'],
            'confirmation_number' => ['required_if:kind,operational_service', 'nullable', 'string', 'max:255'],
            'pax_adult' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'pax_child' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        if (in_array($validated['kind'], ['scheduled_service', 'operational_service'], true)) {
            $result = $validated['kind'] === 'scheduled_service'
                ? $service->addScheduledService($booking, $validated, (int) auth()->id())
                : $service->addOperationalService($booking, $validated, (int) auth()->id());
            if ($result['adjustment']) {
                return redirect()->route('booking-adjustments.show', $result['adjustment'])
                    ->with('success', ui_phrase('Extra service was added to the booking. A draft adjustment invoice is available for issue.'));
            }

            return redirect()->route('bookings.extras.create', $booking)
                ->with('success', ui_phrase('Extra service added successfully.'));
        }

        $adjustment = $service->addAdditionalCharge($booking, $validated, (int) auth()->id());

        return redirect()->route('booking-adjustments.show', $adjustment)
            ->with('success', ui_phrase('Additional charge was applied to the booking. A draft adjustment invoice is available for issue.'));
    }

    public function updateCharge(Request $request, Booking $booking, BookingAdjustment $adjustment, BookingExtraService $service)
    {
        $this->authorize('update', $booking);
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['required', 'numeric', 'gt:0'],
            'day_number' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $service->updateAdditionalCharge($booking, $adjustment, $validated, (int) auth()->id());
        } catch (\Throwable $exception) {
            return back()->withErrors(['adjustment' => ui_phrase($exception->getMessage())]);
        }

        return redirect()->route('bookings.extras.create', $booking)
            ->with('success', ui_phrase('Additional charge updated successfully.'));
    }

    public function updateService(Request $request, Booking $booking, BookingItem $bookingItem, BookingExtraService $service)
    {
        $this->authorize('update', $booking);
        $validated = $request->validate([
            'kind' => ['required', Rule::in(['scheduled_service'])],
            'service_category' => ['required', Rule::in(['hotels', 'activities', 'island_transfers', 'food_beverages', 'transports', 'tourist_attractions'])],
            'service_source' => ['required', Rule::in(['catalog', 'manual'])],
            'service_entry' => ['required_if:service_source,manual', 'nullable', 'string', 'max:765'],
            'catalog_item_id' => ['required_if:service_source,catalog', 'nullable', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['required', 'numeric', 'gt:0'],
            'day_number' => ['required', 'integer', 'min:1'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'vendor_provider_item_name' => ['nullable', 'string', 'max:255'],
            'contact_channel' => ['required', Rule::in(['phone', 'email', 'whatsapp', 'other'])],
            'contact_value' => ['nullable', 'string', 'max:255'],
            'contacted_person_name' => ['nullable', 'string', 'max:255'],
            'confirmation_number' => ['nullable', 'string', 'max:255'],
            'pax_adult' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'pax_child' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'service_already_provided' => ['nullable', 'boolean'],
        ]);

        try {
            $service->updateOperationalService($booking, $bookingItem, $validated, (int) auth()->id());
        } catch (\Throwable $exception) {
            return back()->withErrors(['booking_item' => ui_phrase($exception->getMessage())]);
        }

        return redirect()->route('bookings.edit', $booking)
            ->with('success', ui_phrase('Booking extra service updated successfully. The voucher was refreshed to match the changes.'));
    }

    public function cancel(Request $request, Booking $booking, BookingItem $bookingItem, BookingExtraService $service)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:5000'],
            'cancellation_fee' => ['nullable', 'numeric', 'min:0'],
            'service_not_provided' => ['nullable', 'boolean'],
        ]);

        $result = $service->cancelOperationalService($booking, $bookingItem, $validated, (int) auth()->id());

        if ($result['adjustments']->isNotEmpty()) {
            return redirect()->route('bookings.adjustments.index', $booking)
                ->with('success', ui_phrase('Service cancellation was applied to the booking. Review its financial adjustment and invoice status.'));
        }

        return redirect()->route('bookings.extras.create', $booking)
            ->with('success', ui_phrase('Service cancellation recorded.'));
    }
}
