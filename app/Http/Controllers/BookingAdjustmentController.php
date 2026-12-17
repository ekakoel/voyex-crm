<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingAdjustmentController extends Controller
{
    public function index(Request $request, Booking $booking)
    {
        $this->authorizeAction('booking_adjustments.view');
        $booking->loadMissing('quotation');

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(BookingAdjustment::STATUS_OPTIONS)],
            'adjustment_type' => ['nullable', Rule::in(BookingAdjustment::TYPE_OPTIONS)],
        ]);

        $adjustments = $booking->adjustments()
            ->with(['bookingItem', 'invoice', 'payment', 'generatedInvoice', 'requester', 'approver', 'applier'])
            ->when($validated['status'] ?? null, fn ($q) => $q->where('status', $validated['status']))
            ->when($validated['adjustment_type'] ?? null, fn ($q) => $q->where('adjustment_type', $validated['adjustment_type']))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('modules.booking-adjustments.index', compact('booking', 'adjustments'));
    }

    public function show(BookingAdjustment $adjustment)
    {
        $this->authorizeAction('booking_adjustments.view');
        $adjustment->load(['booking.quotation.inquiry.customer', 'bookingItem', 'invoice', 'payment', 'generatedInvoice', 'requester', 'approver', 'rejecter', 'applier']);

        return view('modules.booking-adjustments.show', compact('adjustment'));
    }

    private function authorizeAction(string $permission): void
    {
        abort_unless(request()->user()?->can($permission), 403);
    }

}
