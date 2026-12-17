<?php

namespace Tests\Unit;

use App\Models\Booking;
use PHPUnit\Framework\TestCase;

class BookingFinalLockTest extends TestCase
{
    public function test_closed_booking_is_final_and_locked_for_changes(): void
    {
        $booking = new Booking(['status' => Booking::FINAL_STATUS]);

        $this->assertTrue($booking->isFinal());
        $this->assertTrue($booking->isLockedForChanges());
    }

    public function test_cancelled_booking_remains_locked_as_a_terminal_state(): void
    {
        $booking = new Booking(['status' => 'cancelled']);

        $this->assertFalse($booking->isFinal());
        $this->assertTrue($booking->isLockedForChanges());
    }

    public function test_non_terminal_booking_statuses_are_not_fully_locked(): void
    {
        foreach ([
            'created',
            'ready_to_operate',
            'in_operation',
            'service_completed',
            'reconciliation',
            'invoiced',
            'completed_settled',
        ] as $status) {
            $booking = new Booking(['status' => $status]);

            $this->assertFalse($booking->isLockedForChanges(), "Unexpected full lock for [{$status}].");
        }
    }
}
