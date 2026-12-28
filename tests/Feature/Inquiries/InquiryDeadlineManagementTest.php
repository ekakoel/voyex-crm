<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryDeadlineManagementTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithInquiryAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();
    }

    public function test_manager_can_set_internal_quotation_deadline_without_changing_inquiry_status(): void
    {
        $manager = User::factory()->create();
        $manager->assignRole('Manager');
        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);
        $deadline = today()->addDays(4)->toDateString();

        $response = $this->actingAs($manager)->patch(route('inquiries.deadline.update', $inquiry), [
            'deadline' => $deadline,
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'deadline' => $deadline,
            'status' => 'new_request',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $manager->id,
            'module' => 'Inquiry',
            'action' => 'updated',
            'subject_id' => $inquiry->id,
        ]);
    }

    public function test_only_authorized_managers_see_the_deadline_control(): void
    {
        $manager = User::factory()->create();
        $manager->assignRole('Manager');
        $reservation = User::factory()->create();
        $reservation->assignRole('Reservation');
        $reservation->givePermissionTo('inquiries.set-deadline');
        $inquiry = Inquiry::factory()->create(['status' => 'new_request', 'deadline' => null]);

        $this->actingAs($manager)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee('Set Quotation Deadline');

        $this->actingAs($reservation)
            ->get(route('inquiries.show', $inquiry))
            ->assertOk()
            ->assertDontSee('inquiry-deadline-modal');
    }

    public function test_reservation_inquiry_edits_preserve_manager_set_deadline(): void
    {
        $reservation = User::factory()->create();
        $reservation->assignRole('Reservation');
        $originalDeadline = today()->addDays(5)->toDateString();
        $inquiry = Inquiry::factory()->create([
            'deadline' => $originalDeadline,
        ]);
        Inquiry::query()->whereKey($inquiry->id)->update(['created_by' => $reservation->id]);

        $this->actingAs($reservation)
            ->put(route('inquiries.update', $inquiry), [
                'customer_id' => $inquiry->customer_id,
                'source' => $inquiry->source,
                'priority' => $inquiry->priority,
                'assigned_to' => $inquiry->assigned_to,
                'notes' => $inquiry->notes,
                'deadline' => today()->addDays(1)->toDateString(),
            ])
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'deadline' => $originalDeadline,
        ]);
    }

    public function test_reservation_cannot_change_manager_owned_quotation_deadline(): void
    {
        $reservation = User::factory()->create();
        $reservation->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create(['status' => 'new_request']);

        $this->actingAs($reservation)
            ->patch(route('inquiries.deadline.update', $inquiry), [
                'deadline' => today()->addDays(2)->toDateString(),
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'deadline' => $inquiry->deadline?->toDateString(),
        ]);
    }
}
