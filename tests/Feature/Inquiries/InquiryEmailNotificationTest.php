<?php

namespace Tests\Feature\Inquiries;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Itinerary;
use App\Models\User;
use App\Notifications\AssignedInquiryDeadlineReminder;
use App\Notifications\InquiryAssignedNotification;
use App\Notifications\UnassignedInquiryDeadlineDigest;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureModulePermission;
use App\Http\Middleware\PermissionOrSuperAdmin;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryEmailNotificationTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithInquiryAccess;

    protected User $administrator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();

        $this->administrator = User::factory()->create();
        $this->administrator->assignRole(Role::findOrCreate('Administrator', 'web'));
        $this->withoutMiddleware([
            EnsureModuleEnabled::class,
            EnsureModulePermission::class,
            PermissionOrSuperAdmin::class,
        ]);
    }

    public function test_creating_an_assigned_inquiry_emails_the_assignee_with_a_detail_link(): void
    {
        Notification::fake();
        $handler = $this->createHandler('handler@example.test');
        $customer = Customer::factory()->create(['name' => 'Example Customer']);

        $response = $this->actingAs($this->administrator)->post(route('inquiries.store'), [
            'customer_id' => $customer->id,
            'source' => 'email',
            'priority' => 'high',
            'deadline' => '2026-08-12',
            'assigned_to' => $handler->id,
            'notes' => 'Please prepare a family tour proposal.',
        ]);

        $response->assertRedirect()->assertSessionDoesntHaveErrors();
        $inquiry = Inquiry::query()->where('customer_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('inquiries.show', $inquiry));
        Notification::assertSentTo($handler, InquiryAssignedNotification::class);

        $notification = Notification::sent($handler, InquiryAssignedNotification::class)->first();
        $mail = $notification->toMail($handler);
        $this->assertSame(route('inquiries.show', $inquiry), $mail->viewData['inquiryUrl']);
        $this->assertStringContainsString($inquiry->inquiry_number, $mail->subject);
    }

    public function test_assigned_to_can_be_reassigned_before_documents_are_linked(): void
    {
        Notification::fake();
        $originalHandler = $this->createHandler('original-handler@example.test');
        $newHandler = $this->createHandler('new-handler@example.test');
        $manager = User::factory()->create();
        $manager->assignRole(Role::findOrCreate('Manager', 'web'));
        $inquiry = Inquiry::factory()->create([
            'handled_by' => $originalHandler->id,
            'assigned_to' => $originalHandler->id,
            'status' => 'new_request',
            'deadline' => '2026-08-12',
        ]);
        $payload = [
            'customer_id' => $inquiry->customer_id,
            'source' => $inquiry->source,
            'priority' => $inquiry->priority,
            'deadline' => '2026-08-12',
            'assigned_to' => $newHandler->id,
            'notes' => $inquiry->notes,
        ];

        $this->actingAs($manager)
            ->put(route('inquiries.update', $inquiry), $payload)
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->assertSame($newHandler->id, $inquiry->fresh()->handled_by);
        Notification::assertSentTo($newHandler, InquiryAssignedNotification::class);
        Notification::assertNotSentTo($originalHandler, InquiryAssignedNotification::class);
        Notification::fake();

        $payload['assigned_to'] = $newHandler->id;

        $this->actingAs($manager)
            ->put(route('inquiries.update', $inquiry->fresh()), $payload)
            ->assertRedirect(route('inquiries.show', $inquiry));

        Notification::assertNothingSent();
    }

    public function test_reassignment_only_user_cannot_change_another_users_inquiry_details(): void
    {
        Notification::fake();
        $originalHandler = $this->createHandler('original-handler@example.test');
        $newHandler = $this->createHandler('new-handler@example.test');
        $manager = User::factory()->create();
        $manager->assignRole(Role::findOrCreate('Manager', 'web'));
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->administrator->id,
            'handled_by' => $originalHandler->id,
            'assigned_to' => $originalHandler->id,
            'status' => 'new_request',
            'deadline' => '2026-08-12',
            'notes' => 'Original notes',
        ]);

        $this->actingAs($manager)
            ->put(route('inquiries.update', $inquiry), [
                'customer_id' => $inquiry->customer_id,
                'source' => $inquiry->source,
                'priority' => $inquiry->priority,
                'deadline' => $inquiry->deadline->toDateString(),
                'assigned_to' => $newHandler->id,
                'notes' => 'Changed notes',
            ])
            ->assertForbidden();

        $this->assertSame($originalHandler->id, $inquiry->fresh()->handled_by);
        $this->assertSame('Original notes', $inquiry->fresh()->notes);
        Notification::assertNothingSent();
    }

    public function test_assigned_to_is_locked_after_a_quotation_is_linked(): void
    {
        $originalHandler = $this->createHandler('original-handler@example.test');
        $newHandler = $this->createHandler('new-handler@example.test');
        $inquiry = Inquiry::factory()->create([
            'handled_by' => $originalHandler->id,
            'assigned_to' => $originalHandler->id,
            'status' => 'new_request',
        ]);
        $inquiry->activeQuotation()->create([
            'quotation_number' => 'QUO-ASSIGN-LOCK-'.$inquiry->id,
            'validity_date' => now()->addDays(7)->toDateString(),
        ]);

        $this->assertTrue($inquiry->hasLinkedDownstreamDocuments());
        $response = $this->actingAs($this->administrator)->put(route('inquiries.update', $inquiry), [
            'customer_id' => $inquiry->customer_id,
            'source' => $inquiry->source,
            'priority' => $inquiry->priority,
            'deadline' => now()->addDay()->toDateString(),
            'assigned_to' => $newHandler->id,
            'notes' => $inquiry->notes,
        ]);

        $response->assertRedirect(route('inquiries.show', $inquiry));
        $this->assertSame($originalHandler->id, $inquiry->fresh()->handled_by);
    }

    public function test_assigned_to_is_locked_after_an_itinerary_reference_is_linked(): void
    {
        Notification::fake();
        $handler = $this->createHandler('handler@example.test');
        $inquiry = Inquiry::factory()->create([
            'created_by' => $this->administrator->id,
            'status' => 'new_request',
        ]);
        $itinerary = Itinerary::query()->create(['title' => 'Linked inquiry itinerary']);
        $inquiry->itineraries()->attach($itinerary->id);

        $this->assertTrue($inquiry->hasLinkedDownstreamDocuments());
        $this->actingAs($this->administrator)
            ->put(route('inquiries.update', $inquiry), [
                'customer_id' => $inquiry->customer_id,
                'source' => $inquiry->source,
                'priority' => $inquiry->priority,
                'deadline' => null,
                'assigned_to' => $handler->id,
                'notes' => $inquiry->notes,
            ])
            ->assertRedirect(route('inquiries.show', $inquiry));

        $this->assertNull($inquiry->fresh()->handled_by);
        $this->assertNull($inquiry->fresh()->assigned_to);
        Notification::assertNothingSent();
    }

    public function test_deadline_reminder_goes_only_to_current_active_handlers_and_is_idempotent(): void
    {
        Notification::fake();
        config(['app.schedule_timezone' => 'UTC']);
        Carbon::setTestNow(Carbon::parse('2026-08-10 09:00:00', 'UTC'));

        $handler = $this->createHandler('handler@example.test');
        $legacyAssignedEmployee = $this->createHandler('legacy-handler@example.test');
        $otherEmployee = $this->createHandler('not-assigned@example.test');

        $activeInquiry = Inquiry::factory()->create([
            'status' => 'contacted',
            'deadline' => '2026-08-11',
            'handled_by' => $handler->id,
            'assigned_to' => $otherEmployee->id,
        ]);
        Inquiry::factory()->create([
            'status' => 'new_request',
            'deadline' => '2026-08-11',
            'handled_by' => null,
            'assigned_to' => $legacyAssignedEmployee->id,
        ]);
        Inquiry::factory()->create([
            'status' => 'lost',
            'deadline' => '2026-08-11',
            'handled_by' => $handler->id,
        ]);
        Inquiry::factory()->create([
            'status' => 'contacted',
            'deadline' => '2026-08-11',
            'handled_by' => null,
            'assigned_to' => null,
        ]);
        Inquiry::factory()->create([
            'status' => 'contacted',
            'deadline' => '2026-08-11',
            'handled_by' => $handler->id,
        ])->delete();

        $this->artisan('inquiries:notify-reservation-draft-deadline-tomorrow', ['--date' => '2026-08-10'])
            ->assertSuccessful();
        $this->artisan('inquiries:notify-reservation-draft-deadline-tomorrow', ['--date' => '2026-08-10'])
            ->assertSuccessful();

        Notification::assertSentTo($handler, AssignedInquiryDeadlineReminder::class);
        Notification::assertSentTo($legacyAssignedEmployee, AssignedInquiryDeadlineReminder::class);
        Notification::assertNotSentTo($otherEmployee, AssignedInquiryDeadlineReminder::class);
        $this->assertSame(1, Notification::sent($handler, AssignedInquiryDeadlineReminder::class)->count());
        $this->assertSame(1, Notification::sent($legacyAssignedEmployee, AssignedInquiryDeadlineReminder::class)->count());
        $this->assertDatabaseCount('inquiry_notification_logs', 5);

        $reminder = Notification::sent($handler, AssignedInquiryDeadlineReminder::class)->first();
        $this->assertSame(route('inquiries.show', $activeInquiry), $reminder->toMail($handler)->viewData['inquiryUrl']);
    }

    public function test_eligible_employee_can_claim_an_unassigned_inquiry_and_second_claim_is_rejected(): void
    {
        Notification::fake();
        $firstEmployee = $this->createHandler('first-handler@example.test');
        $secondEmployee = $this->createHandler('second-handler@example.test');
        $inquiry = Inquiry::factory()->create([
            'handled_by' => null,
            'assigned_to' => null,
            'status' => 'new_request',
        ]);

        $this->assertTrue($firstEmployee->can('view', $inquiry));
        $this->actingAs($firstEmployee)
            ->post(route('inquiries.claim', $inquiry))
            ->assertRedirect(route('inquiries.show', $inquiry))
            ->assertSessionHas('success', ui_phrase('Inquiry has been assigned to you.'));

        $this->assertSame($firstEmployee->id, $inquiry->fresh()->handled_by);
        $this->assertSame($firstEmployee->id, $inquiry->fresh()->assigned_to);

        $this->actingAs($secondEmployee)
            ->post(route('inquiries.claim', $inquiry->fresh()))
            ->assertForbidden();
        $this->assertSame($firstEmployee->id, $inquiry->fresh()->handled_by);
    }

    public function test_deadline_digest_notifies_all_reservation_users_for_unassigned_inquiries_due_today_or_tomorrow(): void
    {
        Notification::fake();
        config(['app.schedule_timezone' => 'UTC']);
        Carbon::setTestNow(Carbon::parse('2026-08-10 09:00:00', 'UTC'));

        $firstReservation = $this->createHandler('reservation-one@example.test');
        $secondReservation = $this->createHandler('reservation-two@example.test');
        $assignedHandler = User::factory()->create(['email' => 'assigned-handler@example.test']);
        $todayInquiry = Inquiry::factory()->create([
            'status' => 'new_request',
            'deadline' => '2026-08-10',
            'handled_by' => null,
            'assigned_to' => null,
        ]);
        $tomorrowInquiry = Inquiry::factory()->create([
            'status' => 'contacted',
            'deadline' => '2026-08-11',
            'handled_by' => null,
            'assigned_to' => null,
        ]);
        Inquiry::factory()->create([
            'status' => 'lost',
            'deadline' => '2026-08-10',
            'handled_by' => null,
            'assigned_to' => null,
        ]);
        $assignedInquiry = Inquiry::factory()->create([
            'status' => 'contacted',
            'deadline' => '2026-08-10',
            'handled_by' => $assignedHandler->id,
            'assigned_to' => $assignedHandler->id,
        ]);

        $this->artisan('inquiries:notify-reservation-draft-deadline-tomorrow', ['--date' => '2026-08-10'])
            ->assertSuccessful();
        $this->artisan('inquiries:notify-reservation-draft-deadline-tomorrow', ['--date' => '2026-08-10'])
            ->assertSuccessful();

        foreach ([$firstReservation, $secondReservation] as $recipient) {
            $sent = Notification::sent($recipient, UnassignedInquiryDeadlineDigest::class);
            $this->assertCount(1, $sent);
            $items = $sent->first()->toMail($recipient)->viewData['items'];
            $this->assertCount(2, $items);
            $this->assertSame('Today', $items[0]['deadline_label']);
            $this->assertSame('Tomorrow', $items[1]['deadline_label']);
            $this->assertContains($todayInquiry->inquiry_number, array_column($items, 'number'));
            $this->assertContains($tomorrowInquiry->inquiry_number, array_column($items, 'number'));
        }

        $assignedReminder = Notification::sent($assignedHandler, AssignedInquiryDeadlineReminder::class)->first();
        $this->assertSame('today', $assignedReminder->toMail($assignedHandler)->viewData['deadlineLabel']);
        $this->assertSame(5, DB::table('inquiry_notification_logs')->count());
        $this->assertSame($assignedHandler->id, $assignedInquiry->fresh()->handled_by);
    }

    private function createHandler(string $email): User
    {
        $handler = User::factory()->create(['email' => $email]);
        $handler->assignRole(Role::findOrCreate('Reservation', 'web'));

        return $handler;
    }
}
