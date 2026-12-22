<?php

namespace Tests\Unit;

use App\Models\Inquiry;
use App\Models\User;
use App\Support\InquiryProcessingAccess;
use Tests\TestCase;

class InquiryProcessingAccessTest extends TestCase
{
    public function test_processing_requires_an_assignee_and_uses_handled_by_before_assigned_to(): void
    {
        $user = new User;
        $user->id = 24;

        $unassigned = new Inquiry(['handled_by' => null, 'assigned_to' => null]);
        $assigned = new Inquiry(['handled_by' => null, 'assigned_to' => 24]);
        $handled = new Inquiry(['handled_by' => 31, 'assigned_to' => 24]);

        $this->assertFalse(InquiryProcessingAccess::isAssignedTo($unassigned, $user));
        $this->assertTrue(InquiryProcessingAccess::isAssignedTo($assigned, $user));
        $this->assertFalse(InquiryProcessingAccess::isAssignedTo($handled, $user));
        $this->assertSame(31, InquiryProcessingAccess::handlerId($handled));
    }

    public function test_itinerary_and_quotation_submission_use_the_shared_assignment_guard(): void
    {
        foreach ([
            app_path('Http/Controllers/Admin/ItineraryController.php'),
            app_path('Http/Controllers/Sales/QuotationController.php'),
        ] as $controllerPath) {
            $source = file_get_contents($controllerPath);

            $this->assertNotFalse($source);
            $this->assertStringContainsString('InquiryProcessingAccess::isAssignedTo($inquiry, $user)', $source);
        }
    }
}
