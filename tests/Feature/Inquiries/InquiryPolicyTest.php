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

    public function test_admin_cannot_update_or_delete_an_inquiry_created_by_another_user(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($this->admin->can('view', $inquiry));
        $this->assertFalse($this->admin->can('update', $inquiry));
        $this->assertFalse($this->admin->can('delete', $inquiry));
    }

    public function test_super_admin_cannot_update_or_delete_another_users_inquiry(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $otherUsersInquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);
        $ownInquiry = Inquiry::factory()->create([
            'created_by' => $superAdmin->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($superAdmin->can('view', $otherUsersInquiry));
        $this->assertFalse($superAdmin->can('update', $otherUsersInquiry));
        $this->assertFalse($superAdmin->can('delete', $otherUsersInquiry));
        $this->assertFalse($superAdmin->can('restore', $otherUsersInquiry));
        $this->assertTrue($superAdmin->can('update', $ownInquiry));
        $this->assertTrue($superAdmin->can('delete', $ownInquiry));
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

    public function test_assigned_employee_cannot_edit_another_users_inquiry_details(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'handled_by' => $this->reservation->id,
            'assigned_to' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($this->reservation->can('view', $inquiry));
        $this->assertFalse($this->reservation->can('update', $inquiry));
        $this->assertFalse($this->reservation->can('delete', $inquiry));
    }

    public function test_non_creator_cannot_edit_or_save_another_users_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
            'notes' => 'Original notes',
        ]);

        $this->actingAs($this->otherUser)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk();

        $this->actingAs($this->otherUser)
            ->get(route('inquiries.edit', $inquiry))
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->actingAs($this->otherUser)
            ->put(route('inquiries.update', $inquiry), [
                'customer_id' => $inquiry->customer_id,
                'source' => $inquiry->source,
                'priority' => $inquiry->priority,
                'deadline' => $inquiry->deadline?->toDateString(),
                'assigned_to' => $inquiry->assigned_to ?? $inquiry->handled_by,
                'notes' => 'Updated by non-owner',
            ])
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->assertSame('Original notes', $inquiry->fresh()->notes);
    }

    public function test_inquiry_creator_with_update_permission_can_open_edit_and_save(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'assigned_to' => $this->reservation->id,
            'status' => 'new_request',
            'notes' => 'Original notes',
        ]);

        $this->actingAs($this->reservation)
            ->get(route('inquiries.edit', $inquiry))
            ->assertOk();

        $this->actingAs($this->reservation)
            ->put(route('inquiries.update', $inquiry), [
                'customer_id' => $inquiry->customer_id,
                'source' => $inquiry->source,
                'priority' => $inquiry->priority,
                'deadline' => $inquiry->deadline?->toDateString(),
                'assigned_to' => $inquiry->assigned_to,
                'notes' => 'Updated by owner',
            ])
            ->assertRedirect(route('inquiries.show', $inquiry))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated by owner', $inquiry->fresh()->notes);
    }

    public function test_show_hides_edit_action_for_non_creator_even_with_reassign_permission(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $this->actingAs($this->admin)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk()
            ->assertDontSee(ui_phrase('Edit Inquiry'))
            ->assertDontSee(route('inquiries.edit', $inquiry));
    }

    public function test_show_displays_edit_action_for_the_inquiry_creator(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $this->actingAs($this->reservation)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee(ui_phrase('Edit Inquiry'))
            ->assertSee(route('inquiries.edit', $inquiry));
    }

    public function test_index_edit_action_is_only_available_for_the_inquiry_creator(): void
    {
        $ownedInquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'status' => 'new_request',
        ]);
        $otherUsersInquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('inquiries.index'))
            ->assertOk();

        $rows = collect($response->viewData('inquiryRows'))
            ->keyBy(fn (array $row): int => (int) $row['inquiry']->id);

        $this->assertTrue($rows[$ownedInquiry->id]['can_edit']);
        $this->assertFalse($rows[$otherUsersInquiry->id]['can_edit']);
        $response->assertSee(route('inquiries.edit', $ownedInquiry));
        $response->assertDontSee(route('inquiries.edit', $otherUsersInquiry));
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

    public function test_creator_cannot_update_inquiry_with_quotation(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);
        $inquiry->activeQuotation()->create([
            'quotation_number' => 'QUO-POLICY-'.$inquiry->id,
            'validity_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->assertFalse($this->reservation->can('update', $inquiry));
    }

    public function test_creator_cannot_update_final_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'status' => 'lost',
        ]);

        $this->assertFalse($this->reservation->can('update', $inquiry));
    }

    public function test_creator_without_update_permission_cannot_update_or_delete_inquiry(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('module.inquiries.access', 'web'));

        $inquiry = Inquiry::factory()->create([
            'created_by' => $viewer->id,
            'handled_by' => $this->admin->id,
            'status' => 'new_request',
        ]);

        $this->assertTrue($viewer->can('view', $inquiry));
        $this->assertFalse($viewer->can('update', $inquiry));
        $this->assertFalse($viewer->can('delete', $inquiry));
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
