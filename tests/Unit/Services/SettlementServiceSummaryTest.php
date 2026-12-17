<?php

namespace Tests\Unit\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\SettlementService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SettlementServiceSummaryTest extends TestCase
{
    public function test_summary_excludes_superseded_proforma_when_final_invoice_exists(): void
    {
        $proformaPayment = new Payment;
        $proformaPayment->id = 1;
        $proformaPayment->status = 'confirmed';
        $proformaPayment->amount = 300_000;

        $proforma = new Invoice;
        $proforma->id = 10;
        $proforma->invoice_type = 'proforma';
        $proforma->status = 'partially_paid';
        $proforma->total_amount = 1_000_000;
        $proforma->setRelation('payments', new Collection([$proformaPayment]));

        $final = new Invoice;
        $final->id = 11;
        $final->invoice_type = 'final';
        $final->status = 'issued';
        $final->total_amount = 1_200_000;
        $final->setRelation('payments', new Collection);

        $booking = $this->makeBooking('invoiced', new Collection([$proforma, $final]));

        $summary = (new SettlementService)->calculateSettlementSummary($booking);

        $this->assertSame(1_200_000.0, (float) $summary['total_invoice_amount']);
        $this->assertSame(300_000.0, (float) $summary['total_paid_amount']);
        $this->assertSame(900_000.0, (float) $summary['outstanding_amount']);
        $this->assertSame(0.0, (float) $summary['overpaid_amount']);
        $this->assertSame([11], $summary['billable_invoice_ids']);
        $this->assertSame([10], $summary['superseded_invoice_ids']);
    }

    public function test_summary_counts_proforma_when_final_invoice_is_absent(): void
    {
        $proforma = new Invoice;
        $proforma->id = 20;
        $proforma->invoice_type = 'proforma';
        $proforma->status = 'paid';
        $proforma->total_amount = 1_000_000;
        $proforma->setRelation('payments', new Collection);

        $booking = $this->makeBooking('service_completed', new Collection([$proforma]));

        $summary = (new SettlementService)->calculateSettlementSummary($booking);

        $this->assertSame(1_000_000.0, (float) $summary['total_invoice_amount']);
        $this->assertSame([20], $summary['billable_invoice_ids']);
        $this->assertSame([], $summary['superseded_invoice_ids']);
    }

    public function test_settlement_accepts_booking_statuses_after_service_completion(): void
    {
        $summary = [
            'outstanding_amount' => 0,
            'pending_payment_ids' => [],
            'pending_adjustment_ids' => [],
            'overpaid_amount' => 0,
        ];

        $service = new SettlementService;

        foreach (['service_completed', 'reconciliation', 'invoiced', 'completed_settled', 'closed'] as $status) {
            $booking = $this->makeBooking($status, new Collection);

            $this->assertNotContains(
                'service_not_completed',
                $service->detectBlockingIssues($booking, $summary),
                "Expected service completion to be accepted for status {$status}."
            );
        }

        $booking = $this->makeBooking('created', new Collection);
        $this->assertContains('service_not_completed', $service->detectBlockingIssues($booking, $summary));
    }

    private function makeBooking(string $status, Collection $invoices): Booking
    {
        $booking = new Booking;
        $booking->status = $status;
        $booking->setRelation('invoices', $invoices);
        $booking->setRelation('adjustments', new Collection);

        return $booking;
    }
}
