<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Vendor;
use App\Services\BookingExtraService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingExtraController extends Controller
{
    public function create(Booking $booking)
    {
        $this->authorize('update', $booking);
        if (in_array((string) $booking->status, ['reconciliation', 'closed', 'cancelled'], true)) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', ui_phrase('This booking is finalized and cannot be changed.'));
        }

        $vendors = Vendor::query()->select(['id', 'name'])->orderBy('name')->get();
        $booking->load([
            'quotation',
            'items.voucher',
            'items.latestBookingLog',
            'adjustments.generatedInvoice',
        ]);
        $extraItems = $booking->items
            ->filter(fn ($item) => data_get($item->serviceable_meta, 'origin') === 'booking_extra')
            ->sortByDesc('id')
            ->values();

        $currencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $currencySymbol = \App\Support\Currency::symbol($currencyCode, $booking->quotation?->currency_symbol);
        $exchangeRate = $currencyCode === 'IDR'
            ? 1.0
            : \App\Support\Currency::snapshotRate($currencyCode, $booking->quotation?->exchange_rate_to_idr);

        return view('modules.bookings.extras.create', compact(
            'booking', 'extraItems', 'vendors', 'currencyCode', 'currencySymbol', 'exchangeRate'
        ));
    }

    public function store(Request $request, Booking $booking, BookingExtraService $service)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'kind' => ['required', Rule::in(['operational_service', 'additional_charge'])],
            'description' => ['required', 'string', 'max:255'],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_price' => ['required', 'numeric', 'gt:0'],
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

        if ($validated['kind'] === 'operational_service') {
            $result = $service->addOperationalService($booking, $validated, (int) auth()->id());
            if ($result['adjustment']) {
                return redirect()->route('booking-adjustments.show', $result['adjustment'])
                    ->with('success', ui_phrase('Extra service recorded. An adjustment draft was created because an invoice has already been issued.'));
            }

            return redirect()->route('bookings.extras.create', $booking)
                ->with('success', ui_phrase('Extra service added successfully.'));
        }

        $adjustment = $service->addAdditionalCharge($booking, $validated, (int) auth()->id());

        return redirect()->route('booking-adjustments.show', $adjustment)
            ->with('success', ui_phrase('Additional charge recorded as a draft adjustment. Submit it for approval to include it in billing.'));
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
                ->with('success', ui_phrase('Service cancellation recorded. Review the generated adjustment drafts.'));
        }

        return redirect()->route('bookings.extras.create', $booking)
            ->with('success', ui_phrase('Service cancellation recorded.'));
    }
}
