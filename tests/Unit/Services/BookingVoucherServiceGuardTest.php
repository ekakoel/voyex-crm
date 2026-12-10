<?php

namespace Tests\Unit\Services;

use App\Models\BookingItem;
use App\Services\BookingVoucherService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingVoucherServiceGuardTest extends TestCase
{
    public function test_voucher_generation_allows_booked_service_without_vendor_confirmation(): void
    {
        $service = new BookingVoucherService;
        $bookingItem = new BookingItem;
        $bookingItem->status = BookingItem::STATUS_BOOKED;

        $this->assertNull($service->assertVoucherEligible($bookingItem));
    }

    public function test_voucher_generation_requires_service_to_be_booked(): void
    {
        $service = new BookingVoucherService;
        $bookingItem = new BookingItem;
        $bookingItem->status = BookingItem::STATUS_ACTIVE;

        $this->expectException(ValidationException::class);

        $service->assertVoucherEligible($bookingItem);
    }

    public function test_cancelled_service_cannot_generate_voucher(): void
    {
        $service = new BookingVoucherService;
        $bookingItem = new BookingItem;
        $bookingItem->status = BookingItem::STATUS_CANCELLED;

        $this->expectException(ValidationException::class);

        $service->assertVoucherEligible($bookingItem);
    }
}
