<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use Illuminate\Support\Arr;

class InvoiceService
{
    public function computeAmounts(
        float $subtotal,
        float $discountAmount = 0,
        float $taxAmount = 0,
        float $paidAmount = 0
    ): array {
        $normalizedSubtotal = max(0, $subtotal);
        $normalizedDiscount = max(0, $discountAmount);
        $normalizedTax = max(0, $taxAmount);
        $normalizedPaid = max(0, $paidAmount);
        $total = max(0, $normalizedSubtotal - $normalizedDiscount + $normalizedTax);
        $balance = max($total - $normalizedPaid, 0);

        return [
            'subtotal' => $normalizedSubtotal,
            'discount_amount' => $normalizedDiscount,
            'tax_amount' => $normalizedTax,
            'total_amount' => $total,
            'paid_amount' => $normalizedPaid,
            'balance_amount' => $balance,
        ];
    }

    public function generateForBooking(Booking $booking): ?Invoice
    {
        // backward-compatible wrapper: booking flow now defaults to proforma generation
        return $this->generateProformaForBooking($booking);
    }

    public function generateProformaForBooking(Booking $booking): ?Invoice
    {
        $booking->loadMissing(['items.voucher', 'items.quotationItem', 'additionalCharges', 'adjustments.invoice', 'invoices']);
        $operationalItems = $booking->items
            ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->reject(fn ($item) => in_array((string) ($item->status ?? ''), [
                BookingItem::STATUS_CANCELLED,
                BookingItem::STATUS_NOT_USED,
            ], true));

        if ($operationalItems->contains(fn ($item) => ! in_array((string) $item->status, [
            BookingItem::STATUS_BOOKED,
            BookingItem::STATUS_USED,
        ], true))) {
            return null;
        }

        $billableAdjustments = $booking->adjustments
            ->filter(fn ($adjustment) => in_array((string) $adjustment->status, ['approved', 'applied'], true))
            ->filter(fn ($adjustment) => $adjustment->isFinancial() && empty($adjustment->generated_invoice_id))
            ->reject(fn ($adjustment) => $adjustment->invoice
                && in_array((string) $adjustment->invoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true));
        $eligibleSubtotal = $this->calculateProformaSubtotal($operationalItems, $booking->additionalCharges, $billableAdjustments);
        if ($eligibleSubtotal === null) {
            return null;
        }
        $operationalSubtotal = (float) $operationalItems->sum(fn ($item) => (float) ($item->total ?? 0));
        $additionalChargesSubtotal = (float) $booking->additionalCharges
            ->sum(fn ($charge) => (float) ($charge->total ?? 0));
        $adjustmentNet = (float) $billableAdjustments->sum(function ($adjustment): float {
            $amount = (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0);
            return in_array((string) $adjustment->impact_type, ['credit', 'refund'], true) ? -$amount : $amount;
        });
        $proformaNotes = sprintf(
            'Proforma basis (IDR storage): operational services=%.2f; quotation additional charges=%.2f; approved booking adjustments net=%.2f.',
            $operationalSubtotal,
            $additionalChargesSubtotal,
            $adjustmentNet
        );

        $amounts = $this->computeAmounts($eligibleSubtotal, 0, 0, 0);
        $invoice = Invoice::query()->firstOrCreate(
            [
                'booking_id' => $booking->id,
                'invoice_type' => 'proforma',
            ],
            array_merge($amounts, [
                'invoice_number' => $this->generateInvoiceNumber(),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => 'draft',
                'generated_by' => auth()->id(),
                'notes' => $proformaNotes,
            ])
        );

        if ($invoice->isEditable()) {
            $invoice->fill(array_merge($amounts, ['notes' => $proformaNotes]));
            $invoice->recalculateBalance();
            $invoice->save();

            foreach ($billableAdjustments as $adjustment) {
                $metadata = (array) ($adjustment->metadata ?? []);
                $metadata['included_in_proforma_id'] = $invoice->id;
                $adjustment->update(['metadata' => $metadata]);
            }
        }

        return $invoice->fresh();
    }

