<?php

namespace Tests\Unit\Workflow;

use App\Models\Inquiry;
use App\Support\Workflow\InquiryWorkflow;
use Tests\TestCase;

class InquiryWorkflowTest extends TestCase
{
    public function test_statuses_returns_all_defined_statuses(): void
    {
        $statuses = InquiryWorkflow::statuses();

        $this->assertIsArray($statuses);
        $this->assertCount(count(Inquiry::STATUS_OPTIONS), $statuses);
        $this->assertSame(Inquiry::STATUS_OPTIONS, $statuses);
    }

    public function test_terminal_statuses_are_locked(): void
    {
        $lockedStatuses = InquiryWorkflow::lockedStatuses();

        $this->assertSame(Inquiry::TERMINAL_STATUSES, $lockedStatuses);
        $this->assertContains(Inquiry::FINAL_STATUS, $lockedStatuses);
        $this->assertContains('lost', $lockedStatuses);
        $this->assertContains('cancelled', $lockedStatuses);
        $this->assertContains('expired', $lockedStatuses);
        $this->assertContains('unqualified', $lockedStatuses);
    }

    public function test_editable_statuses_excludes_terminal(): void
    {
        $editable = InquiryWorkflow::editableStatuses();
        $terminal = InquiryWorkflow::lockedStatuses();

        foreach ($terminal as $status) {
            $this->assertNotContains($status, $editable);
        }
    }

    public function test_is_terminal_returns_true_for_terminal_statuses(): void
    {
        foreach (Inquiry::TERMINAL_STATUSES as $status) {
            $this->assertTrue(InquiryWorkflow::isTerminal($status));
        }
    }

    public function test_is_terminal_returns_false_for_non_terminal_statuses(): void
    {
        $nonTerminal = array_diff(Inquiry::STATUS_OPTIONS, Inquiry::TERMINAL_STATUSES);

        foreach ($nonTerminal as $status) {
            $this->assertFalse(InquiryWorkflow::isTerminal($status));
        }
    }

    public function test_can_transition_returns_false_for_same_status(): void
    {
        $this->assertFalse(InquiryWorkflow::canTransition('new_request', 'new_request'));
    }

    public function test_can_transition_returns_false_for_invalid_from_status(): void
    {
        $this->assertFalse(InquiryWorkflow::canTransition('invalid_status', 'registered'));
    }

    public function test_can_transition_returns_false_for_invalid_to_status(): void
    {
        $this->assertFalse(InquiryWorkflow::canTransition('new_request', 'invalid_status'));
    }

    public function test_can_transition_returns_false_when_from_is_terminal(): void
    {
        foreach (Inquiry::TERMINAL_STATUSES as $status) {
            $this->assertFalse(InquiryWorkflow::canTransition($status, 'registered'));
        }
    }

    public function test_can_transition_allows_valid_transitions(): void
    {
        $validTransitions = [
            ['new_request', 'need_customer_data'],
            ['new_request', 'registered'],
            ['new_request', 'cancelled'],
            ['need_customer_data', 'registered'],
            ['need_customer_data', 'cancelled'],
            ['registered', 'assigned'],
            ['registered', 'contacted'],
            ['registered', 'cancelled'],
            ['assigned', 'contacted'],
            ['assigned', 'cancelled'],
            ['contacted', 'waiting_customer'],
            ['contacted', 'qualified'],
            ['contacted', 'unqualified'],
            ['contacted', 'lost'],
            ['contacted', 'cancelled'],
            ['waiting_customer', 'contacted'],
            ['waiting_customer', 'qualified'],
            ['waiting_customer', 'lost'],
            ['waiting_customer', 'expired'],
            ['waiting_customer', 'cancelled'],
            ['qualified', 'itinerary_in_progress'],
            ['qualified', 'quotation_in_progress'],
            ['qualified', 'cancelled'],
            ['itinerary_in_progress', 'quotation_in_progress'],
            ['itinerary_in_progress', 'cancelled'],
            ['quotation_in_progress', 'quotation_sent'],
            ['quotation_in_progress', 'under_negotiation'],
            ['quotation_in_progress', 'cancelled'],
            ['quotation_sent', 'under_negotiation'],
            ['quotation_sent', 'accepted'],
            ['quotation_sent', 'lost'],
            ['quotation_sent', 'expired'],
            ['quotation_sent', 'cancelled'],
            ['under_negotiation', 'quotation_sent'],
            ['under_negotiation', 'accepted'],
            ['under_negotiation', 'lost'],
            ['under_negotiation', 'expired'],
            ['under_negotiation', 'cancelled'],
            ['accepted', 'converted_to_booking'],
            ['accepted', 'cancelled'],
        ];

        foreach ($validTransitions as [$from, $to]) {
            $this->assertTrue(
                InquiryWorkflow::canTransition($from, $to),
                "Expected transition from {$from} to {$to} to be allowed"
            );
        }
    }

