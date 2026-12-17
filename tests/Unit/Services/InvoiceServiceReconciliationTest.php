<?php

namespace Tests\Unit\Services;

use App\Models\Booking;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Models\BookingItemVoucher;
use App\Models\BookingAdditionalCharge;
use App\Services\InvoiceService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class InvoiceServiceReconciliationTest extends TestCase
{
    public function test_installment_plan_divides_balance_evenly_and_preserves_the_cent_remainder(): void
    {
        $amounts = (new InvoiceService)->installmentAmounts(100.01, 3);

        $this->assertSame([33.34, 33.34, 33.33], $amounts);
        $this->assertSame(100.01, array_sum($amounts));
        $this->assertSame([0.0], (new InvoiceService)->installmentAmounts(0, 1));
    }

    public function test_proforma_subtotal_requires_vouchers_for_operational_items_and_includes_all_additional_charges(): void
    {
        $bookedItem = new BookingItem;
        $bookedItem->status = BookingItem::STATUS_BOOKED;
        $bookedItem->total = 100_000;
        $generatedVoucher = new BookingItemVoucher;
        $generatedVoucher->status = BookingItemVoucher::STATUS_GENERATED;
        $bookedItem->setRelation('voucher', $generatedVoucher);

        $usedItem = new BookingItem;
        $usedItem->status = BookingItem::STATUS_USED;
        $usedItem->total = 50_000;
        $usedVoucher = new BookingItemVoucher;
        $usedVoucher->status = BookingItemVoucher::STATUS_USED;
        $usedItem->setRelation('voucher', $usedVoucher);

        $includedCharge = new BookingAdditionalCharge;
        $includedCharge->status = 'included';
        $includedCharge->total = 20_000;

        $excludedCharge = new BookingAdditionalCharge;
        $excludedCharge->status = 'excluded';
        $excludedCharge->total = 30_000;

        $pendingCharge = new BookingAdditionalCharge;
        $pendingCharge->status = 'pending';
        $pendingCharge->total = 40_000;

        $service = new InvoiceService;

        $this->assertSame(
            240_000.0,
            $service->calculateProformaSubtotal(
                new Collection([$bookedItem, $usedItem]),
                new Collection([$includedCharge, $excludedCharge, $pendingCharge])
            )
        );
        $this->assertSame(
            50_000.0,
            $service->calculateProformaSubtotal([], new Collection([$includedCharge, $excludedCharge]))
        );

        $unbookedItem = new BookingItem;
        $unbookedItem->status = BookingItem::STATUS_ACTIVE;
        $unbookedItem->total = 10_000;
        $unbookedItem->setRelation('voucher', $generatedVoucher);

        $this->assertNull(
            $service->calculateProformaSubtotal(new Collection([$unbookedItem]), new Collection([$includedCharge]))
        );

        $missingVoucherItem = new BookingItem;
        $missingVoucherItem->status = BookingItem::STATUS_BOOKED;
        $missingVoucherItem->total = 10_000;
        $missingVoucherItem->setRelation('voucher', null);

        $this->assertNull(
            $service->calculateProformaSubtotal(new Collection([$missingVoucherItem]), new Collection([$includedCharge]))
        );
    }

    public function test_final_amount_includes_booked_services_and_adjustments_not_reflected_in_item_totals(): void
    {
        $booking = new Booking;

        $usedItem = new BookingItem;
        $usedItem->status = BookingItem::STATUS_USED;
        $usedItem->total = 1_000_000;
        $usedItem->setRelation('quotationItem', null);
        $usedItem->setRelation('adjustments', new Collection);

        $notUsedItem = new BookingItem;
        $notUsedItem->status = BookingItem::STATUS_NOT_USED;
        $notUsedItem->total = 400_000;
        $notUsedItem->setRelation('quotationItem', null);
        $notUsedItem->setRelation('adjustments', new Collection);

        $addItemAdj = new BookingAdjustment;
        $addItemAdj->status = 'approved';
        $addItemAdj->type = 'add_item';
        $addItemAdj->calculated_amount = 200_000;

        $cancelFeeAdj = new BookingAdjustment;
        $cancelFeeAdj->status = 'applied';
        $cancelFeeAdj->type = 'cancellation_fee';
        $cancelFeeAdj->calculated_amount = 100_000;

        $discountAdj = new BookingAdjustment;
        $discountAdj->status = 'approved';
        $discountAdj->type = 'discount';
        $discountAdj->calculated_amount = 50_000;

        $refundAdj = new BookingAdjustment;
        $refundAdj->status = 'approved';
        $refundAdj->type = 'refund';
        $refundAdj->calculated_amount = 25_000;
        $refundAdj->metadata = ['source' => 'booking_item_cancellation'];

        $draftAdjustment = new BookingAdjustment;
        $draftAdjustment->status = 'draft';
        $draftAdjustment->type = 'extra_charge';
        $draftAdjustment->calculated_amount = 999_999;

        $cancelledAdjustment = new BookingAdjustment;
        $cancelledAdjustment->status = 'cancelled';
        $cancelledAdjustment->type = 'extra_charge';
        $cancelledAdjustment->calculated_amount = 111_111;

        $invoicedAdjIgnored = new BookingAdjustment;
        $invoicedAdjIgnored->status = 'applied';
        $invoicedAdjIgnored->type = 'extra_charge';
        $invoicedAdjIgnored->calculated_amount = 888_888;
        $invoicedAdjIgnored->generated_invoice_id = 99;

        $includedCharge = new BookingAdditionalCharge;
        $includedCharge->status = 'included';
        $includedCharge->total = 75_000;

        $excludedCharge = new BookingAdditionalCharge;
        $excludedCharge->status = 'excluded';
        $excludedCharge->total = 30_000;

        $pendingCharge = new BookingAdditionalCharge;
        $pendingCharge->status = 'pending';
        $pendingCharge->total = 20_000;

        $booking->setRelation('items', new Collection([$usedItem, $notUsedItem]));
        $booking->setRelation('adjustments', new Collection([$addItemAdj, $cancelFeeAdj, $discountAdj, $refundAdj, $draftAdjustment, $cancelledAdjustment, $invoicedAdjIgnored]));
        $booking->setRelation('additionalCharges', new Collection([$includedCharge, $excludedCharge, $pendingCharge]));

        $service = new InvoiceService;
        $result = $service->computeFinalAmountFromReconciliation($booking);

        $this->assertSame(1_000_000.0, (float) $result['used_items_total']);
        $this->assertSame(325_000.0, (float) $result['added_items_amount']);
        $this->assertSame(888_888.0, (float) $result['extra_charge_amount']);
        $this->assertSame(125_000.0, (float) $result['additional_charges_amount']);
        $this->assertSame(100_000.0, (float) $result['cancellation_fee_amount']);
        $this->assertSame(50_000.0, (float) $result['discount_amount']);
        $this->assertSame(0.0, (float) $result['refund_amount']);
        $this->assertSame(50_000.0, (float) $result['discount_total']);
        $this->assertSame(2_313_888.0, (float) $result['subtotal']);
        $this->assertSame(2_263_888.0, (float) $result['total']);

        $invoiceAmounts = $service->computeAmounts(
            (float) $result['subtotal'],
            (float) $result['discount_total']
        );
        $this->assertSame((float) $result['total'], (float) $invoiceAmounts['total_amount']);
    }

    public function test_final_invoice_basis_includes_booked_services_before_reconciliation(): void
    {
        $booking = new Booking;
        $bookedItem = new BookingItem;
        $bookedItem->status = BookingItem::STATUS_BOOKED;
        $bookedItem->total = 250_000;
        $bookedItem->setRelation('quotationItem', null);
        $bookedItem->setRelation('adjustments', new Collection);
        $booking->setRelation('items', new Collection([$bookedItem]));
        $booking->setRelation('adjustments', new Collection);
        $booking->setRelation('additionalCharges', new Collection);

        $breakdown = (new InvoiceService)->computeFinalAmountFromReconciliation($booking);

        $this->assertSame(250_000.0, (float) $breakdown['used_items_total']);
        $this->assertSame(250_000.0, (float) $breakdown['total']);
    }
}
