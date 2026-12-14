<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Models\QuotationItem;

class BookingAdjustmentService
{
    public function __construct(private readonly AdjustmentService $adjustmentService) {}

    public function createCancellationFeeFromItem(BookingItem $bookingItem, float $feeAmount, ?string $reason = null): ?BookingAdjustment
    {
        $booking = $bookingItem->booking()->with('quotation')->first();
        if (! $booking) {
            return null;
        }

        $issuedInvoices = $booking->invoices()
            ->whereIn('status', ['issued', 'partially_paid', 'paid', 'overpaid']);

        $sourceInvoice = (clone $issuedInvoices)
            ->whereIn('invoice_type', ['final', 'proforma'])
            ->latest('id')
            ->first()
            ?? $issuedInvoices->latest('id')->first();

        $itemTotal = max(0, (float) ($bookingItem->total ?? 0));
        $feeAmount = min($itemTotal, max(0, round($feeAmount, 2)));
        $reasonText = trim((string) $reason) ?: 'Service item cancelled.';

        if ($sourceInvoice) {
            $creditAmount = max(0, round($itemTotal - $feeAmount, 2));
            if ($creditAmount > 0) {
                return $this->createDraft($booking, [
                    'booking_item_id' => $bookingItem->id,
                    'invoice_id' => $sourceInvoice->id,
                    'adjustment_type' => 'refund',
                    'type' => 'refund',
                    'title' => 'Cancellation Credit - '.trim((string) ($bookingItem->description ?? 'Item')),
                    'description' => 'Credit for a service cancelled after invoice issuance.',
                    'reason' => $reasonText,
                    'amount_type' => 'fixed',
                    'amount' => $creditAmount,
                    'calculated_amount' => $creditAmount,
                    'impact_type' => 'credit',
                    'metadata' => [
                        'source' => 'booking_item_cancellation',
                        'source_invoice_id' => $sourceInvoice->id,
                        'amount_storage_currency' => 'IDR',
                        'refund_amount_idr' => $creditAmount,
                        'cancellation_fee_idr' => $feeAmount,
                    ],
                ]);
            }

            // Keep an audit link to the already-issued invoice even when the
            // cancellation fee equals the original service value and no credit is due.
            $marker = $this->createDraft($booking, [
                'booking_item_id' => $bookingItem->id,
                'invoice_id' => $sourceInvoice->id,
                'adjustment_type' => 'cancel_item',
                'type' => 'cancel_item',
                'title' => 'Service Cancelled - '.trim((string) ($bookingItem->description ?? 'Item')),
                'description' => 'Non-financial cancellation record after invoice issuance.',
                'reason' => $reasonText,
                'amount_type' => 'fixed',
                'amount' => 0,
                'calculated_amount' => 0,
                'impact_type' => 'non_financial',
                'metadata' => [
                    'source' => 'booking_item_cancellation',
                    'source_invoice_id' => $sourceInvoice->id,
                    'amount_storage_currency' => 'IDR',
                    'cancellation_fee_idr' => $feeAmount,
                ],
            ]);

            $marker->update([
                'status' => 'applied',
                'applied_by' => auth()->id(),
                'applied_at' => now(),
            ]);

            return $marker->fresh();
        }

        if ($feeAmount <= 0) {
            return null;
        }

        $autoKey = 'cancellation_fee:item:'.(int) $bookingItem->id;
        $existing = $this->findDraftByAutoKey($booking, $autoKey);
        if ($existing) {
            return $existing;
        }

        return $this->createDraft($booking, [
            'booking_item_id' => $bookingItem->id,
            'adjustment_type' => 'cancellation_fee',
            'type' => 'cancellation_fee',
            'title' => 'Cancellation Fee - '.trim((string) ($bookingItem->description ?? 'Item')),
            'description' => 'Auto-generated from service item cancellation with charge.',
            'reason' => $reasonText,
            'amount_type' => 'fixed',
            'amount' => $feeAmount,
            'calculated_amount' => $feeAmount,
            'impact_type' => 'charge',
            'metadata' => [
                'auto_generated' => true,
                'auto_key' => $autoKey,
                'source' => 'booking_item_cancelled_with_charge',
            ],
        ]);
    }

