<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Quotation;
use App\Services\AdjustmentService;
use App\Services\BookingExtraService;
use App\Services\BookingServiceCatalog;
use App\Services\BookingVoucherService;
use App\Services\InvoiceService;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class BookingExtraServiceDayAssignmentTest extends TestCase
{
    public function test_it_resolves_the_selected_booking_day_to_its_service_date(): void
    {
        $booking = $this->booking('2026-12-20', 4);

        [$dayNumber, $serviceDate] = $this->resolveDay($booking, 3);

        $this->assertSame(3, $dayNumber);
        $this->assertSame('2026-12-22', $serviceDate->toDateString());
    }

    public function test_it_rejects_a_day_outside_the_quotation_duration(): void
    {
        $this->expectException(ValidationException::class);

        $this->resolveDay($this->booking('2026-12-20', 3), 4);
    }

    public function test_it_rejects_a_booking_without_a_travel_date(): void
    {
        $this->expectException(ValidationException::class);

        $this->resolveDay($this->booking(null, 3), 1);
    }

    private function booking(?string $travelDate, int $durationDays): Booking
    {
        $booking = new Booking(['travel_date' => $travelDate]);
        $booking->setRelation('quotation', new Quotation(['duration_days' => $durationDays]));

        return $booking;
    }

    private function resolveDay(Booking $booking, mixed $dayNumber): array
    {
        $service = new BookingExtraService(
            $this->createMock(BookingVoucherService::class),
            $this->createMock(InvoiceService::class),
            $this->createMock(AdjustmentService::class),
            $this->createMock(BookingServiceCatalog::class),
        );

        $method = new ReflectionMethod(BookingExtraService::class, 'resolveBookingServiceDay');
        $method->setAccessible(true);

        return $method->invoke($service, $booking, $dayNumber);
    }
}
