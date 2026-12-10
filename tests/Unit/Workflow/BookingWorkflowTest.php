<?php

namespace Tests\Unit\Workflow;

use App\Support\Workflow\BookingWorkflow;
use PHPUnit\Framework\TestCase;

class BookingWorkflowTest extends TestCase
{
    public function test_statuses_include_expected_values(): void
    {
        $this->assertSame([
            'created',
            'ready_to_operate',
            'in_operation',
            'service_completed',
            'reconciliation',
            'invoiced',
            'completed_settled',
            'closed',
            'cancelled',
        ], BookingWorkflow::statuses());
    }

    public function test_legacy_statuses_are_normalized(): void
    {
        $this->assertSame('created', BookingWorkflow::normalizeStatus('vendor_confirmation'));
        $this->assertSame('created', BookingWorkflow::normalizeStatus('voucher_preparation'));
        $this->assertSame('ready_to_operate', BookingWorkflow::normalizeStatus('awaiting_dp'));
        $this->assertSame('invoiced', BookingWorkflow::normalizeStatus('completed_unsettled'));
        $this->assertSame('in_operation', BookingWorkflow::normalizeStatus('in_operation'));
        $this->assertSame('created', BookingWorkflow::normalizeStatus('unknown_status'));
    }

    public function test_main_transition_path_is_allowed(): void
    {
        $this->assertTrue(BookingWorkflow::canTransition('created', 'ready_to_operate'));
        $this->assertTrue(BookingWorkflow::canTransition('ready_to_operate', 'in_operation'));
        $this->assertTrue(BookingWorkflow::canTransition('in_operation', 'service_completed'));
        $this->assertTrue(BookingWorkflow::canTransition('service_completed', 'reconciliation'));
        $this->assertTrue(BookingWorkflow::canTransition('reconciliation', 'invoiced'));
        $this->assertTrue(BookingWorkflow::canTransition('invoiced', 'completed_settled'));
        $this->assertTrue(BookingWorkflow::canTransition('completed_settled', 'closed'));
        $this->assertTrue(BookingWorkflow::canTransition('confirmed', 'ready_to_operate'));
    }

    public function test_invalid_transition_is_blocked(): void
    {
        $this->assertFalse(BookingWorkflow::canTransition('created', 'in_operation'));
        $this->assertFalse(BookingWorkflow::canTransition('closed', 'reconciliation'));
        $this->assertFalse(BookingWorkflow::canTransition('cancelled', 'created'));
    }

    public function test_stage_groups_cover_legacy_statuses(): void
    {
        $groups = BookingWorkflow::stageGroups();

        $this->assertContains('vendor_confirmation', $groups['needs_confirmation']);
        $this->assertContains('voucher_preparation', $groups['needs_confirmation']);
        $this->assertContains('completed_unsettled', $groups['invoiced']);
        $this->assertSame('needs_confirmation', BookingWorkflow::stageForStatus('vendor_confirmation'));
        $this->assertSame('ready_to_operate', BookingWorkflow::stageForStatus('confirmed'));
        $this->assertSame('invoiced', BookingWorkflow::stageForStatus('completed_unsettled'));
    }

    public function test_locked_status_is_not_editable(): void
    {
        $this->assertContains('closed', BookingWorkflow::lockedStatuses());
        $this->assertNotContains('closed', BookingWorkflow::editableStatuses());
    }

    public function test_editable_status_is_editable(): void
    {
        $this->assertContains('created', BookingWorkflow::editableStatuses());
        $this->assertNotContains('created', BookingWorkflow::lockedStatuses());
    }
}