    public function createAddItemFromQuotationItem(Booking $booking, BookingItem $bookingItem, QuotationItem $quotationItem): ?BookingAdjustment
    {
        $autoKey = 'add_item:booking_item:'.(int) $bookingItem->id;
        $existing = $this->findDraftByAutoKey($booking, $autoKey);
        if ($existing) {
            return $existing;
        }

        $amount = round(max(0, (float) ($bookingItem->total ?? 0)), 2);

        return $this->createDraft($booking, [
            'booking_item_id' => $bookingItem->id,
            'adjustment_type' => 'add_item',
            'type' => 'add_item',
            'title' => 'Additional Item - '.trim((string) ($bookingItem->description ?? 'Item')),
            'description' => 'Auto-generated for item added after quotation approval.',
            'reason' => 'Quotation item status is added_after_approval.',
            'amount_type' => 'fixed',
            'amount' => $amount,
            'calculated_amount' => $amount,
            'impact_type' => 'charge',
            'metadata' => [
                'auto_generated' => true,
                'auto_key' => $autoKey,
                'source' => 'quotation_item_added_after_approval',
                'quotation_item_id' => (int) $quotationItem->id,
            ],
        ]);
    }

    public function createReplaceItem(Booking $booking, BookingItem $newBookingItem, QuotationItem $oldQuotationItem): ?BookingAdjustment
    {
        $autoKey = 'replace_item:new_booking_item:'.(int) $newBookingItem->id.':old_quotation_item:'.(int) $oldQuotationItem->id;
        $existing = $this->findDraftByAutoKey($booking, $autoKey);
        if ($existing) {
            return $existing;
        }

        return $this->createDraft($booking, [
            'booking_item_id' => $newBookingItem->id,
            'adjustment_type' => 'replace_item',
            'type' => 'replace_item',
            'title' => 'Replacement Item - '.trim((string) ($newBookingItem->description ?? 'Item')),
            'description' => 'Auto-generated for replacement item flow.',
            'reason' => 'Old quotation item #'.(int) $oldQuotationItem->id.' replaced by quotation item #'.(int) ($newBookingItem->quotation_item_id ?? 0).'.',
            'amount_type' => 'fixed',
            'amount' => 0,
            'calculated_amount' => 0,
            'impact_type' => 'non_financial',
            'metadata' => [
                'auto_generated' => true,
                'auto_key' => $autoKey,
                'source' => 'quotation_item_replacement',
                'old_quotation_item_id' => (int) $oldQuotationItem->id,
                'new_quotation_item_id' => (int) ($newBookingItem->quotation_item_id ?? 0),
            ],
        ]);
    }

    private function createDraft(Booking $booking, array $payload): BookingAdjustment
    {
        $payload['quotation_id'] = (int) ($booking->quotation_id ?? 0) ?: null;
        $payload['currency_code'] = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR'));
        $payload['metadata'] = array_merge((array) ($payload['metadata'] ?? []), [
            'amount_storage_currency' => 'IDR',
            'quotation_currency_code' => $payload['currency_code'],
            'quotation_exchange_rate_to_idr' => \App\Support\Currency::snapshotRate($payload['currency_code'], $booking->quotation?->exchange_rate_to_idr),
        ]);
        $payload['created_by'] = auth()->id();

        return $this->adjustmentService->createDraft($booking, $payload, (int) (auth()->id() ?? 0));
    }

    private function findDraftByAutoKey(Booking $booking, string $autoKey): ?BookingAdjustment
    {
        return $booking->adjustments()
            ->whereIn('status', ['draft', 'pending_approval', 'approved'])
            ->whereJsonContains('metadata->auto_key', $autoKey)
            ->latest('id')
            ->first();
    }
}
