<?php

namespace Tests\Unit;

use App\Models\Inquiry;
use App\Models\Quotation;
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
            InquiryWorkflowClassifier::nextAction('new_request', null, false, true, true)
        );
        $this->assertSame(
            'await_assignment',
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
    public function test_every_defined_inquiry_status_resolves_to_a_supported_category(): void
    {
        $supportedCategories = [
            'new_unprocessed',
            'overdue_unprocessed',
            'in_progress',
            'overdue_in_progress',
            'finalized',
        ];

        foreach (Inquiry::STATUS_OPTIONS as $status) {
            $result = InquiryWorkflowClassifier::classify(
                $status,
                false,
                false,
                null,
                Carbon::parse('2026-12-23 12:00:00')
            );

            $this->assertContains($result['category'], $supportedCategories, $status);

            if (in_array($status, Inquiry::TERMINAL_STATUSES, true)) {
                $this->assertSame('finalized', $result['category'], $status);
            }
        }
    }

    public function test_all_canonical_quotation_statuses_resolve_to_the_expected_next_action(): void
    {
        $expectedActions = [
            'draft' => 'edit_quotation',
            'need_validation' => 'validate_quotation',
            'ready_to_send' => 'send_quotation',
            'validated' => 'send_quotation',
            'sent' => 'follow_up_customer',
            'revision_requested' => 'start_revision',
            'under_revision' => 'start_revision',
            'need_revalidation' => 'validate_quotation',
            'approved' => 'generate_booking',
            'converted_to_booking' => 'view_details',
            'in_operation' => 'view_details',
            'completed' => 'view_details',
            'rejected' => 'view_details',
            'cancelled' => 'view_details',
            'lost' => 'view_details',
            'pending_validation' => 'validate_quotation',
            'pending_revalidation' => 'validate_quotation',
            'customer_approved' => 'generate_booking',
            'booking_created' => 'view_details',
            'waiting_payment' => 'review_payment',
            'invoiced' => 'review_payment',
            'booking_issue' => 'view_details',
            'operation_adjustment' => 'view_details',
            'finalized' => 'view_details',
        ];

        foreach (array_unique(array_merge(Quotation::STATUS_OPTIONS, Quotation::LEGACY_STATUS_OPTIONS, ['waiting_payment', 'invoiced', 'booking_issue', 'operation_adjustment', 'finalized'])) as $quotationStatus) {
            $expected = $expectedActions[$quotationStatus] ?? 'review_quotation';

            $this->assertSame(
                $expected,
                InquiryWorkflowClassifier::nextAction('quotation_in_progress', $quotationStatus, true, false, true),
                $quotationStatus
            );
        }
    }

}
