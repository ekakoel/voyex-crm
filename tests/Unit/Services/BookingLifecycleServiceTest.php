<?php

namespace Tests\Unit\Services;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BookingLifecycleService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class BookingLifecycleServiceTest extends TestCase
{
    private BookingLifecycleService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(BookingLifecycleService::class);
    }

    public function test_snapshot_reports_created_booking_blockers_in_priority_order(): void
    {
        $items = collect([
            $this->item(['status' => BookingItem::STATUS_ACTIVE]),
            $this->item(['status' => BookingItem::STATUS_BOOKED]),
            $this->item(['dispatch_status' => BookingItem::DISPATCH_PENDING]),
            $this->item(['status' => BookingItem::STATUS_CANCELLED]),
        ]);

        $booking = $this->booking('created', $items, collect([
            $this->invoice('proforma', 'issued'),
        ]));

        $snapshot = $this->service->snapshot($booking);

        $this->assertSame('needs_confirmation', $snapshot['stage']);
        $this->assertSame(4, $snapshot['counts']['items']);
        $this->assertSame(3, $snapshot['counts']['active_items']);
        $this->assertSame(1, $snapshot['counts']['unbooked']);
        $this->assertSame(2, $snapshot['counts']['voucher_missing']);
        $this->assertSame(1, $snapshot['counts']['dispatch_pending']);
        $this->assertFalse($snapshot['payment_satisfied']);
        $this->assertTrue($snapshot['has_proforma']);
        $this->assertSame('book_items', $snapshot['next_action']['key']);

        $blockerKeys = array_column($snapshot['blockers'], 'key');
        $this->assertSame(
            ['items_unbooked', 'vouchers_missing', 'payment_required'],
            $blockerKeys
        );
    }

    public function test_snapshot_recommends_mark_ready_when_all_gates_pass(): void
    {
        $items = collect([$this->item([], true)]);
        $booking = $this->booking('created', $items, collect([
            $this->invoice('proforma', 'paid', true),
        ]));

        $snapshot = $this->service->snapshot($booking);

        $this->assertTrue($snapshot['all_items_ready']);
        $this->assertTrue($snapshot['payment_satisfied']);
        $this->assertSame([], $snapshot['blockers']);
        $this->assertSame('mark_ready', $snapshot['next_action']['key']);
    }

    public function test_snapshot_treats_legacy_ready_status_as_pending_confirmation(): void
    {
        $items = collect([$this->item([], true)]);
        $invoices = collect([$this->invoice('proforma', 'paid', true)]);

        $legacy = $this->service->snapshot($this->booking('confirmed', $items, $invoices));
        $this->assertSame('ready_to_operate', $legacy['status']);
        $this->assertSame('confirmed', $legacy['raw_status']);
        $this->assertSame('mark_ready', $legacy['next_action']['key']);

        $canonical = $this->service->snapshot($this->booking('ready_to_operate', $items, $invoices));
        $this->assertSame('start_operation', $canonical['next_action']['key']);
    }

    public function test_snapshot_requests_unpaid_legacy_booking_payment_before_ready(): void
    {
        $items = collect([$this->item([], true)]);
        $booking = $this->booking('awaiting_dp', $items, collect([
            $this->invoice('proforma', 'issued'),
        ]));

        $snapshot = $this->service->snapshot($booking);

        $this->assertSame('ready_to_operate', $snapshot['status']);
        $this->assertSame('record_payment', $snapshot['next_action']['key']);
    }

    public function test_snapshot_requests_reconciliation_when_service_items_are_unresolved(): void
    {
        $items = collect([
            $this->item(['status' => BookingItem::STATUS_USED], true),
            $this->item(['status' => BookingItem::STATUS_BOOKED], true),
        ]);

        $snapshot = $this->service->snapshot($this->booking('service_completed', $items, collect()));

        $this->assertSame(1, $snapshot['counts']['unresolved']);
        $this->assertSame('finish_reconciliation', $snapshot['next_action']['key']);
        $this->assertContains('items_unresolved', array_column($snapshot['blockers'], 'key'));
        $this->assertContains('final_invoice_missing', array_column($snapshot['blockers'], 'key'));
    }

    public function test_snapshot_marks_paid_invoice_for_settlement_and_settled_booking_for_closure(): void
    {
        $invoices = collect([$this->invoice('final', 'paid', true)]);

        $invoiced = $this->service->snapshot($this->booking('invoiced', collect(), $invoices));
        $this->assertSame('mark_settled', $invoiced['next_action']['key']);
        $this->assertSame([], $invoiced['blockers']);

        $settled = $this->service->snapshot($this->booking('completed_settled', collect(), $invoices));
        $this->assertSame('close_booking', $settled['next_action']['key']);
    }

    public function test_snapshot_has_no_next_action_for_cancelled_booking_and_merges_timeline(): void
    {
        $voucher = new BookingItemVoucher(['voucher_number' => 'VCH-9']);
        $voucher->issued_at = now()->subMinute();

        $item = $this->item([], false);
        $item->setRelation('voucher', $voucher);

        $booking = $this->booking('cancelled', collect([$item]), collect());

        $snapshot = $this->service->snapshot($booking);

        $this->assertTrue($snapshot['is_final']);
        $this->assertNull($snapshot['next_action']);
        $this->assertSame('voucher', $snapshot['timeline'][0]['type']);
    }

    public function test_cancelled_voucher_and_open_issue_do_not_make_service_ready(): void
    {
        $cancelledVoucherItem = $this->item([], true);
        $cancelledVoucherItem->voucher->status = BookingItemVoucher::STATUS_CANCELLED;

        $issueReportedItem = $this->item([], true);
        $issueReportedItem->dispatch_status = BookingItem::DISPATCH_ISSUE;

        $cancelledVoucher = $this->service->snapshot($this->booking(
            'created',
            collect([$cancelledVoucherItem]),
            collect([$this->invoice('proforma', 'paid', true)])
        ));
        $this->assertFalse($cancelledVoucher['all_items_ready']);

        $openIssue = $this->service->snapshot($this->booking(
            'created',
            collect([$issueReportedItem]),
            collect([$this->invoice('proforma', 'paid', true)])
        ));
        $this->assertFalse($openIssue['all_items_ready']);
    }

    private function booking(string $status, Collection $items, Collection $invoices): Booking
    {
        $booking = new Booking(['status' => $status]);
        $booking->id = 100;
        $booking->setRelation('items', $items);
        $booking->setRelation('invoices', $invoices);
        $booking->setRelation('activities', collect());
        $booking->setRelation('settlement', null);

        return $booking;
    }

    private function item(array $attributes = [], bool $withVoucher = false): BookingItem
    {
        $item = new BookingItem(array_merge([
            'description' => 'City tour',
            'status' => BookingItem::STATUS_BOOKED,
            'dispatch_status' => BookingItem::DISPATCH_READY,
        ], $attributes));
        $item->id = random_int(1, 9999);
        $item->setRelation('latestBookingLog', null);
        $item->setRelation('voucher', $withVoucher
            ? new BookingItemVoucher(['voucher_number' => 'VCH-'.$item->id, 'status' => BookingItemVoucher::STATUS_GENERATED])
            : null);

        return $item;
    }

    private function invoice(string $type, string $status, bool $confirmedPayment = false): Invoice
    {
        $invoice = new Invoice([
            'invoice_type' => $type,
            'status' => $status,
        ]);
        $invoice->id = random_int(1, 9999);
        $invoice->setRelation('payments', $confirmedPayment
            ? collect([new Payment(['status' => 'confirmed'])])
            : collect());

        return $invoice;
    }
}
