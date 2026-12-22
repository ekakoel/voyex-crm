<?php

namespace Tests\Feature\Bookings;

use App\Http\Controllers\BookingItemVoucherController;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingItemBookingLog;
use App\Models\BookingItemVoucher;
use App\Models\CompanySetting;
use App\Models\Hotel;
use App\Models\HotelRoom;
use App\Models\Itinerary;
use App\Models\Quotation;
use ReflectionClass;
use Tests\TestCase;

class BookingItemVoucherPdfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('en');
    }

    public function test_hotel_voucher_preview_and_pdf_show_room_count_guests_and_omit_room_from_service_details(): void
    {
        $hotel = new Hotel(['name' => 'Ubud Resort']);
        $hotel->id = 10;

        $stay = new Hotel(['name' => 'Ubud Resort']);
        $stay->id = 10;
        $stay->setRelation('pivot', (object) [
            'day_number' => 1,
            'night_count' => 2,
            'room_count' => 2,
        ]);

        $itinerary = new Itinerary;
        $itinerary->setRelation('hotels', collect([$stay]));

        $quotation = new Quotation(['order_number' => 'ORD-001']);
        $quotation->setRelation('inquiry', null);
        $quotation->setRelation('itinerary', $itinerary);

        $booking = new Booking([
            'booking_number' => 'BKG-001',
            'travel_date' => '2026-12-25',
        ]);
        $booking->setRelation('quotation', $quotation);

        $room = new HotelRoom([
            'hotels_id' => 10,
            'rooms' => 'Deluxe Room',
            'view' => 'Garden View',
        ]);
        $room->setRelation('hotel', $hotel);

        $log = new BookingItemBookingLog([
            'vendor_provider_item_name' => 'Ubud Resort',
            'contact_channel' => 'Email',
            'contact_value' => 'reservation@ubudresort.test',
            'contacted_person_name' => 'Reservation Team',
            'service_date' => '2026-12-25',
            'confirmation_number' => 'HTL-123',
            'pax_adult' => 3,
            'pax_child' => 1,
        ]);

        $voucher = new BookingItemVoucher([
            'voucher_number' => 'VCH-001',
            'status' => BookingItemVoucher::STATUS_GENERATED,
            'service_date' => '2026-12-25',
            'issued_at' => '2026-12-20 10:00:00',
            'tour_name' => 'ORD-001 - Customer',
        ]);

        $bookingItem = new BookingItem([
            'description' => 'Day 1 - Hotel: Ubud Resort - Deluxe Room (Garden View)',
            'qty' => 1,
            'day_number' => 1,
        ]);
        $bookingItem->setRelation('booking', $booking);
        $bookingItem->setRelation('serviceable', $room);
        $bookingItem->setRelation('latestBookingLog', $log);
        $bookingItem->setRelation('voucher', $voucher);

        $preview = $this->buildPreview($bookingItem, $voucher);

        $this->assertTrue($preview['is_hotel']);
        $this->assertSame('Ubud Resort', $preview['service_name']);
        $this->assertSame('Day 1 - Hotel: Ubud Resort', $preview['item_label']);
        $this->assertSame('Deluxe Room | 2 Room | 3 Adult - 1 Child', $preview['room_guests']);
        $this->assertSame(4, $preview['qty']);

        $html = $this->renderVoucher($bookingItem, $booking, $quotation, $voucher, $preview);

        $this->assertStringContainsString('Hotel: Ubud Resort', $html);
        $this->assertStringNotContainsString('Hotel: Ubud Resort - Deluxe Room', $html);
        $this->assertStringContainsString('Deluxe Room | 2 Room | 3 Adult - 1 Child', $html);
    }

    public function test_non_hotel_voucher_pdf_shows_booked_quantity(): void
    {
        $activity = new Activity(['name' => 'Snorkeling Tour']);

        $quotation = new Quotation(['order_number' => 'ORD-002']);
        $quotation->setRelation('inquiry', null);
        $quotation->setRelation('itinerary', null);

        $booking = new Booking([
            'booking_number' => 'BKG-002',
            'travel_date' => '2026-12-26',
        ]);
        $booking->setRelation('quotation', $quotation);

        $log = new BookingItemBookingLog([
            'vendor_provider_item_name' => 'Snorkeling Vendor',
            'contact_channel' => 'WhatsApp',
            'contact_value' => '+62-812-0000',
            'contacted_person_name' => 'Activity Team',
            'service_date' => '2026-12-26',
            'confirmation_number' => 'ACT-456',
            'pax_adult' => 2,
            'pax_child' => 0,
        ]);

        $voucher = new BookingItemVoucher([
            'voucher_number' => 'VCH-002',
            'status' => BookingItemVoucher::STATUS_GENERATED,
            'service_date' => '2026-12-26',
            'issued_at' => '2026-12-20 10:00:00',
            'tour_name' => 'ORD-002 - Customer',
        ]);

        $bookingItem = new BookingItem([
            'description' => 'Day 2 - Activity: Snorkeling Tour - Snorkeling Vendor',
            'qty' => 2,
            'day_number' => 2,
        ]);
        $bookingItem->setRelation('booking', $booking);
        $bookingItem->setRelation('serviceable', $activity);
        $bookingItem->setRelation('latestBookingLog', $log);
        $bookingItem->setRelation('voucher', $voucher);

        $preview = $this->buildPreview($bookingItem, $voucher);

        $this->assertFalse($preview['is_hotel']);
        $this->assertSame(2, $preview['booking_qty']);
        $this->assertSame('', $preview['room_guests']);

        $html = $this->renderVoucher($bookingItem, $booking, $quotation, $voucher, $preview);

        $this->assertStringContainsString('<span class="label">Qty:</span> 2', $html);
        $this->assertStringNotContainsString('Room', $html);
    }

    private function buildPreview(BookingItem $bookingItem, BookingItemVoucher $voucher): array
    {
        $reflection = new ReflectionClass(BookingItemVoucherController::class);
        $controller = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('buildVoucherPreviewData');

        return $method->invoke($controller, $bookingItem, $voucher);
    }

    private function renderVoucher(
        BookingItem $bookingItem,
        Booking $booking,
        Quotation $quotation,
        BookingItemVoucher $voucher,
        array $preview
    ): string {
        return view('pdf.booking-item-voucher', [
            'bookingItem' => $bookingItem,
            'booking' => $booking,
            'quotation' => $quotation,
            'voucher' => $voucher,
            'company' => new CompanySetting(['company_name' => 'Bali Kami Tours']),
            'isCancelledVoucher' => false,
            'preview' => $preview,
        ])->render();
    }
}