    public function test_can_transition_blocks_invalid_transitions(): void
    {
        $invalidTransitions = [
            ['new_request', 'qualified'],
            ['new_request', 'quotation_in_progress'],
            ['registered', 'quotation_in_progress'],
            ['qualified', 'quotation_sent'],
            ['quotation_in_progress', 'accepted'],
            ['quotation_sent', 'converted_to_booking'],
            ['under_negotiation', 'converted_to_booking'],
            ['lost', 'new_request'],
            ['cancelled', 'registered'],
        ];

        foreach ($invalidTransitions as [$from, $to]) {
            $this->assertFalse(
                InquiryWorkflow::canTransition($from, $to),
                "Expected transition from {$from} to {$to} to be blocked"
            );
        }
    }

    public function test_inquiry_status_from_quotation_status_maps_correctly(): void
    {
        $testCases = [
            ['draft', 'quotation_in_progress'],
            ['need_validation', 'quotation_in_progress'],
            ['pending_validation', 'quotation_in_progress'],
            ['validated', 'quotation_in_progress'],
            ['ready_to_send', 'quotation_in_progress'],
            ['sent', 'quotation_sent'],
            ['pending', 'quotation_sent'],
            ['revision_requested', 'under_negotiation'],
            ['under_revision', 'under_negotiation'],
            ['need_revalidation', 'under_negotiation'],
            ['pending_revalidation', 'under_negotiation'],
            ['customer_approved', 'accepted'],
            ['approved', 'accepted'],
            ['converted_to_booking', 'converted_to_booking'],
            ['booking_created', 'converted_to_booking'],
            ['booking_in_progress', 'converted_to_booking'],
            ['invoiced', 'converted_to_booking'],
            ['waiting_payment', 'converted_to_booking'],
            ['in_operation', 'converted_to_booking'],
            ['operation_adjustment', 'converted_to_booking'],
            ['finalized', 'converted_to_booking'],
            ['completed', 'converted_to_booking'],
            ['cancelled', 'cancelled'],
            ['rejected', 'lost'],
            ['lost', 'lost'],
        ];

        foreach ($testCases as [$quotationStatus, $expectedInquiryStatus]) {
            $result = InquiryWorkflow::inquiryStatusFromQuotationStatus($quotationStatus);
            $this->assertSame(
                $expectedInquiryStatus,
                $result,
                "Quotation status {$quotationStatus} should map to {$expectedInquiryStatus}, got {$result}"
            );
        }
    }

    public function test_inquiry_status_from_quotation_statuses_returns_highest_priority(): void
    {
        $quotationStatuses = [
            'draft',
            'sent',
            'customer_approved',
        ];

        $result = InquiryWorkflow::inquiryStatusFromQuotationStatuses($quotationStatuses);
        $this->assertSame('accepted', $result);
    }

    public function test_inquiry_status_from_quotation_statuses_prioritizes_final(): void
    {
        $quotationStatuses = [
            'converted_to_booking',
            'draft',
        ];

        $result = InquiryWorkflow::inquiryStatusFromQuotationStatuses($quotationStatuses);
        $this->assertSame('converted_to_booking', $result);
    }

    public function test_inquiry_status_from_quotation_statuses_handles_cancelled_and_lost(): void
    {
        $quotationStatuses = [
            'cancelled',
            'sent',
        ];

        $result = InquiryWorkflow::inquiryStatusFromQuotationStatuses($quotationStatuses);
        $this->assertSame('cancelled', $result);
    }
}
