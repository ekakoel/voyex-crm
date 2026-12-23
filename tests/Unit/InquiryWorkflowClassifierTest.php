<?php

namespace Tests\Unit;

use App\Support\InquiryWorkflowClassifier;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class InquiryWorkflowClassifierTest extends TestCase
{
    public function test_new_inquiry_is_classified_as_unprocessed_and_unattended(): void
    {
        $result = InquiryWorkflowClassifier::classify(
            'new_request',
            false,
            true,
            Carbon::parse('2026-12-24'),
            Carbon::parse('2026-12-23')
        );

        $this->assertSame('new_unprocessed', $result['category']);
        $this->assertTrue($result['is_unattended']);
        $this->assertFalse($result['is_overdue']);
    }

    public function test_overdue_unprocessed_inquiry_is_classified_separately(): void
    {
        $result = InquiryWorkflowClassifier::classify(
            'registered',
            false,
            false,
            Carbon::parse('2026-12-22'),
            Carbon::parse('2026-12-23')
        );

        $this->assertSame('overdue_unprocessed', $result['category']);
        $this->assertTrue($result['is_overdue']);
    }

    public function test_active_inquiry_with_quotation_is_in_progress_even_when_its_status_is_new(): void
    {
        $result = InquiryWorkflowClassifier::classify(
            'new_request',
            true,
            false,
            Carbon::parse('2026-12-24'),
            Carbon::parse('2026-12-23')
        );

        $this->assertSame('in_progress', $result['category']);
    }

    public function test_finalized_inquiry_is_not_marked_overdue_or_unattended(): void
    {
        $result = InquiryWorkflowClassifier::classify(
            'lost',
            false,
            true,
            Carbon::parse('2026-12-20'),
            Carbon::parse('2026-12-23')
        );

        $this->assertSame('finalized', $result['category']);
        $this->assertFalse($result['is_unattended']);
        $this->assertFalse($result['is_overdue']);
    }

    public function test_next_action_respects_unattended_and_quotation_lifecycle(): void
    {
        $this->assertSame(
            'assign_inquiry',
            InquiryWorkflowClassifier::nextAction('new_request', null, false, true, false)
        );
        $this->assertSame(
            'send_quotation',
            InquiryWorkflowClassifier::nextAction('quotation_sent', 'validated', true, false, true)
        );
        $this->assertSame(
            'generate_booking',
            InquiryWorkflowClassifier::nextAction('accepted', 'approved', true, false, true)
        );
    }
}
