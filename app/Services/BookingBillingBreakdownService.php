<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\Invoice;

/**
 * Read model for the Booking Detail financial overview.
 *
 * Invoice amounts remain authoritative on Invoice records. This service only
 * normalizes the rows already persisted on Booking, BookingAdjustment and Payment.
 */
class BookingBillingBreakdownService
{
    public function forBooking(Booking $booking): array
    {
        $activeInvoices = $booking->invoices
            ->reject(fn ($invoice): bool => in_array((string) ($invoice->status ?? ''), ['void', 'cancelled', 'revised'], true));

        $primaryInvoice = $activeInvoices->firstWhere('invoice_type', 'final')
            ?? $activeInvoices->firstWhere('invoice_type', 'proforma')
            ?? $activeInvoices->sortByDesc('id')->first();

        $legacyCharges = $booking->additionalCharges->map(fn ($charge): object => (object) [
            'description' => trim((string) ($charge->description ?? '')) ?: '-',
            'qty' => (int) ($charge->qty ?? 0),
            'unit_price' => (float) ($charge->unit_price ?? 0),
            'total' => (float) ($charge->total ?? 0),
            'day_number' => (int) data_get($charge->metadata, 'day_number', 0),
            'service_date' => data_get($charge->metadata, 'service_date'),
            'status' => 'active',
            'billable' => true,
            'source' => 'legacy',
        ]);

        $bookingExtraCharges = $booking->adjustments
            ->filter(fn ($adjustment): bool => (string) ($adjustment->type ?: $adjustment->adjustment_type) === 'extra_charge'
                && data_get($adjustment->metadata, 'source') === 'booking_extras')
            ->map(function ($adjustment) use ($primaryInvoice): object {
                $quantity = max(1, (int) data_get($adjustment->metadata, 'quantity', 1));
                $total = (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0);

                return (object) [
                    'description' => trim((string) ($adjustment->title ?: $adjustment->description ?: '-')),
                    'qty' => $quantity,
                    'unit_price' => (float) data_get($adjustment->metadata, 'unit_price_idr', $total / $quantity),
                    'total' => $total,
                    'day_number' => (int) data_get($adjustment->metadata, 'day_number', 0),
                    'service_date' => data_get($adjustment->metadata, 'service_date'),
                    'status' => (string) ($adjustment->status ?? 'pending'),
                    'billable' => $this->isIncludedInPrimaryInvoice($adjustment, $primaryInvoice),
                    'source' => 'booking_extras',
                ];
            });

        $additionalCharges = $legacyCharges
            ->concat($bookingExtraCharges)
            ->sortBy(fn ($charge): string => sprintf('%08d-%s-%s', $charge->day_number, (string) ($charge->service_date ?? ''), $charge->description))
            ->values();

        $bookingItemsByQuotationItemId = $booking->items
            ->filter(fn ($item) => ! empty($item->quotation_item_id))
            ->keyBy('quotation_item_id');

        $quotationServiceTotal = (float) ($booking->quotation?->items ?? collect())
            ->filter(fn ($item) => (string) ($item->itinerary_item_type ?? '') !== 'manual')
            ->sum(function ($quotationItem) use ($bookingItemsByQuotationItemId): float {
                $bookingItem = $bookingItemsByQuotationItemId->get($quotationItem->id);
                $hasBookingLog = $bookingItem !== null
                    && $bookingItem->relationLoaded('latestBookingLog')
                    && $bookingItem->latestBookingLog !== null;

                return (float) ($hasBookingLog ? ($bookingItem->total ?? 0) : ($quotationItem->total ?? 0));
            });

        $bookingExtraServiceTotal = (float) $booking->items
            ->filter(fn ($item) => data_get($item->serviceable_meta, 'origin') === 'booking_extra')
            ->sum(fn ($item) => (float) ($item->total ?? 0));

        $payments = $booking->invoices
            ->flatMap(fn ($invoice) => $invoice->payments)
            ->unique('id')
            ->sortByDesc(fn ($payment) => $payment->payment_date?->timestamp ?? 0)
            ->values();

        return [
            'invoices' => $booking->invoices,
            'primary_invoice' => $primaryInvoice,
            'additional_charges' => $additionalCharges,
            'additional_charges_total' => (float) $additionalCharges
                ->filter(fn ($charge): bool => $charge->billable)
                ->sum('total'),
            'payments' => $payments,
            'service_total' => round($quotationServiceTotal + $bookingExtraServiceTotal, 2),
        ];
    }

    private function isIncludedInPrimaryInvoice(BookingAdjustment $adjustment, ?Invoice $primaryInvoice): bool
    {
        if (! in_array((string) ($adjustment->status ?? ''), ['approved', 'applied'], true)) {
            return false;
        }

        if ((string) ($primaryInvoice?->invoice_type ?? '') === 'final') {
            return true;
        }

        if (! $adjustment->isFinancial() || ! empty($adjustment->generated_invoice_id)) {
            return false;
        }

        return ! $adjustment->invoice
            || ! in_array((string) ($adjustment->invoice->status ?? ''), ['issued', 'partially_paid', 'paid', 'overpaid'], true);
    }
}
