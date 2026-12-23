<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\BookingAdditionalCharge;
use App\Models\BookingAdjustment;
use App\Models\BookingItem;
use App\Models\BookingItemBookingLog;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\BookingBillingBreakdownService;
use Tests\TestCase;

class BookingBillingBreakdownServiceTest extends TestCase
{
    public function test_proforma_charge_total_excludes_booking_extra_charge_already_generated_separately(): void
    {
        $booking = new Booking();
        $quotation = new Quotation();
        $quotation->setRelation('items', collect());
        $booking->setRelation('quotation', $quotation);
        $booking->setRelation('items', collect());
        $booking->setRelation('additionalCharges', collect());
        $booking->setRelation('adjustments', collect([
            new BookingAdjustment([
                'type' => 'extra_charge',
                'adjustment_type' => 'extra_charge',
                'status' => 'approved',
                'impact_type' => 'charge',
                'amount' => 50,
                'calculated_amount' => 50,
                'generated_invoice_id' => 99,
                'metadata' => ['source' => 'booking_extras', 'quantity' => 1],
            ]),
        ]));
        $proforma = new Invoice(['invoice_type' => 'proforma', 'status' => 'issued', 'total_amount' => 100]);
        $proforma->setRelation('payments', collect());
        $booking->setRelation('invoices', collect([$proforma]));

        $breakdown = app(BookingBillingBreakdownService::class)->forBooking($booking);

        $this->assertSame(0.0, $breakdown['additional_charges_total']);
        $this->assertCount(1, $breakdown['additional_charges']);
        $this->assertSame('proforma', $breakdown['primary_invoice']->invoice_type);
    }

    public function test_it_unifies_legacy_and_booking_extra_charges_without_recalculating_invoice_totals(): void
    {
        $booking = new Booking();
        $quotation = new Quotation();
        $quotationItem = new QuotationItem([
            'itinerary_item_type' => 'activity',
            'total' => 100,
        ]);
        $quotationItem->setAttribute('id', 10);
        $quotation->setRelation('items', collect([$quotationItem]));
        $booking->setRelation('quotation', $quotation);
        $bookedQuotationItem = new BookingItem(['quotation_item_id' => 10, 'total' => 90]);
        $bookedQuotationItem->setRelation('latestBookingLog', new BookingItemBookingLog());
        $booking->setRelation('items', collect([
            $bookedQuotationItem,
            new BookingItem(['serviceable_meta' => ['origin' => 'booking_extra'], 'total' => 25]),
        ]));
        $booking->setRelation('additionalCharges', collect([
            new BookingAdditionalCharge(['description' => 'Legacy fee', 'qty' => 1, 'unit_price' => 10, 'total' => 10]),
        ]));
        $booking->setRelation('adjustments', collect([
            new BookingAdjustment([
                'type' => 'extra_charge',
                'adjustment_type' => 'extra_charge',
                'status' => 'approved',
                'amount' => 20,
                'calculated_amount' => 20,
                'metadata' => [
                    'source' => 'booking_extras',
                    'quantity' => 2,
                    'unit_price_idr' => 10,
                    'day_number' => 2,
                    'service_date' => '2026-12-19',
                ],
            ]),
            new BookingAdjustment([
                'type' => 'extra_charge',
                'adjustment_type' => 'extra_charge',
                'status' => 'cancelled',
                'amount' => 5,
                'metadata' => ['source' => 'booking_extras', 'quantity' => 1],
            ]),
        ]));
        $proforma = new Invoice(['invoice_type' => 'proforma', 'total_amount' => 130]);
        $proforma->setRelation('payments', collect());
        $final = new Invoice(['invoice_type' => 'final', 'total_amount' => 125]);
        $final->setRelation('payments', collect());
        $booking->setRelation('invoices', collect([$proforma, $final]));

        $breakdown = app(BookingBillingBreakdownService::class)->forBooking($booking);

        $this->assertCount(3, $breakdown['additional_charges']);
        $this->assertSame(30.0, $breakdown['additional_charges_total']);
        $this->assertSame(115.0, $breakdown['service_total']);
        $this->assertSame('final', $breakdown['primary_invoice']->invoice_type);
        $this->assertSame(125.0, (float) $breakdown['primary_invoice']->total_amount);
    }
}
