<?php

namespace Tests\Feature\Inquiries;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->user->assignRole('Reservation');
        $this->actingAs($this->user);
    }

    public function test_index_returns_view_with_inquiries(): void
    {
        Inquiry::factory()->count(5)->create([
            'handled_by' => $this->user->id,
        ]);

        $response = $this->get(route('inquiries.index'));

        $response->assertStatus(200);
        $response->assertViewIs('modules.inquiries.index');
        $response->assertViewHas('inquiries');
        $response->assertViewHas('statsCards');
        $response->assertViewHas('inquiryTabs');
    }

    public function test_index_shows_kpi_cards(): void
    {
        Inquiry::factory()->count(3)->create(['handled_by' => $this->user->id]);
        Inquiry::factory()->count(2)->create(['handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->count(1)->create(['handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index'));

        $response->assertStatus(200);
        $response->assertViewHas('statsCards', function ($cards) {
            $this->assertCount(4, $cards);
            $this->assertEquals('Total Inquiries', $cards[0]['label']);
            $this->assertEquals('6', $cards[0]['value']);
        });
    }

    public function test_index_filters_by_tab_new(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['tab' => 'new']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_filters_by_tab_in_progress(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['tab' => 'in_progress']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_filters_by_tab_archived(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['tab' => 'archived']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_search_works(): void
    {
        $customer = Customer::factory()->create(['name' => 'John Doe']);
        Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'inquiry_number' => 'INQ-001']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'inquiry_number' => 'INQ-002']);

        $response = $this->get(route('inquiries.index', ['q' => 'John']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_priority_filter_works(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'priority' => 'high']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'priority' => 'low']);

        $response = $this->get(route('inquiries.index', ['priority' => 'high']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_includes_trashed_in_query_but_tabs_filter_them(): void
    {
        $active = Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        $trashed = Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        $trashed->delete();

        $response = $this->get(route('inquiries.index', ['tab' => 'new']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
        $this->assertEquals($active->id, $inquiries->first()->id);
    }
}

class InquiryStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->user->assignRole('Reservation');
        $this->actingAs($this->user);
    }

    public function test_can_transition_status_from_new_request_to_registered(): void
    {
        $inquiry = Inquiry::factory()->newRequest()->create(['handled_by' => $this->user->id]);

        $response = $this->patch(route('inquiries.update-status', $inquiry), [
            'status' => 'registered',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $response->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertEquals('registered', $inquiry->status);
    }

    public function test_cannot_transition_to_invalid_status(): void
    {
        $inquiry = Inquiry::factory()->newRequest()->create(['handled_by' => $this->user->id]);

        $response = $this->patch(route('inquiries.update-status', $inquiry), [
            'status' => 'qualified',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $response->assertSessionHas('error');

        $inquiry->refresh();
        $this->assertEquals('new_request', $inquiry->status);
    }

    public function test_cannot_transition_final_inquiry(): void
    {
        $inquiry = Inquiry::factory()->lost()->create(['handled_by' => $this->user->id]);

        $response = $this->patch(route('inquiries.update-status', $inquiry), [
            'status' => 'new_request',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $response->assertSessionHas('error');
    }

    public function test_cannot_transition_inquiry_with_quotation(): void
    {
        $inquiry = Inquiry::factory()->newRequest()->create(['handled_by' => $this->user->id]);
        // Simulate a quotation link
        $inquiry->activeQuotation()->create(['inquiry_id' => $inquiry->id]);

        $response = $this->patch(route('inquiries.update-status', $inquiry), [
            'status' => 'registered',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $response->assertSessionHas('error');
    }

    public function test_cannot_transition_without_permission(): void
    {
        $otherUser = User::factory()->create();
        $otherUser->assignRole('Reservation');

        $inquiry = Inquiry::factory()->newRequest()->create(['handled_by' => $otherUser->id]);

        $response = $this->patch(route('inquiries.update-status', $inquiry), [
            'status' => 'registered',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $response->assertSessionHas('error');
    }
}

class InquiryPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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
        $inquiry->activeQuotation()->create(['inquiry_id' => $inquiry->id]);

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

    public function test_handler_can_transition_status(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'new_request']);

        $this->assertTrue($this->reservation->can('transitionStatus', $inquiry));
    }

    public function test_non_handler_cannot_transition_status(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'new_request']);

        $this->assertFalse($this->otherUser->can('transitionStatus', $inquiry));
    }

    public function test_cannot_transition_final_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create(['handled_by' => $this->reservation->id, 'status' => 'lost']);

        $this->assertFalse($this->reservation->can('transitionStatus', $inquiry));
    }
}

class InquiryToggleStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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
