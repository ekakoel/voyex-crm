<?php

namespace Tests\Unit;

use App\Support\InquirySupervisorNotifications;
use PHPUnit\Framework\TestCase;

class InquirySupervisorNotificationsTest extends TestCase
{
    public function test_only_positive_permission_scoped_counts_are_rendered(): void
    {
        $notifications = InquirySupervisorNotifications::build([
            'unattended_inquiries' => 3,
            'overdue_inquiries' => 0,
            'quotations_pending' => 2,
            'customer_followups_due' => 0,
            'overdue_followups' => 1,
        ], [
            'inquiries' => '/inquiries',
            'quotations' => '/quotations?status=pending',
        ]);

        $this->assertSame([
            'unattended_inquiries',
            'quotations_pending',
            'overdue_followups',
        ], array_column($notifications, 'key'));
        $this->assertSame([3, 2, 1], array_column($notifications, 'count'));
    }

    public function test_notifications_without_a_valid_destination_are_omitted(): void
    {
        $notifications = InquirySupervisorNotifications::build([
            'unattended_inquiries' => 4,
            'overdue_inquiries' => 2,
        ], [
            'inquiries' => '',
        ]);

        $this->assertSame([], $notifications);
    }

    public function test_negative_counts_are_treated_as_zero(): void
    {
        $notifications = InquirySupervisorNotifications::build([
            'overdue_followups' => -5,
        ], [
            'inquiries' => '/inquiries',
        ]);

        $this->assertSame([], $notifications);
    }
}
