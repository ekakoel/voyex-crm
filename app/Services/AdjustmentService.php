<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class AdjustmentService
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function createAndApply(Booking $booking, array $payload, int $actorId): BookingAdjustment
    {
        return DB::transaction(function () use ($booking, $payload, $actorId) {
            $data = $this->normalizePayload($payload);
            $this->assertOwnership($booking, $data);
            $data['booking_id'] = $booking->id;
            $data['adjustment_number'] = $this->generateAdjustmentNumber();
            // Booking adjustments are applied immediately. Use an internal
            // approved state only while applying so Proforma calculation can
            // include this record in the same transaction.
            $data['status'] = 'approved';
            $data['requested_by'] = $actorId ?: null;
            $data['requested_at'] = now();

            $adjustment = BookingAdjustment::query()->create($data);
            $adjustment->setRelation('booking', $booking);
            $booking->logActivity('adjustment.created', $booking, [
                'adjustment_id' => $adjustment->id,
                'adjustment_number' => $adjustment->adjustment_number,
            ]);

            return $this->apply($adjustment, $actorId);
        });
    }

    public function updateDraft(BookingAdjustment $adjustment, array $payload, int $actorId): BookingAdjustment
    {
        if (! $adjustment->isDraft()) {
            throw new \RuntimeException('Only draft adjustment can be edited.');
        }

        $data = $this->normalizePayload($payload);
        $this->assertOwnership($adjustment->booking()->firstOrFail(), $data);
        $adjustment->update($data);
        $adjustment->booking?->logActivity('adjustment.updated', $adjustment->booking, [
            'adjustment_id' => $adjustment->id,
            'adjustment_number' => $adjustment->adjustment_number,
            'updated_by' => $actorId,
        ]);

        return $adjustment->fresh();
    }

    public function submitForApproval(BookingAdjustment $adjustment, int $actorId): BookingAdjustment
    {
        if (! $adjustment->canSubmit()) {
            throw new \RuntimeException('Adjustment cannot be submitted.');
        }

        $adjustment->update([
            'status' => 'pending_approval',
            'requested_by' => $actorId ?: $adjustment->requested_by,
            'requested_at' => now(),
        ]);

        $adjustment->booking?->logActivity('adjustment.submitted', $adjustment->booking, [
            'adjustment_id' => $adjustment->id,
            'adjustment_number' => $adjustment->adjustment_number,
        ]);

        return $adjustment->fresh();
    }

    public function approve(BookingAdjustment $adjustment, int $actorId): BookingAdjustment
    {
        if (! $adjustment->canApprove()) {
            throw new \RuntimeException('Adjustment cannot be approved.');
        }

        $adjustment->update([
            'status' => 'approved',
            'approved_by' => $actorId ?: null,
            'approved_at' => now(),
            'rejected_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);

        $adjustment->booking?->logActivity('adjustment.approved', $adjustment->booking, [
            'adjustment_id' => $adjustment->id,
            'adjustment_number' => $adjustment->adjustment_number,
        ]);

        return $adjustment->fresh();
    }

    public function reject(BookingAdjustment $adjustment, int $actorId, ?string $reason = null): BookingAdjustment
    {
        if (! $adjustment->canReject()) {
            throw new \RuntimeException('Adjustment cannot be rejected.');
        }

        $adjustment->update([
            'status' => 'rejected',
            'rejected_by' => $actorId ?: null,
            'rejected_at' => now(),
            'rejection_reason' => trim((string) $reason) ?: null,
        ]);

        $adjustment->booking?->logActivity('adjustment.rejected', $adjustment->booking, [
            'adjustment_id' => $adjustment->id,
            'adjustment_number' => $adjustment->adjustment_number,
            'rejection_reason' => $adjustment->rejection_reason,
        ]);

        return $adjustment->fresh();
    }

    public function cancel(BookingAdjustment $adjustment, int $actorId, ?string $reason = null): BookingAdjustment
    {
        if (! $adjustment->canCancel()) {
            throw new \RuntimeException('Adjustment cannot be cancelled.');
        }

        $metadata = (array) ($adjustment->metadata ?? []);
        if (trim((string) $reason) !== '') {
            $metadata['cancel_reason'] = trim((string) $reason);
        }

        $adjustment->update([
            'status' => 'cancelled',
            'metadata' => $metadata !== [] ? $metadata : null,
        ]);

        $adjustment->booking?->logActivity('adjustment.cancelled', $adjustment->booking, [
            'adjustment_id' => $adjustment->id,
            'adjustment_number' => $adjustment->adjustment_number,
        ]);

        return $adjustment->fresh();
    }

    public function apply(BookingAdjustment $adjustment, int $actorId): BookingAdjustment
    {
        if (! $adjustment->canApply()) {
            throw new \RuntimeException('Adjustment cannot be applied.');
        }

        return DB::transaction(function () use ($adjustment, $actorId) {
            $adjustment->refresh();
            if (! $adjustment->canApply()) {
                throw new \RuntimeException('Adjustment cannot be applied.');
            }
            $adjustment->loadMissing(['booking', 'invoice']);

            $this->applyRequestedBookingOperation($adjustment, $actorId);
            $generatedInvoiceId = $this->applyFinancialImpact($adjustment, $actorId);

            $adjustment->update([
                'status' => 'applied',
                'applied_by' => $actorId ?: null,
                'applied_at' => now(),
                'generated_invoice_id' => $generatedInvoiceId,
            ]);
            if (! $generatedInvoiceId) {
                $this->refreshEditableProforma($adjustment->booking);
            }

            $adjustment->booking?->logActivity('adjustment.applied', $adjustment->booking, [
                'adjustment_id' => $adjustment->id,
                'adjustment_number' => $adjustment->adjustment_number,
                'generated_invoice_id' => $generatedInvoiceId,
            ]);

            if (data_get($adjustment->metadata, 'operation.action') === 'cancel_booking_item') {
                app(BookingLifecycleService::class)->advanceIfReady($adjustment->booking, 'service_item_cancellation_applied');
            }

            return $adjustment->fresh();
        });
    }

    public function applyFinancialImpact(BookingAdjustment $adjustment, int $actorId): ?int
    {
        if (! $adjustment->isFinancial()) {
            return null;
        }

        $booking = $adjustment->booking;
        if (! $booking) {
            throw new \RuntimeException('Adjustment booking relation is missing.');
        }

        // Approved adjustments are folded into an editable Proforma. Once an invoice
        // is issued, subsequent changes receive their own adjustment/credit-note invoice.
        $metadata = (array) ($adjustment->metadata ?? []);
        $includedProformaId = (int) ($metadata['included_in_proforma_id'] ?? 0);
        $includedProforma = $includedProformaId > 0 ? Invoice::query()->find($includedProformaId) : null;
        if ($includedProforma && in_array((string) $includedProforma->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true)) {
            return null;
        }

        $hasIssuedInvoice = $booking->invoices()
            ->whereIn('status', ['issued', 'partially_paid', 'paid', 'overpaid'])
            ->exists();

        if (! $hasIssuedInvoice) {
            // Before the first invoice is issued, every approved financial
            // adjustment belongs in the booking Proforma, whether or not it exists yet.
            $this->invoiceService->generateProformaForBooking($booking->fresh());
            return null;
        }

        $type = 'adjustment';
        if ((string) $adjustment->adjustment_type === 'cancellation_fee') {
            $type = 'cancellation_fee';
        } elseif (in_array((string) $adjustment->impact_type, ['refund', 'credit'], true)
            || (string) $adjustment->adjustment_type === 'refund') {
            $type = 'credit_note';
        }

        $amount = abs((float) ($adjustment->calculated_amount ?? $adjustment->amount ?? 0));
        if ($amount <= 0) {
            throw new \RuntimeException('Adjustment amount must be greater than zero for financial impact.');
        }

        $amounts = $this->invoiceService->computeAmounts($amount, 0, 0, 0);
        $sourceInvoice = $adjustment->invoice;
        $notes = trim((string) $adjustment->title).' | '.trim((string) ($adjustment->reason ?? ''));
        if ($sourceInvoice) {
            $notes .= ' | '.ui_phrase('Related invoice: :invoice', ['invoice' => $sourceInvoice->invoice_number]);
        }

        $invoice = Invoice::query()->create(array_merge($amounts, [
            'invoice_number' => 'INV-ADJ-'.now()->format('Ymd').'-'.random_int(1000, 9999),
            'booking_id' => $booking->id,
            'invoice_type' => $type,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'draft',
            'generated_by' => $actorId ?: null,
            'notes' => $notes,
        ]));

        $booking->logActivity('adjustment.invoice_generated', $booking, [
            'adjustment_id' => $adjustment->id,
            'invoice_id' => $invoice->id,
            'invoice_type' => $invoice->invoice_type,
            'amount' => (float) $invoice->total_amount,
        ]);

        return (int) $invoice->id;
    }

    private function applyRequestedBookingOperation(BookingAdjustment $adjustment, int $actorId): void
    {
        $operation = (array) data_get($adjustment->metadata, 'operation', []);
        if (($operation['action'] ?? null) !== 'cancel_booking_item') {
            return;
        }

        $bookingItemId = (int) ($operation['booking_item_id'] ?? $adjustment->booking_item_id ?? 0);
        $bookingItem = BookingItem::query()
            ->where('booking_id', $adjustment->booking_id)
            ->lockForUpdate()
            ->findOrFail($bookingItemId);

        if ($bookingItem->isCancelled()) {
            return;
        }
        if ((string) $bookingItem->status === BookingItem::STATUS_USED) {
            throw new \RuntimeException('Used services cannot be cancelled. Record a financial adjustment instead.');
        }

        $snapshot = (array) ($operation['cancellation_policy_snapshot'] ?? []);
        if (isset($snapshot['applied']) && is_array($snapshot['applied'])) {
            $snapshot['applied']['applied_at'] = now()->toIso8601String();
        }

        $bookingItem->update([
            'status' => BookingItem::STATUS_CANCELLED,
            'cancellation_fee' => (float) ($operation['cancellation_fee'] ?? 0),
            'cancellation_fee_calculated' => (float) ($operation['cancellation_fee_calculated'] ?? 0),
            'cancellation_fee_overridden' => (bool) ($operation['cancellation_fee_overridden'] ?? false),
            'cancelled_at' => $operation['cancelled_at'] ?? now(),
            'cancellation_policy_snapshot' => $snapshot !== [] ? $snapshot : $bookingItem->cancellation_policy_snapshot,
        ]);

        $voucher = $bookingItem->voucher()->lockForUpdate()->first();
        if ($voucher && (string) $voucher->status !== BookingItemVoucher::STATUS_USED) {
            $voucher->update([
                'status' => BookingItemVoucher::STATUS_CANCELLED,
                'updated_by' => $actorId ?: null,
            ]);
        }
    }

    private function refreshEditableProforma(?Booking $booking): void
    {
        if (! $booking) {
            return;
        }

        $booking->loadMissing('invoices');
        $hasEditableProforma = $booking->invoices->contains(
            fn ($invoice) => (string) $invoice->invoice_type === 'proforma'
                && (string) $invoice->status === 'draft'
        );

        if ($hasEditableProforma) {
            $this->invoiceService->generateProformaForBooking($booking->fresh());
        }
    }

    public function generateAdjustmentNumber(): string
    {
        do {
            $number = 'ADJ-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (BookingAdjustment::query()->where('adjustment_number', $number)->exists());

        return $number;
    }

    private function normalizePayload(array $payload): array
    {
        return [
            'booking_item_id' => ! empty($payload['booking_item_id']) ? (int) $payload['booking_item_id'] : null,
            'quotation_id' => ! empty($payload['quotation_id']) ? (int) $payload['quotation_id'] : null,
            'invoice_id' => ! empty($payload['invoice_id']) ? (int) $payload['invoice_id'] : null,
            'payment_id' => ! empty($payload['payment_id']) ? (int) $payload['payment_id'] : null,
            'adjustment_type' => (string) ($payload['adjustment_type'] ?? 'manual_adjustment'),
            'type' => (string) ($payload['type'] ?? $payload['adjustment_type'] ?? 'manual_adjustment'),
            'title' => trim((string) ($payload['title'] ?? '')),
            'description' => trim((string) ($payload['description'] ?? '')) ?: null,
            'reason' => trim((string) ($payload['reason'] ?? '')) ?: null,
            'amount' => (float) ($payload['amount'] ?? 0),
            'amount_type' => (string) ($payload['amount_type'] ?? 'fixed'),
            'percentage' => isset($payload['percentage']) ? (float) $payload['percentage'] : null,
            'calculated_amount' => isset($payload['calculated_amount']) ? (float) $payload['calculated_amount'] : (float) ($payload['amount'] ?? 0),
            'currency_code' => $payload['currency_code'] ?? null,
            'impact_type' => (string) ($payload['impact_type'] ?? 'non_financial'),
            'created_by' => ! empty($payload['created_by']) ? (int) $payload['created_by'] : null,
            'metadata' => is_array($payload['metadata'] ?? null) ? $payload['metadata'] : null,
        ];
    }

    private function assertOwnership(Booking $booking, array $data): void
    {
        if (! empty($data['booking_item_id']) && ! $booking->items()->whereKey((int) $data['booking_item_id'])->exists()) {
            throw new \RuntimeException('Selected booking item does not belong to this booking.');
        }

        if (! empty($data['quotation_id']) && (int) $data['quotation_id'] !== (int) $booking->quotation_id) {
            throw new \RuntimeException('Selected quotation does not belong to this booking.');
        }

        if (! empty($data['invoice_id']) && ! $booking->invoices()->whereKey((int) $data['invoice_id'])->exists()) {
            throw new \RuntimeException('Selected invoice does not belong to this booking.');
        }

        if (! empty($data['payment_id'])) {
            $paymentExists = $booking->invoices()
                ->whereHas('payments', fn ($paymentQuery) => $paymentQuery->whereKey((int) $data['payment_id']))
                ->exists();
            if (! $paymentExists) {
                throw new \RuntimeException('Selected payment does not belong to this booking invoices.');
            }
        }
    }
}
