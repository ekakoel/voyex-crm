<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryPolicyTest extends TestCase
{
    use DatabaseTransactions;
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

    public function test_admin_can_view_but_cannot_edit_an_inquiry_created_by_another_user(): void
    {
        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);

        $this->assertTrue($this->admin->can('view', $inquiry));
        $this->assertFalse($this->admin->can('update', $inquiry));
    }

    public function test_admin_cannot_delete_an_inquiry_created_by_another_user(): void
    {
        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);

        $this->assertFalse($this->admin->can('delete', $inquiry));
    }

    public function test_inquiry_creator_can_update_it(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->otherUser->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($this->reservation->can('update', $inquiry));
    }

    public function test_assigned_employee_can_view_inquiry_but_cannot_edit_its_details(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'handled_by' => $this->reservation->id,
            'assigned_to' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($this->reservation->can('view', $inquiry));
        $this->assertFalse($this->reservation->can('update', $inquiry));
    }

    public function test_other_employee_can_open_inquiry_detail_but_cannot_open_edit_or_update_routes(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $this->actingAs($this->otherUser)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk();

        $this->actingAs($this->otherUser)
            ->get(route('inquiries.edit', $inquiry))
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->actingAs($this->otherUser)
            ->put(route('inquiries.update', $inquiry), [])
            ->assertRedirect(route('inquiries.show', $inquiry));
    }

    public function test_processing_actions_appear_only_after_the_current_employee_claims_an_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'status' => 'new_request',
        ]);
        $reservationRole = Role::findByName('Reservation', 'web');
        $reservationRole->givePermissionTo(Permission::findOrCreate('module.quotations.create', 'web'));

        $this->actingAs($this->reservation)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee(ui_phrase('Start Processing'))
            ->assertDontSee(ui_phrase('Create Itinerary'))
            ->assertDontSee(ui_phrase('Generate Quotation'));

        $this->actingAs($this->reservation)
            ->post(route('inquiries.claim', $inquiry))
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->actingAs($this->reservation)
            ->get(route('inquiries.show', $inquiry->fresh()))
            ->assertOk()
            ->assertSee(ui_phrase('Create Itinerary'))
            ->assertSee(ui_phrase('Generate Quotation'));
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
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->admin->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($this->otherUser->can('view', $inquiry));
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
