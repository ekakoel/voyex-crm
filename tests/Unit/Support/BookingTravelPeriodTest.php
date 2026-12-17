<?php

namespace Tests\Unit\Support;

use App\Support\BookingTravelPeriod;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class BookingTravelPeriodTest extends TestCase
{
    public function test_review_is_not_due_until_the_day_after_travel_date_plus_duration(): void
    {
        $travelDate = '2026-12-01';

        $this->assertSame('2026-12-04', BookingTravelPeriod::reviewDueDate($travelDate, 3)->toDateString());
        $this->assertFalse(BookingTravelPeriod::isReviewDue($travelDate, 3, Carbon::parse('2026-12-04')));
        $this->assertTrue(BookingTravelPeriod::isReviewDue($travelDate, 3, Carbon::parse('2026-12-05')));
    }

    public function test_missing_or_invalid_duration_does_not_make_review_due(): void
    {
        $this->assertNull(BookingTravelPeriod::reviewDueDate('2026-12-01', 0));
        $this->assertFalse(BookingTravelPeriod::isReviewDue('2026-12-01', 0, Carbon::parse('2026-12-10')));
    }
}
