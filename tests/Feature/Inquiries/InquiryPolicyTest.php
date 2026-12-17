<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryPolicyTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithInquiryAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');

        $this->manager = User::factory()->create();
        $this->manager->assignRole('Manager');

        $this->reservation = User::factory()->create();
        $this->reservation->assignRole('Reservation');

        $this->otherUser = User::factory()->create();
        $this->otherUser->assignRole('Reservation');
    }

    public function test_admin_can_view_any_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create();

        $this->assertTrue($this->admin->can('view', $inquiry));
    }

    public function test_admin_can_update_any_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);

        $this->assertTrue($this->admin->can('update', $inquiry));
    }

    public function test_admin_can_delete_any_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);

        $this->assertTrue($this->admin->can('delete', $inquiry));
    }

    public function test_handler_can_update_own_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'new_request']);

        $this->assertTrue($this->reservation->can('update', $inquiry));
    }

    public function test_handler_cannot_update_inquiry_with_quotation(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'new_request']);
        // Add quotation link
        $inquiry->activeQuotation()->create([
            'quotation_number' => 'QUO-POLICY-'.$inquiry->id,
            'validity_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->assertFalse($this->reservation->can('update', $inquiry));
    }

    public function test_handler_cannot_update_final_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'lost']);

        $this->assertFalse($this->reservation->can('update', $inquiry));
    }

    public function test_non_handler_cannot_update_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'new_request']);

        $this->assertFalse($this->otherUser->can('update', $inquiry));
    }

    public function test_manager_can_reassign(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id]);

        $this->assertTrue($this->manager->can('reassign', $inquiry));
    }

    public function test_reservation_cannot_reassign(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id]);

        $this->assertFalse($this->reservation->can('reassign', $inquiry));
    }


}
