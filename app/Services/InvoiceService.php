<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use App\Support\Workflow\BookingWorkflow;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    private const SUPERSEDED_INVOICE_TYPES = [
        'proforma', 'adjustment', 'additional_charge', 'cancellation_fee', 'credit_note', 'refund',
    ];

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
        return DB::transaction(function () use ($booking): ?Invoice {
            $booking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            if ($booking->isLockedForChanges()) {
                throw new \RuntimeException('Booking is final and cannot be edited.');
            }

            $booking->loadMissing(['items.voucher', 'items.quotationItem', 'additionalCharges', 'adjustments.invoice', 'invoices']);
                    $operationalItems = $booking->items
                        ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
                        ->reject(fn ($item) => (string) ($item->quotationItem?->status ?? '') === \App\Models\QuotationItem::STATUS_ADDED_AFTER_APPROVAL)
                        ->reject(fn ($item) => in_array((string) ($item->status ?? ''), [
                            BookingItem::STATUS_CANCELLED,
                            BookingItem::STATUS_NOT_USED,
                        ], true));
            
                    if (! $this->allServicesHaveVoucher($operationalItems)) {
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
            
                    $invoice = $invoice->fresh();
            
                    return $invoice->canBeIssued()
                        ? $this->issue($invoice)
                        : $invoice;
                }
            
                /** Resolve the initial invoice subtotal after every active service has a usable voucher. */
                public function calculateProformaSubtotal(iterable $operationalItems, iterable $additionalCharges, iterable $adjustments = []): ?float
                {
                    $items = collect($operationalItems);
                    if (! $this->allServicesHaveVoucher($items)) {
                        return null;
                    }
                    $operationalSubtotal = (float) $items
                        ->filter(fn ($item) => ! in_array((string) ($item->status ?? ''), [BookingItem::STATUS_CANCELLED, BookingItem::STATUS_NOT_USED], true))
                        ->sum(fn ($item) => (float) ($item->total ?? 0));
                    $additionalChargesSubtotal = (float) collect($additionalCharges)
                        ->sum(fn ($charge) => (float) ($charge->total ?? 0));
                    $adjustmentNet = (float) collect($adjustments)->sum(function ($adjustment): float {
                        $amount = (float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0);
                        return in_array((string) ($adjustment->impact_type ?? ''), ['credit', 'refund'], true) ? -$amount : $amount;
                    });
                    $subtotal = max(0, round($operationalSubtotal + $additionalChargesSubtotal + $adjustmentNet, 2));
            
                    return $subtotal > 0 ? $subtotal : null;
                }
            
                public function allServicesHaveVoucher(iterable $items): bool
                {
                    $eligibleStatuses = [
                        BookingItemVoucher::STATUS_GENERATED,
                        BookingItemVoucher::STATUS_SENT_TO_VENDOR,
                        BookingItemVoucher::STATUS_CONFIRMED_BY_VENDOR,
                        BookingItemVoucher::STATUS_REISSUED,
                        BookingItemVoucher::STATUS_USED,
                    ];
            
                    return collect($items)
                        ->filter(fn ($item) => ! in_array((string) ($item->status ?? ''), [BookingItem::STATUS_CANCELLED, BookingItem::STATUS_NOT_USED], true))
                        ->every(fn ($item) => in_array((string) ($item->status ?? ''), [BookingItem::STATUS_BOOKED, BookingItem::STATUS_USED], true)
                            && in_array((string) ($item->voucher?->status ?? ''), $eligibleStatuses, true));
        });
    }

    public function generateFinalForBooking(Booking $booking): ?Invoice
    {
        return DB::transaction(function () use ($booking): ?Invoice {
            $booking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $booking->loadMissing(['items.quotationItem', 'items.voucher', 'adjustments', 'additionalCharges', 'invoices']);

            if ($booking->isFinal() || $booking->isCancelled()) {
                throw new \RuntimeException('A closed or cancelled booking cannot be finalized for billing.');
            }

            $bookingStatus = BookingWorkflow::normalizeStatus((string) ($booking->status ?? ''));
            if (! in_array($bookingStatus, [BookingWorkflow::STATUS_RECONCILIATION, BookingWorkflow::STATUS_INVOICED], true)) {
                throw new \RuntimeException('Final invoice can only be generated after reconciliation is finalized.');
            }

            $bookingServices = $booking->items
                ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
                ->reject(fn ($item) => in_array((string) ($item->status ?? ''), [BookingItem::STATUS_CANCELLED, BookingItem::STATUS_NOT_USED], true));
            if (! $this->allServicesHaveVoucher($bookingServices)) {
                throw new \RuntimeException('Generate a valid voucher for every active booking service before issuing the final invoice.');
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
            $creditApplied = $this->confirmedPriorInvoicePaymentsIdr($booking);
            $amounts['paid_amount'] = $creditApplied;
            $amounts['credit_applied_amount'] = $creditApplied;
            $amounts['balance_amount'] = max((float) $amounts['total_amount'] - $creditApplied, 0);
            $amounts['status'] = 'draft';

            if ((float) $amounts['total_amount'] <= 0) {
                return null;
            }

            $invoice = Invoice::query()->firstOrCreate(
                [
                    'booking_id' => $booking->id,
                    'invoice_type' => 'final',
                ],
                array_merge($amounts, [
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'invoice_date' => now()->toDateString(),
                    'due_date' => now()->addDays(7)->toDateString(),
                    'status' => $amounts['status'],
                    'generated_by' => auth()->id(),
                    'notes' => $this->buildFinalBreakdownNote($breakdown),
                ])
            );

            if ($invoice->isEditable()) {
                $invoice->fill(array_merge($amounts, [
                    'notes' => $this->buildFinalBreakdownNote($breakdown),
                ]));
                $invoice->save();
            }

            return $invoice->fresh();
        });
    }

    public function computeFinalAmountFromReconciliation(Booking $booking): array
    {
        if ($booking->exists) {
            $booking->loadMissing(['items.quotationItem', 'items.adjustments', 'adjustments']);
        }

        $usedItemsTotal = (float) $booking->items
            ->reject(fn ($item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->reject(fn ($item) => (string) ($item->quotationItem?->status ?? '') === \App\Models\QuotationItem::STATUS_ADDED_AFTER_APPROVAL)
            ->reject(fn ($item) => ($item->relationLoaded('adjustments') ? $item->adjustments : collect())->contains(
                fn ($adjustment) => (string) ($adjustment->adjustment_type ?? '') === 'additional_service'
                    && data_get($adjustment->metadata, 'source') === 'booking_extras'
                    && in_array((string) ($adjustment->status ?? ''), ['draft', 'pending_approval', 'approved', 'applied'], true)
            ))
            ->filter(fn ($item) => in_array((string) ($item->status ?? ''), [BookingItem::STATUS_BOOKED, BookingItem::STATUS_USED], true))
            ->sum(fn ($item) => (float) ($item->total ?? 0));

        $effectiveAdjustments = $booking->adjustments
            ->filter(fn ($adj) => in_array((string) ($adj->status ?? ''), ['approved', 'applied'], true));

        $sumByType = function (array $types) use ($effectiveAdjustments): float {
            return (float) $effectiveAdjustments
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
        $refundAmount = (float) $effectiveAdjustments
            ->filter(fn ($adj) => in_array((string) ($adj->type ?: $adj->adjustment_type), ['refund'], true))
            ->reject(fn ($adj) => data_get($adj->metadata, 'source') === 'booking_item_cancellation')
            ->sum(fn ($adj) => (float) ($adj->calculated_amount ?? $adj->amount ?? 0));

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

    public function issue(Invoice $invoice, int $installmentCount = 1, ?string $firstDueDate = null): Invoice
    {
        if (! $invoice->canBeIssued()) {
            return $invoice;
        }

        $installmentCount = max(1, min($installmentCount, 24));
        $invoice->loadMissing('booking.quotation');
        return \Illuminate\Support\Facades\DB::transaction(function () use ($invoice, $installmentCount, $firstDueDate): Invoice {
            $invoice = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();
            if (! $invoice->canBeIssued()) {
                return $invoice->fresh();
            }

            if ((string) $invoice->invoice_type === 'final') {
                $hasPendingProformaPayments = Invoice::query()
                    ->where('booking_id', $invoice->booking_id)
                    ->whereIn('invoice_type', self::SUPERSEDED_INVOICE_TYPES)
                    ->whereHas('payments', fn ($query) => $query->whereIn('status', ['pending', 'waiting_confirmation']))
                    ->exists();
                if ($hasPendingProformaPayments) {
                    throw new \RuntimeException('Confirm or reject all pending initial-invoice payments before issuing the final invoice.');
                }
            }

            $invoice->status = (float) $invoice->balance_amount <= 0
                ? ((float) $invoice->paid_amount > (float) $invoice->total_amount ? 'overpaid' : 'paid')
                : 'issued';
            $invoice->due_date = $firstDueDate ?: $invoice->due_date ?: now()->addDays(7)->toDateString();
            $invoice->save();

            if ((float) $invoice->balance_amount > 0) {
                $invoice->installments()->delete();
                $balance = round((float) $invoice->balance_amount, 2);
                $dueDate = \Illuminate\Support\Carbon::parse($invoice->due_date);
                $scheduleCount = (string) $invoice->invoice_type === 'final' ? $installmentCount : 1;

                foreach ($this->installmentAmounts($balance, $scheduleCount) as $index => $amount) {
                    $number = $index + 1;
                    $invoice->installments()->create([
                        'installment_number' => $number,
                        'due_date' => $dueDate->copy()->addMonthsNoOverflow($number - 1)->toDateString(),
                        'amount_idr' => $amount,
                        'paid_amount_idr' => 0,
                        'status' => 'pending',
                    ]);
                }
            }

            if ((string) $invoice->invoice_type === 'final') {
                Invoice::query()
                    ->where('booking_id', $invoice->booking_id)
                    ->whereIn('invoice_type', self::SUPERSEDED_INVOICE_TYPES)
                    ->whereNotIn('status', ['void', 'cancelled', 'revised'])
                    ->whereDoesntHave('payments', fn ($query) => $query->whereIn('status', ['pending', 'waiting_confirmation']))
                    ->update(['status' => 'revised']);
            }

            return $invoice->fresh(['installments']);
        });
    }

    public function confirmedPriorInvoicePaymentsIdr(Booking $booking): float
    {
        $booking->loadMissing('invoices.payments');

        return round((float) $booking->invoices
            ->filter(fn (Invoice $invoice) => in_array((string) $invoice->invoice_type, self::SUPERSEDED_INVOICE_TYPES, true))
            ->flatMap(fn (Invoice $invoice) => $invoice->payments)
            ->filter(fn ($payment) => (string) $payment->status === 'confirmed')
            ->sum(function ($payment) use ($booking): float {
                $amount = $payment->amount_idr !== null
                    ? (float) $payment->amount_idr
                    : (float) ($payment->amount ?? 0) * \App\Support\Currency::snapshotRate(
                        strtoupper((string) ($payment->currency_code ?? 'IDR')),
                        $payment->exchange_rate_to_idr ?? $booking->quotation?->exchange_rate_to_idr
                    );
                return (string) $payment->payment_type === 'refund' ? -$amount : $amount;
            }), 2);
    }

    /** @return array<int, float> */
    public function installmentAmounts(float $balanceIdr, int $installmentCount): array
    {
        $count = max(1, min($installmentCount, 24));
        $balance = max(0, round($balanceIdr, 2));
        $baseAmount = round($balance / $count, 2);
        $amounts = [];
        for ($number = 1; $number <= $count; $number++) {
            $amounts[] = $number === $count
                ? round($balance - ($baseAmount * ($count - 1)), 2)
                : $baseAmount;
        }

        return $amounts;
    }

    public function markVoid(Invoice $invoice, ?string $note = null): Invoice
    {
        if (! $invoice->canBeVoided()) {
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
        if (! $invoice->canBeCancelled()) {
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