    /**
     * Resolve the Proforma subtotal from booked operational items and all quotation additional charges.
     * Additional charges never require operational booking status or voucher records.
     */
    public function calculateProformaSubtotal(iterable $operationalItems, iterable $additionalCharges, iterable $adjustments = []): ?float
    {
        $items = collect($operationalItems);
        if ($items->contains(fn ($item) => ! in_array((string) $item->status, [
            BookingItem::STATUS_BOOKED,
            BookingItem::STATUS_USED,
        ], true))) {
            return null;
        }

        $eligibleVoucherStatuses = [
            BookingItemVoucher::STATUS_GENERATED,
            BookingItemVoucher::STATUS_SENT_TO_VENDOR,
            BookingItemVoucher::STATUS_CONFIRMED_BY_VENDOR,
            BookingItemVoucher::STATUS_REISSUED,
            BookingItemVoucher::STATUS_USED,
        ];
        if ($items->contains(fn ($item) => ! in_array((string) ($item->voucher->status ?? ''), $eligibleVoucherStatuses, true))) {
            return null;
        }

        $operationalSubtotal = (float) $items->sum(fn ($item) => (float) ($item->total ?? 0));
        $additionalChargesSubtotal = (float) collect($additionalCharges)
            ->sum(fn ($charge) => (float) ($charge->total ?? 0));
        $adjustmentNet = (float) collect($adjustments)->sum(function ($adjustment): float {
            $amount = (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0);
            return in_array((string) ($adjustment->impact_type ?? ''), ['credit', 'refund'], true) ? -$amount : $amount;
        });
        $subtotal = max(0, round($operationalSubtotal + $additionalChargesSubtotal + $adjustmentNet, 2));

        return $subtotal > 0 ? $subtotal : null;
    }

    public function generateFinalForBooking(Booking $booking): ?Invoice
    {
        $booking->loadMissing(['items.quotationItem', 'adjustments', 'additionalCharges', 'invoices']);

        if ((string) ($booking->status ?? '') !== 'reconciliation') {
            throw new \RuntimeException('Final invoice can only be generated after reconciliation is finalized.');
        }

        $hasPaidFinal = $booking->invoices()
            ->where('invoice_type', 'final')
            ->whereIn('status', ['paid', 'overpaid'])
            ->exists();
        if ($hasPaidFinal) {
            throw new \RuntimeException('Final invoice already paid. Use credit note or adjustment invoice for further changes.');
        }

        $breakdown = $this->computeFinalAmountFromReconciliation($booking);
        $amounts = $this->computeAmounts(
            (float) ($breakdown['subtotal'] ?? 0),
            (float) ($breakdown['discount_total'] ?? $breakdown['discount_amount'] ?? 0),
            0,
            0
        );

        $invoice = Invoice::query()->firstOrCreate(
            [
                'booking_id' => $booking->id,
                'invoice_type' => 'final',
            ],
            array_merge($amounts, [
                'invoice_number' => $this->generateInvoiceNumber(),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => 'draft',
                'generated_by' => auth()->id(),
                'notes' => $this->buildFinalBreakdownNote($breakdown),
            ])
        );

        if ($invoice->isEditable()) {
            $invoice->fill(array_merge($amounts, [
                'notes' => $this->buildFinalBreakdownNote($breakdown),
            ]));
            $invoice->recalculateBalance();
            $invoice->save();
        }

        return $invoice->fresh();
    }

