<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly BookingLifecycleService $bookingLifecycleService,
        private readonly InvoiceService $invoiceService,
    ) {}

    public function createPayment(Invoice $invoice, array $payload, ?UploadedFile $proofFile, int $actorId): Payment
    {
        return DB::transaction(function () use ($invoice, $payload, $proofFile, $actorId): Payment {
            $invoice = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();
            $invoice->loadMissing('booking.quotation');

            $type = (string) ($payload['payment_type'] ?? 'full_payment');
            if (! $invoice->canReceivePayment($type)) {
                throw new \RuntimeException('Invoice cannot receive payment for current status.');
            }

            $quotation = $invoice->booking?->quotation;
            $currencyCode = strtoupper((string) ($quotation?->currency_code ?? 'IDR'));
            $exchangeRateToIdr = $currencyCode === 'IDR'
                ? 1.0
                : \App\Support\Currency::snapshotRate($currencyCode, $quotation?->exchange_rate_to_idr);
            $paymentAmount = (float) ($payload['amount'] ?? 0);
            if ($type === 'refund') {
                $confirmedNetIdr = (float) $invoice->confirmedPayments()
                    ->selectRaw("COALESCE(SUM(CASE WHEN payment_type = 'refund' THEN -1 ELSE 1 END * CASE WHEN amount_idr IS NOT NULL THEN amount_idr ELSE amount * COALESCE(NULLIF(exchange_rate_to_idr, 0), ?) END), 0) as aggregate", [$exchangeRateToIdr])
                    ->value('aggregate');
                $pendingRefundsIdr = (float) $invoice->payments()
                    ->where('payment_type', 'refund')
                    ->whereIn('status', ['pending', 'waiting_confirmation'])
                    ->selectRaw("COALESCE(SUM(CASE WHEN amount_idr IS NOT NULL THEN amount_idr ELSE amount * COALESCE(NULLIF(exchange_rate_to_idr, 0), ?) END), 0) as aggregate", [$exchangeRateToIdr])
                    ->value('aggregate');
                $requestedRefundIdr = round($paymentAmount * $exchangeRateToIdr, 2);
                if ($requestedRefundIdr <= 0 || $requestedRefundIdr > max(0, $confirmedNetIdr - $pendingRefundsIdr)) {
                    throw new \RuntimeException('Refund amount exceeds the confirmed refundable payment balance.');
                }
            }

            $proofPath = null;
            if ($proofFile) {
                $proofPath = $proofFile->store('payments/proofs', 'public');
            }

            $payment = Payment::query()->create([
                'invoice_id' => $invoice->id,
                'payment_number' => $this->generatePaymentNumber(),
                'payment_type' => $type,
                'payment_date' => $payload['payment_date'],
                'amount' => $paymentAmount,
                'amount_idr' => round($paymentAmount * $exchangeRateToIdr, 2),
                'currency_code' => $currencyCode,
                'currency_symbol' => trim((string) ($quotation?->currency_symbol ?? '')) ?: $currencyCode,
                'exchange_rate_to_idr' => $exchangeRateToIdr,
                'method' => $payload['method'] ?? null,
                'reference_number' => $payload['reference_number'] ?? null,
                'proof_path' => $proofPath,
                'status' => (string) ($payload['status'] ?? 'pending'),
                'notes' => $payload['notes'] ?? null,
                'created_by' => $actorId ?: null,
            ]);

            if ($payment->status === 'confirmed') {
                $payment->confirmed_by = $actorId ?: null;
                $payment->confirmed_at = now();
                $payment->save();
            }

            $this->recalculateInvoicePaymentState($invoice->fresh(), $actorId);
            $this->advanceBookingAfterPayment($invoice, 'payment_created');
            $this->logInvoicePaymentEvent(
                'payment.created',
                $invoice,
                $actorId,
                [
                    'payment_id' => $payment->id,
                    'payment_number' => $payment->payment_number,
                    'status' => $payment->status,
                ]
            );

            return $payment->fresh();
        });
    }

    public function confirmPayment(Payment $payment, int $actorId): Payment
    {
        return DB::transaction(function () use ($payment, $actorId): Payment {
            $payment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            if (! $payment->canBeConfirmed()) {
                throw new \RuntimeException('Payment cannot be confirmed.');
            }
            $invoice = Invoice::query()->whereKey($payment->invoice_id)->lockForUpdate()->firstOrFail();
            if (! in_array((string) $invoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true)) {
                throw new \RuntimeException('Payment cannot be confirmed for current invoice status.');
            }
            if (in_array((string) ($invoice->invoice_type ?? ''), ['credit_note', 'refund'], true)) {
                throw new \RuntimeException('Credit notes cannot receive customer payments.');
            }

            $payment->status = 'confirmed';
            $payment->confirmed_by = $actorId ?: null;
            $payment->confirmed_at = now();
            $payment->rejected_by = null;
            $payment->rejected_at = null;
            $payment->rejection_reason = null;
            $payment->save();

            $this->recalculateInvoicePaymentState($invoice, $actorId);
            $this->advanceBookingAfterPayment($invoice, 'payment_confirmed');
            $this->logInvoicePaymentEvent(
                'payment.confirmed',
                $invoice,
                $actorId,
                ['payment_id' => $payment->id, 'payment_number' => $payment->payment_number]
            );

            return $payment->fresh();
        });
    }

    public function rejectPayment(Payment $payment, int $actorId, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $actorId, $reason): Payment {
            $payment->refresh();
            if (! $payment->canBeRejected()) {
                throw new \RuntimeException('Payment cannot be rejected.');
            }
            $invoice = $payment->invoice()->firstOrFail();
            if (! in_array((string) $invoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true)) {
                throw new \RuntimeException('Payment cannot be rejected for current invoice status.');
            }

            $payment->status = 'rejected';
            $payment->rejected_by = $actorId ?: null;
            $payment->rejected_at = now();
            $payment->rejection_reason = trim((string) $reason) ?: null;
            $payment->confirmed_by = null;
            $payment->confirmed_at = null;
            $payment->save();

            $this->recalculateInvoicePaymentState($invoice, $actorId);
            $this->logInvoicePaymentEvent(
                'payment.rejected',
                $invoice,
                $actorId,
                ['payment_id' => $payment->id, 'payment_number' => $payment->payment_number, 'reason' => $payment->rejection_reason]
            );

            return $payment->fresh();
        });
    }

    public function cancelPayment(Payment $payment, int $actorId, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $note, $actorId): Payment {
            $payment->refresh();
            if (! $payment->isCancellable()) {
                throw new \RuntimeException('Payment cannot be cancelled.');
            }
            $invoice = $payment->invoice()->firstOrFail();
            if (! in_array((string) $invoice->status, ['issued', 'partially_paid', 'paid', 'overpaid'], true)) {
                throw new \RuntimeException('Payment cannot be cancelled for current invoice status.');
            }

            $payment->status = 'cancelled';
            if (trim((string) $note) !== '') {
                $payment->notes = trim((string) $note);
            }
            $payment->save();

            $this->recalculateInvoicePaymentState($invoice, $actorId);
            $this->logInvoicePaymentEvent(
                'payment.cancelled',
                $invoice,
                $actorId,
                ['payment_id' => $payment->id, 'payment_number' => $payment->payment_number]
            );

            return $payment->fresh();
        });
    }

    public function recalculateInvoicePaymentState(Invoice $invoice, ?int $actorId = null): Invoice
    {
        $invoice->loadMissing(['confirmedPayments', 'booking.quotation']);
        $quotationExchangeRate = \App\Support\Currency::snapshotRate(strtoupper((string) ($invoice->booking?->quotation?->currency_code ?? 'IDR')), $invoice->booking?->quotation?->exchange_rate_to_idr);
        $confirmedDirectPaid = (float) ($invoice->confirmedPayments()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN payment_type = 'refund' THEN -1 ELSE 1 END * CASE
                    WHEN amount_idr IS NOT NULL THEN amount_idr
                    WHEN COALESCE(NULLIF(UPPER(TRIM(currency_code)), ''), 'IDR') = 'IDR' THEN amount
                    ELSE amount * COALESCE(NULLIF(exchange_rate_to_idr, 0), ?)
                END), 0) as aggregate",
                [$quotationExchangeRate]
            )
            ->value('aggregate') ?? 0);
        $confirmedPaid = round($confirmedDirectPaid + (float) ($invoice->credit_applied_amount ?? 0), 2);
        $before = [
            'status' => $invoice->status,
            'paid_amount' => (float) ($invoice->paid_amount ?? 0),
            'balance_amount' => (float) ($invoice->balance_amount ?? 0),
        ];
        $invoice->paid_amount = $confirmedPaid;
        $invoice->recalculateBalance();
        $invoice->save();
        $this->syncInstallmentPayments($invoice, $confirmedDirectPaid);
        $fresh = $invoice->fresh();
        $after = [
            'status' => $fresh->status,
            'paid_amount' => (float) ($fresh->paid_amount ?? 0),
            'balance_amount' => (float) ($fresh->balance_amount ?? 0),
        ];

        if ($before !== $after) {
            $this->logInvoicePaymentEvent('invoice.payment_state_recalculated', $fresh, $actorId, [
                'before' => $before,
                'after' => $after,
            ]);
        }

        if (in_array((string) ($fresh->invoice_type ?? ''), ['proforma', 'adjustment', 'additional_charge', 'cancellation_fee', 'credit_note', 'refund'], true)) {
            $this->syncFinalInvoiceCredit($fresh);
        }

        return $fresh;
    }

    private function syncFinalInvoiceCredit(Invoice $proforma): void
    {
        $booking = $proforma->booking()->with(['quotation', 'invoices.payments'])->first();
        if (! $booking) {
            return;
        }

        $finalInvoice = $booking->invoices
            ->first(fn (Invoice $invoice) => (string) $invoice->invoice_type === 'final'
                && ! in_array((string) $invoice->status, ['void', 'cancelled', 'revised'], true));
        if (! $finalInvoice) {
            return;
        }

        $creditApplied = $this->invoiceService->confirmedPriorInvoicePaymentsIdr($booking);
        $quotationCurrencyCode = strtoupper((string) ($booking->quotation?->currency_code ?? 'IDR')) ?: 'IDR';
        $quotationExchangeRate = \App\Support\Currency::snapshotRate(
            $quotationCurrencyCode,
            $booking->quotation?->exchange_rate_to_idr
        );
        $confirmedFinalPayments = $finalInvoice->confirmedPayments();
        $hasInvalidLegacyPaymentRate = (clone $confirmedFinalPayments)
            ->whereNull('amount_idr')
            ->where('exchange_rate_to_idr', '<', 0)
            ->exists();
        $hasUnresolvableLegacyPaymentCurrency = (clone $confirmedFinalPayments)
            ->whereNull('amount_idr')
            ->where(function ($query) use ($quotationCurrencyCode): void {
                $query->whereNull('exchange_rate_to_idr')
                    ->orWhere('exchange_rate_to_idr', '=', 0);
            })
            ->whereRaw("COALESCE(NULLIF(UPPER(TRIM(currency_code)), ''), 'IDR') NOT IN ('IDR', ?)", [$quotationCurrencyCode])
            ->exists();

        if ($hasInvalidLegacyPaymentRate || $hasUnresolvableLegacyPaymentCurrency) {
            throw new \InvalidArgumentException('A confirmed legacy payment is missing a valid exchange-rate snapshot for its currency.');
        }

        $directPaid = (float) $finalInvoice->confirmedPayments()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN payment_type = 'refund' THEN -1 ELSE 1 END * CASE
                    WHEN amount_idr IS NOT NULL THEN amount_idr
                    WHEN COALESCE(NULLIF(UPPER(TRIM(currency_code)), ''), 'IDR') = 'IDR' THEN amount
                    ELSE amount * CASE WHEN exchange_rate_to_idr > 0 THEN exchange_rate_to_idr ELSE ? END
                END), 0) as aggregate",
                [$quotationExchangeRate]
            )
            ->value('aggregate');
        $finalInvoice->credit_applied_amount = $creditApplied;
        $finalInvoice->paid_amount = round($creditApplied + $directPaid, 2);
        $finalInvoice->balance_amount = max((float) $finalInvoice->total_amount - (float) $finalInvoice->paid_amount, 0);
        if ((string) $finalInvoice->status !== 'draft') {
            $finalInvoice->recalculateBalance();
        }
        $finalInvoice->save();
        $this->syncInstallmentPayments($finalInvoice, $directPaid);
    }

    private function syncInstallmentPayments(Invoice $invoice, float $directPaid): void
    {
        if (! $invoice->relationLoaded('installments')) {
            $invoice->load('installments');
        }
        if ($invoice->installments->isEmpty()) {
            return;
        }

        $remainingPaid = max(0, round($directPaid, 2));
        foreach ($invoice->installments as $installment) {
            $applied = min((float) $installment->amount_idr, $remainingPaid);
            $installment->paid_amount_idr = round($applied, 2);
            $installment->status = $applied >= (float) $installment->amount_idr ? 'paid' : 'pending';
            $installment->save();
            $remainingPaid = round(max(0, $remainingPaid - $applied), 2);
        }
    }

    public function generatePaymentNumber(): string
    {
        do {
            $number = 'PAY-'.now()->format('Ymd').'-'.random_int(1000, 9999);
        } while (Payment::query()->where('payment_number', $number)->exists());

        return $number;
    }

    private function advanceBookingAfterPayment(Invoice $invoice, string $trigger): void
    {
        $booking = $invoice->fresh()?->booking;
        if (! $booking) {
            return;
        }

        $this->bookingLifecycleService->advanceIfReady($booking, $trigger);
    }

    private function logInvoicePaymentEvent(string $action, Invoice $invoice, ?int $actorId, array $properties = []): void
    {
        ActivityLog::query()->create([
            'user_id' => $actorId,
            'module' => 'Invoice',
            'action' => $action,
            'subject_id' => $invoice->getKey(),
            'subject_type' => $invoice->getMorphClass(),
            'properties' => $properties !== [] ? $properties : null,
        ]);
    }
}
