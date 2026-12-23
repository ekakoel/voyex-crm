<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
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

    public function test_admin_can_deactivate_own_inquiry(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'status' => 'new_request',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertTrue($inquiry->trashed());
    }

    public function test_admin_cannot_deactivate_another_users_inquiry(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertForbidden();
        $this->assertFalse($inquiry->fresh()->trashed());
    }

    public function test_admin_can_restore_own_inquiry(): void
    {
        $this->actingAs($this->admin);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'status' => 'new_request',
        ]);
        $inquiry->delete();

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertFalse($inquiry->trashed());
    }

    public function test_creator_with_delete_permission_can_deactivate_own_inquiry(): void
    {
        $this->actingAs($this->reservation);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue($inquiry->fresh()->trashed());
    }

    public function test_handler_cannot_deactivate_another_users_inquiry(): void
    {
        $this->actingAs($this->reservation);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->admin->id,
            'handled_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertForbidden();
        $this->assertFalse($inquiry->fresh()->trashed());
    }

    public function test_super_admin_cannot_deactivate_another_users_inquiry(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findOrCreate('Super Admin', 'web'));
        $this->actingAs($superAdmin);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'status' => 'new_request',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertForbidden();
        $this->assertFalse($inquiry->fresh()->trashed());
    }

    public function test_user_without_delete_permission_cannot_deactivate_own_inquiry(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('module.inquiries.access');
        $this->actingAs($viewer);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $viewer->id,
            'status' => 'new_request',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertForbidden();
        $this->assertFalse($inquiry->fresh()->trashed());
    }

    public function test_creator_cannot_deactivate_final_inquiry(): void
    {
        $this->actingAs($this->reservation);

        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->reservation->id,
            'handled_by' => $this->reservation->id,
            'status' => 'lost',
        ]);

        $response = $this->patch(route('inquiries.toggle-status', $inquiry));

        $response->assertForbidden();
    }
}