    public function computeFinalAmountFromReconciliation(Booking $booking): array
    {
        $booking->loadMissing(['items.quotationItem', 'items.adjustments', 'adjustments.invoice', 'additionalCharges']);

        $usedItemsTotal = (float) $booking->items
            ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->reject(fn ($item) => $item->adjustments->contains(
                fn ($adjustment) => (string) ($adjustment->adjustment_type ?? '') === 'additional_service'
                    && data_get($adjustment->metadata, 'source') === 'booking_extras'
                    && in_array((string) ($adjustment->status ?? ''), ['draft', 'pending_approval', 'approved', 'applied'], true)
            ))
            ->filter(fn ($item) => in_array((string) ($item->status ?? ''), [BookingItem::STATUS_USED], true))
            ->sum(fn ($item) => (float) ($item->total ?? 0));

        $approvedAdjustments = $booking->adjustments
            ->filter(fn ($adj) => in_array((string) ($adj->status ?? ''), ['approved', 'applied'], true))
            ->filter(fn ($adj) => empty($adj->generated_invoice_id))
            ->reject(fn ($adj) => $adj->invoice
                && in_array((string) $adj->invoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true));

        $sumByType = function (array $types) use ($approvedAdjustments): float {
            return (float) $approvedAdjustments
                ->filter(function ($adj) use ($types) {
                    $type = (string) ($adj->type ?: $adj->adjustment_type);

                    return in_array($type, $types, true);
                })
                ->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0));
        };

        $additionalChargesAmount = (float) $booking->additionalCharges
            ->sum(fn ($charge) => (float) ($charge->total ?? 0));
        $addedItemsAmount = $sumByType(['add_item', 'additional_service']) + $additionalChargesAmount;
        $cancellationFeeAmount = $sumByType(['cancellation_fee']);
        $extraChargeAmount = $sumByType(['extra_charge', 'price_change', 'service_upgrade']);
        $discountAmount = $sumByType(['discount', 'discount_adjustment']);
        $refundAmount = $sumByType(['refund']);

        $subtotal = max(0, $usedItemsTotal + $addedItemsAmount + $cancellationFeeAmount + $extraChargeAmount);
        $discountTotal = max(0, $discountAmount + $refundAmount);
        $total = max(0, $subtotal - $discountTotal);

        return [
            'used_items_total' => round($usedItemsTotal, 2),
            'added_items_amount' => round($addedItemsAmount, 2),
            'additional_charges_amount' => round($additionalChargesAmount, 2),
            'cancellation_fee_amount' => round($cancellationFeeAmount, 2),
            'extra_charge_amount' => round($extraChargeAmount, 2),
            'discount_amount' => round($discountAmount, 2),
            'refund_amount' => round($refundAmount, 2),
            'subtotal' => round($subtotal, 2),
            'discount_total' => round($discountTotal, 2),
            'total' => round($total, 2),
        ];
    }

    public function issue(Invoice $invoice): Invoice
    {
        if (! $invoice->isEditable()) {
            return $invoice;
        }
        $invoice->status = 'issued';
        $invoice->save();

        return $invoice->fresh();
    }

    public function markVoid(Invoice $invoice, ?string $note = null): Invoice
    {
        if ($invoice->isPaid()) {
            return $invoice;
        }
        $invoice->status = 'void';
        if ($note !== null) {
            $invoice->notes = trim($note) !== '' ? trim($note) : $invoice->notes;
        }
        $invoice->save();

        return $invoice->fresh();
    }

    public function cancel(Invoice $invoice, ?string $note = null): Invoice
    {
        if ($invoice->isPaid()) {
            return $invoice;
        }
        $invoice->status = 'cancelled';
        if ($note !== null) {
            $invoice->notes = trim($note) !== '' ? trim($note) : $invoice->notes;
        }
        $invoice->save();

        return $invoice->fresh();
    }

    private function generateInvoiceNumber(): string
    {
        do {
            $number = 'INV-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (Invoice::query()->where('invoice_number', $number)->exists());

        return $number;
    }

    private function buildFinalBreakdownNote(array $breakdown): string
    {
        return 'Final invoice reconciliation breakdown: '
            .'used='.(float) Arr::get($breakdown, 'used_items_total', 0)
            .', add='.(float) Arr::get($breakdown, 'added_items_amount', 0)
            .', additional_charges='.(float) Arr::get($breakdown, 'additional_charges_amount', 0)
            .', cancel_fee='.(float) Arr::get($breakdown, 'cancellation_fee_amount', 0)
            .', extra='.(float) Arr::get($breakdown, 'extra_charge_amount', 0)
            .', discount='.(float) Arr::get($breakdown, 'discount_amount', 0)
            .', refund='.(float) Arr::get($breakdown, 'refund_amount', 0)
            .', total='.(float) Arr::get($breakdown, 'total', 0);
    }
}
