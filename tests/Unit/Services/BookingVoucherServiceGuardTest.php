<?php

namespace Tests\Unit\Services;

use App\Models\BookingItem;
use App\Services\BookingVoucherService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingVoucherServiceGuardTest extends TestCase
{
    public function test_voucher_generation_requires_vendor_confirmed_for_booked_service(): void
    {
        $service = new BookingVoucherService();
        $bookingItem = new BookingItem();
        $bookingItem->status = BookingItem::STATUS_BOOKED;
        $bookingItem->vendor_confirmation_status = BookingItem::VENDOR_CONFIRMATION_PENDING;

        $this->expectException(ValidationException::class);

        $service->assertVendorConfirmed($bookingItem);
    }

    public function test_voucher_generation_requires_service_to_be_booked(): void
    {
        $service = new BookingVoucherService();
        $bookingItem = new BookingItem();
        $bookingItem->status = BookingItem::STATUS_ACTIVE;
        $bookingItem->vendor_confirmation_status = BookingItem::VENDOR_CONFIRMATION_CONFIRMED;

        $this->expectException(ValidationException::class);

        $service->assertVendorConfirmed($bookingItem);
    }

    public function test_cancelled_service_cannot_generate_voucher(): void
    {
        $service = new BookingVoucherService();
        $bookingItem = new BookingItem();
        $bookingItem->status = BookingItem::STATUS_CANCELLED;
        $bookingItem->vendor_confirmation_status = BookingItem::VENDOR_CONFIRMATION_CONFIRMED;

        $this->expectException(ValidationException::class);

        $service->assertVendorConfirmed($bookingItem);
    }
}
