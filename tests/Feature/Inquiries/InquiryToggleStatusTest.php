<?php

namespace Tests\Feature\Inquiries;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryToggleStatusTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithInquiryAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');

        $this->reservation = User::factory()->create();
        $this->reservation->assignRole('Reservation');
    }

    public function test_admin_can_deactivate_inquiry(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertTrue($inquiry->trashed());
    }

    public function test_admin_can_restore_inquiry(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);
        $inquiry->delete();

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertFalse($inquiry->trashed());
    }

    public function test_handler_can_deactivate_own_inquiry(): void
    {
        $this->actingAs($this->reservation);

        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'new_request']);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertTrue($inquiry->trashed());
    }

    public function test_handler_cannot_deactivate_final_inquiry(): void
    {
        $this->actingAs($this->reservation);

        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'lost']);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }
}
