<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSettlement;
use App\Models\BookingItem;
use App\Support\Workflow\BookingWorkflow;
use Illuminate\Support\Facades\DB;

class SettlementService
{
    public function generateSettlementNumber(): string
    {
        do {
            $number = 'STL-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (BookingSettlement::query()->where('settlement_number', $number)->exists());

        return $number;
    }

    public function reviewBooking(Booking $booking, int $actorId, ?string $notes = null): BookingSettlement
    {
        return DB::transaction(function () use ($booking, $actorId, $notes): BookingSettlement {
            $booking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

            if ($booking->isLockedForChanges()) {
                throw new \RuntimeException('Booking is final and cannot be edited.');
            }

            $booking->loadMissing(['quotation.inquiry', 'invoices.payments', 'adjustments']);
            $summary = $this->calculateSettlementSummary($booking);
            $blockers = $this->detectBlockingIssues($booking, $summary);
            $status = $this->resolveStatusFromBlockers($blockers, $summary);

            $settlement = BookingSettlement::query()->firstOrNew(['booking_id' => $booking->id]);
            if (! $settlement->exists) {
                $settlement->settlement_number = $this->generateSettlementNumber();
            }

            $settlement->fill([
                'status' => $status,
                'service_completed_check' => ! in_array('service_not_completed', $blockers, true),
                'invoice_check' => ! in_array('outstanding_balance', $blockers, true),
                'payment_check' => ! in_array('pending_payment', $blockers, true),
                'adjustment_check' => ! in_array('pending_adjustment', $blockers, true),
                'overpayment_check' => ! in_array('overpayment_unresolved', $blockers, true),
                'total_invoice_amount' => $summary['total_invoice_amount'],
                'total_paid_amount' => $summary['total_paid_amount'],
                'outstanding_amount' => $summary['outstanding_amount'],
                'overpaid_amount' => $summary['overpaid_amount'],
                'settlement_notes' => $notes !== null ? trim($notes) : $settlement->settlement_notes,
                'reviewed_by' => $actorId ?: null,
                'reviewed_at' => now(),
                'metadata' => [
                    'blockers' => $blockers,
                    'pending_payment_ids' => $summary['pending_payment_ids'],
                    'pending_adjustment_ids' => $summary['pending_adjustment_ids'],
                    'active_invoice_ids' => $summary['active_invoice_ids'],
                    'billable_invoice_ids' => $summary['billable_invoice_ids'],
                    'superseded_invoice_ids' => $summary['superseded_invoice_ids'],
                ],
            ]);
            $settlement->save();

            $booking->logActivity('settlement.reviewed', $booking, [
                'settlement_id' => $settlement->id,
                'settlement_number' => $settlement->settlement_number,
                'status' => $settlement->status,
                'blockers' => $blockers,
            ]);

            if ($blockers !== []) {
                $booking->logActivity('settlement.blocked', $booking, [
                    'settlement_id' => $settlement->id,
                    'settlement_number' => $settlement->settlement_number,
                    'blockers' => $blockers,
                ]);
            }

            return $settlement->fresh(['reviewer', 'finalizer']);
        });
    }

    public function calculateSettlementSummary(Booking $booking): array
    {
        $booking->loadMissing(['quotation.inquiry', 'invoices.payments', 'adjustments']);

        $activeInvoices = $booking->invoices
            ->filter(fn ($invoice) => ! in_array((string) ($invoice->status ?? ''), ['void', 'cancelled'], true))
            ->values();

        $hasFinalInvoice = $activeInvoices->contains(
            fn ($invoice) => (string) ($invoice->invoice_type ?? '') === 'final'
        );

        $supersededInvoiceTypes = ['proforma', 'adjustment', 'additional_charge', 'cancellation_fee', 'credit_note', 'refund'];
        $billableInvoices = $hasFinalInvoice
            ? $activeInvoices->reject(fn ($invoice) => in_array((string) ($invoice->invoice_type ?? ''), $supersededInvoiceTypes, true))->values()
            : $activeInvoices;

        $supersededInvoices = $hasFinalInvoice
            ? $activeInvoices->filter(fn ($invoice) => in_array((string) ($invoice->invoice_type ?? ''), $supersededInvoiceTypes, true))->values()
            : collect();

        $chargeInvoices = $billableInvoices->reject(
            fn ($invoice) => in_array((string) ($invoice->invoice_type ?? ''), ['credit_note', 'refund'], true)
        );
        $creditInvoices = $billableInvoices->filter(
            fn ($invoice) => in_array((string) ($invoice->invoice_type ?? ''), ['credit_note', 'refund'], true)
        );
        $grossInvoiceAmount = (float) $chargeInvoices->sum(fn ($invoice) => (float) ($invoice->total_amount ?? 0));
        $totalCreditAmount = (float) $creditInvoices->sum(fn ($invoice) => (float) ($invoice->total_amount ?? 0));
        $netInvoiceAmount = $grossInvoiceAmount - $totalCreditAmount;
        $totalInvoiceAmount = max(0, $netInvoiceAmount);
        $confirmedPayments = $activeInvoices->flatMap(function ($invoice) {
            return $invoice->payments->filter(fn ($payment) => (string) ($payment->status ?? '') === 'confirmed');
        });
        $totalPaidAmount = (float) $confirmedPayments->sum(function ($payment) use ($booking): float {
            if ($payment->amount_idr !== null && $payment->amount_idr !== '') {
                $amount = (float) $payment->amount_idr;
                return (string) ($payment->payment_type ?? '') === 'refund' ? -$amount : $amount;
            }

            $currencyCode = strtoupper(trim((string) ($payment->currency_code ?? 'IDR'))) ?: 'IDR';
            $exchangeRate = $currencyCode === 'IDR'
                ? 1.0
                : \App\Support\Currency::snapshotRate($currencyCode, $payment->exchange_rate_to_idr ?? $booking->quotation?->exchange_rate_to_idr);

            $amount = (float) ($payment->amount ?? 0) * $exchangeRate;
            return (string) ($payment->payment_type ?? '') === 'refund' ? -$amount : $amount;
        });

        $pendingPayments = $activeInvoices->flatMap(function ($invoice) {
            return $invoice->payments->filter(fn ($payment) => in_array((string) ($payment->status ?? ''), ['pending', 'waiting_confirmation'], true));
        })->values();

        $pendingAdjustments = $booking->adjustments
            ->filter(fn ($adjustment) => in_array((string) ($adjustment->status ?? ''), ['draft', 'pending_approval', 'approved'], true))
            ->values();

        $outstandingAmount = max($netInvoiceAmount - $totalPaidAmount, 0);
        $overpaidAmount = max($totalPaidAmount - $netInvoiceAmount, 0);
        $pendingRefundAmount = (float) $pendingPayments
            ->filter(fn ($payment) => (string) ($payment->payment_type ?? '') === 'refund')
            ->sum(function ($payment) use ($booking): float {
                if ($payment->amount_idr !== null && $payment->amount_idr !== '') {
                    return (float) $payment->amount_idr;
                }
                $currencyCode = strtoupper(trim((string) ($payment->currency_code ?? 'IDR'))) ?: 'IDR';
                $rate = $currencyCode === 'IDR'
                    ? 1.0
                    : \App\Support\Currency::snapshotRate($currencyCode, $payment->exchange_rate_to_idr ?? $booking->quotation?->exchange_rate_to_idr);
                return (float) ($payment->amount ?? 0) * $rate;
            });

        return [
            'total_invoice_amount' => $totalInvoiceAmount,
            'gross_invoice_amount' => $grossInvoiceAmount,
            'total_credit_amount' => $totalCreditAmount,
            'total_paid_amount' => $totalPaidAmount,
            'outstanding_amount' => $outstandingAmount,
            'overpaid_amount' => $overpaidAmount,
            'pending_refund_amount' => $pendingRefundAmount,
            'refundable_amount' => max($overpaidAmount - $pendingRefundAmount, 0),
            'pending_payment_ids' => $pendingPayments->pluck('id')->values()->all(),
            'pending_adjustment_ids' => $pendingAdjustments->pluck('id')->values()->all(),
            'active_invoice_ids' => $activeInvoices->pluck('id')->values()->all(),
            'billable_invoice_ids' => $billableInvoices->pluck('id')->values()->all(),
            'superseded_invoice_ids' => $supersededInvoices->pluck('id')->values()->all(),
        ];
    }

    public function detectBlockingIssues(Booking $booking, array $summary): array
    {
        $blockers = [];

        if (! in_array(BookingWorkflow::normalizeStatus((string) ($booking->status ?? '')), $this->serviceCompletedStatuses(), true)) {
            $blockers[] = 'service_not_completed';
        }
        $booking->loadMissing(['items.quotationItem', 'invoices']);
        $unresolvedItems = $booking->items
            ->reject(fn (BookingItem $item) => (string) ($item->quotationItem?->itinerary_item_type ?? '') === 'manual')
            ->filter(fn (BookingItem $item) => ! in_array((string) $item->status, [BookingItem::STATUS_USED, BookingItem::STATUS_NOT_USED, BookingItem::STATUS_CANCELLED], true));
        if ($booking->items->isEmpty() || $unresolvedItems->isNotEmpty()) {
            $blockers[] = 'services_unreconciled';
        }
        $hasFinalInvoice = $booking->invoices->contains(fn ($invoice) => (string) $invoice->invoice_type === 'final'
            && ! in_array((string) $invoice->status, ['void', 'cancelled'], true));
        if (! $hasFinalInvoice) {
            $blockers[] = 'final_invoice_missing';
        }
        $quotation = $booking->quotation;
        if (! $quotation || ! in_array((string) $quotation->status, ['approved', 'converted_to_booking', 'booking_created', 'booking_in_progress', 'in_operation', 'finalized', 'completed'], true)) {
            $blockers[] = 'quotation_missing_or_ineligible';
        }
        if ($quotation && (! $quotation->inquiry || ! in_array((string) $quotation->inquiry->status, ['accepted', 'converted_to_booking', 'completed'], true))) {
            $blockers[] = 'inquiry_missing_or_ineligible';
        }
        if ((float) ($summary['outstanding_amount'] ?? 0) > 0) {
            $blockers[] = 'outstanding_balance';
        }
        if (! empty($summary['pending_payment_ids'])) {
            $blockers[] = 'pending_payment';
        }
        if (! empty($summary['pending_adjustment_ids'])) {
            $blockers[] = 'pending_adjustment';
        }
        if ((float) ($summary['overpaid_amount'] ?? 0) > 0) {
            $blockers[] = 'overpayment_unresolved';
        }

        return $blockers;
    }

    public function markSettled(Booking $booking, int $actorId, ?string $notes = null): BookingSettlement
    {
        return DB::transaction(function () use ($booking, $actorId, $notes): BookingSettlement {
            $booking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $settlement = $this->reviewBooking($booking, $actorId, $notes);
            $blockers = (array) data_get($settlement->metadata, 'blockers', []);
            if ($blockers !== []) {
                throw new \RuntimeException('Settlement cannot be marked as settled because blockers still exist.');
            }

            $settlement->update([
                'status' => 'settled',
                'finalized_by' => $actorId ?: null,
                'finalized_at' => now(),
            ]);

            $booking->update(['status' => 'completed_settled']);
            $booking->logActivity('settlement.marked_settled', $booking, [
                'settlement_id' => $settlement->id,
                'settlement_number' => $settlement->settlement_number,
            ]);

            return $settlement->fresh(['reviewer', 'finalizer']);
        });
    }

    public function closeBooking(Booking $booking, int $actorId, ?string $notes = null): Booking
    {
        return DB::transaction(function () use ($booking, $actorId, $notes): Booking {
            $booking = Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $booking->loadMissing(['settlement']);
            $settlement = $booking->settlement;
            if (! $settlement || ! $settlement->isSettled()) {
                $booking->logActivity('booking.close_rejected', $booking, [
                    'reason' => 'settlement_not_passed',
                ]);
                throw new \RuntimeException('Booking cannot be closed because settlement is not settled yet.');
            }

            $refreshedSettlement = $this->reviewBooking($booking, $actorId, $notes);
            $blockers = (array) data_get($refreshedSettlement->metadata, 'blockers', []);
            if ($blockers !== []) {
                $booking->logActivity('booking.close_rejected', $booking, [
                    'reason' => 'settlement_blockers',
                    'blockers' => $blockers,
                ]);
                throw new \RuntimeException('Booking cannot be closed because settlement blockers still exist.');
            }

            $this->lockBookingAfterClose($booking, $actorId, $refreshedSettlement);

            return $booking->fresh(['settlement']);
        });
    }

    public function lockBookingAfterClose(Booking $booking, int $actorId, ?BookingSettlement $settlement = null): void
    {
        $booking->update(['status' => 'closed']);
        if ($settlement) {
            $settlement->update([
                'status' => 'settled',
                'finalized_by' => $settlement->finalized_by ?: ($actorId ?: null),
                'finalized_at' => $settlement->finalized_at ?: now(),
            ]);
        }

        $booking->logActivity('booking.closed', $booking, [
            'closed_by' => $actorId,
            'settlement_id' => $settlement?->id,
            'settlement_number' => $settlement?->settlement_number,
        ]);

        $booking->loadMissing('quotation.inquiry');
        $quotation = $booking->quotation;
        if ($quotation && (string) $quotation->status !== 'completed') {
            $quotation->forceFill([
                'status' => 'completed',
                'completed_at' => $quotation->completed_at ?: now(),
            ])->save();
            $quotation->logActivity('quotation.completed', $quotation, [
                'booking_id' => (int) $booking->id,
                'completed_by' => $actorId,
            ]);
        }

        $inquiry = $quotation?->inquiry;
        if ($inquiry && (string) $inquiry->status !== 'completed') {
            $inquiry->update(['status' => 'completed']);
            $inquiry->logActivity('inquiry.completed', $inquiry, [
                'booking_id' => (int) $booking->id,
                'quotation_id' => (int) $quotation->id,
                'completed_by' => $actorId,
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function serviceCompletedStatuses(): array
    {
        return [
            'service_completed',
            'reconciliation',
            'invoiced',
            'completed_settled',
            'closed',
        ];
    }

    private function resolveStatusFromBlockers(array $blockers, array $summary): string
    {
        if ($blockers === []) {
            return 'settled';
        }
        if (in_array('outstanding_balance', $blockers, true)) {
            return 'outstanding_balance';
        }
        if (in_array('pending_payment', $blockers, true)) {
            return 'pending_payment';
        }
        if (in_array('pending_adjustment', $blockers, true)) {
            return 'pending_adjustment';
        }
        if (in_array('overpayment_unresolved', $blockers, true)) {
            return ((float) ($summary['overpaid_amount'] ?? 0) > 0) ? 'refund_required' : 'overpaid';
        }

        return 'closed_blocked';
    }
}
