<?php

namespace Tests\Unit;

use App\Support\InquiryFirstResponseSla;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class InquiryFirstResponseSlaTest extends TestCase
{
    public function test_first_response_within_twenty_four_hours_is_on_time(): void
    {
        $result = InquiryFirstResponseSla::assess(
            Carbon::parse('2026-12-20 09:00:00'),
            Carbon::parse('2026-12-21 08:59:59'),
            Carbon::parse('2026-12-21 10:00:00')
        );

        $this->assertSame('on_time', $result['status']);
        $this->assertSame('2026-12-21 09:00:00', $result['due_at']->toDateTimeString());
    }

    public function test_response_exactly_at_the_sla_deadline_is_on_time(): void
    {
        $result = InquiryFirstResponseSla::assess(
            Carbon::parse('2026-12-20 09:00:00'),
            Carbon::parse('2026-12-21 09:00:00'),
            Carbon::parse('2026-12-21 09:00:00')
        );

        $this->assertSame('on_time', $result['status']);
    }

    public function test_first_response_after_twenty_four_hours_is_late(): void
    {
        $result = InquiryFirstResponseSla::assess(
            Carbon::parse('2026-12-20 09:00:00'),
            Carbon::parse('2026-12-21 09:00:01'),
            Carbon::parse('2026-12-22 10:00:00')
        );

        $this->assertSame('late', $result['status']);
    }

    public function test_missing_response_is_pending_before_deadline(): void
    {
        $result = InquiryFirstResponseSla::assess(
            Carbon::parse('2026-12-20 09:00:00'),
            null,
            Carbon::parse('2026-12-21 08:59:59')
        );

        $this->assertSame('pending', $result['status']);
    }

    public function test_missing_response_becomes_overdue_at_exact_deadline(): void
    {
        $result = InquiryFirstResponseSla::assess(
            Carbon::parse('2026-12-20 09:00:00'),
            null,
            Carbon::parse('2026-12-21 09:00:00')
        );

        $this->assertSame('overdue', $result['status']);
    }
}
