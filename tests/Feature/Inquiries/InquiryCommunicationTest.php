<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\InquiryCommunication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryCommunicationTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithInquiryAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();
    }

    public function test_customer_communication_required_markers_render_immediately_after_field_labels(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create(['handled_by' => $user->id]);

        $response = $this->actingAs($user)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/Channel<span class="required-asterisk" aria-hidden="true">\\*<\\/span><\\/span>\\s*<select name="channel"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<label for="inquiry-communication-summary" class="mb-1 block text-gray-600 dark:text-gray-300">Communication Summary<span class="required-asterisk" aria-hidden="true">\\*<\\/span><\\/label>\\s*<textarea id="inquiry-communication-summary" name="summary"/',
            $html
        );
        $this->assertStringContainsString('class="required-asterisk" aria-hidden="true">*</span>', $html);
    }

    public function test_assigned_reservation_can_record_an_outbound_customer_communication(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create(['handled_by' => $user->id]);

        $response = $this->actingAs($user)->post(route('inquiries.communications.store', $inquiry), [
            'channel' => 'whatsapp',
            'summary' => 'Sent the requested itinerary details to the customer.',
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $this->assertDatabaseHas('inquiry_communications', [
            'inquiry_id' => $inquiry->id,
            'created_by' => $user->id,
            'channel' => 'whatsapp',
            'summary' => 'Sent the requested itinerary details to the customer.',
        ]);
        $this->assertNotNull(InquiryCommunication::query()->where('inquiry_id', $inquiry->id)->value('contact_at'));
    }

    public function test_unassigned_other_reservation_cannot_record_communication_for_an_assigned_inquiry(): void
    {
        $handler = User::factory()->create();
        $handler->assignRole('Reservation');
        $otherUser = User::factory()->create();
        $otherUser->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create(['handled_by' => $handler->id]);

        $this->actingAs($otherUser)
            ->post(route('inquiries.communications.store', $inquiry), [
                'channel' => 'email',
                'summary' => 'Unauthorized communication attempt.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('inquiry_communications', 0);
    }

    public function test_inquiry_detail_marks_first_response_overdue_after_24_calendar_hours(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create([
            'handled_by' => $user->id,
            'created_at' => now()->subHours(25),
            'updated_at' => now()->subHours(25),
        ]);

        $response = $this->actingAs($user)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $response->assertViewHas('firstResponseStatus', 'overdue');
        $response->assertSee('First Response SLA');
    }

    public function test_first_recorded_customer_communication_satisfies_the_first_response_sla(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create(['handled_by' => $user->id]);

        $inquiry->communications()->create([
            'created_by' => $user->id,
            'channel' => 'email',
            'summary' => 'Sent an initial response.',
            'contact_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($user)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $response->assertViewHas('firstResponseStatus', 'on_time');
    }
}
