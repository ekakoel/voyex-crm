<?php

namespace Tests\Feature\Bookings;

use App\Models\QuotationFollowUpNotification;
use App\Models\User;
use App\Services\ModuleService;
use App\Services\Quotation\QuotationFollowUpNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_review_notifications_are_returned_by_the_booking_poll_and_excluded_from_quotation_follow_up_payload(): void
    {
        $user = User::factory()->create();
        [$bookingId, $quotationId] = $this->makeBookingGraph($user->id);

        $bookingNotice = QuotationFollowUpNotification::query()->create([
            'quotation_id' => $quotationId,
            'user_id' => $user->id,
            'notification_type' => QuotationFollowUpNotification::TYPE_BOOKING_REVIEW_REQUIRED,
            'title' => 'Booking review required',
            'message' => 'Review services before closing this booking.',
            'icon' => 'fa-suitcase-rolling',
            'severity' => 'warning',
            'is_read' => false,
            'action_url' => route('bookings.show', $bookingId),
            'due_at' => now(),
        ]);

        QuotationFollowUpNotification::query()->create([
            'quotation_id' => $quotationId,
            'user_id' => $user->id,
            'notification_type' => QuotationFollowUpNotification::TYPE_FOLLOW_UP_DUE,
            'title' => 'Quotation follow-up due',
            'message' => 'Follow up this quotation.',
            'icon' => 'fa-headset',
            'severity' => 'info',
            'is_read' => false,
            'action_url' => route('quotations.show', $quotationId),
            'due_at' => now(),
        ]);

        $service = app(QuotationFollowUpNotificationService::class);

        $bookingPayload = $service->unreadBookingReviewPayloadForUser($user);
        $this->assertTrue($bookingPayload['enabled']);
        $this->assertSame(1, $bookingPayload['count']);
        $this->assertCount(1, $bookingPayload['items']);
        $this->assertSame((int) $bookingNotice->id, $bookingPayload['items'][0]['id']);
        $this->assertSame('BKG-TEST-001', $bookingPayload['items'][0]['booking_number']);
        $this->assertSame(route('bookings.show', $bookingId), $bookingPayload['items'][0]['action_url']);

        $quotationPayload = $service->unreadPayloadForUser($user);
        $this->assertSame(1, $quotationPayload['count']);
        $this->assertSame(QuotationFollowUpNotification::TYPE_FOLLOW_UP_DUE, $quotationPayload['items'][0]['type']);
    }

    public function test_booking_notification_poll_and_read_endpoints_mark_the_notification_as_read(): void
    {
        $user = User::factory()->create(['email' => 'superadmin@example.com']);
        [$bookingId, $quotationId] = $this->makeBookingGraph($user->id);

        $notice = QuotationFollowUpNotification::query()->create([
            'quotation_id' => $quotationId,
            'user_id' => $user->id,
            'notification_type' => QuotationFollowUpNotification::TYPE_BOOKING_REVIEW_REQUIRED,
            'title' => 'Booking review required',
            'message' => 'Review services before closing this booking.',
            'icon' => 'fa-suitcase-rolling',
            'severity' => 'warning',
            'is_read' => false,
            'action_url' => route('bookings.show', $bookingId),
            'due_at' => now(),
        ]);

        DB::table('modules')->updateOrInsert(
            ['key' => 'bookings'],
            ['name' => 'Bookings', 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        ModuleService::flushCache();
        $this->actingAs($user);

        $this->getJson(route('bookings.notifications.poll'))
            ->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('items.0.id', (int) $notice->id)
            ->assertJsonPath('items.0.booking_number', 'BKG-TEST-001');

        $this->postJson(route('bookings.notifications.read', $notice))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertTrue($notice->fresh()->is_read);
        $this->assertSame(0, app(QuotationFollowUpNotificationService::class)->unreadBookingReviewPayloadForUser($user)['count']);
    }

    public function test_closed_booking_review_notifications_are_not_counted(): void
    {
        $user = User::factory()->create();
        [$bookingId, $quotationId] = $this->makeBookingGraph($user->id);

        QuotationFollowUpNotification::query()->create([
            'quotation_id' => $quotationId,
            'user_id' => $user->id,
            'notification_type' => QuotationFollowUpNotification::TYPE_BOOKING_REVIEW_REQUIRED,
            'title' => 'Booking review required',
            'message' => 'Review services before closing this booking.',
            'icon' => 'fa-suitcase-rolling',
            'severity' => 'warning',
            'is_read' => false,
            'action_url' => route('bookings.show', $bookingId),
            'due_at' => now(),
        ]);

        DB::table('bookings')->where('id', $bookingId)->update(['status' => 'closed']);

        $payload = app(QuotationFollowUpNotificationService::class)->unreadBookingReviewPayloadForUser($user);
        $this->assertSame(0, $payload['count']);
        $this->assertSame([], $payload['items']);
    }

    public function test_booking_notification_bell_is_rendered_even_when_there_are_no_notifications(): void
    {
        $user = User::factory()->create(['email' => 'superadmin@example.com']);
        DB::table('modules')->updateOrInsert(
            ['key' => 'bookings'],
            ['name' => 'Bookings', 'is_enabled' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        ModuleService::flushCache();
        $this->actingAs($user);

        $html = view('layouts.master')->render();

        $this->assertStringContainsString('data-booking-notification-bell="1"', $html);
        $this->assertStringContainsString('data-booking-notification-count="1"', $html);
    }

    private function makeBookingGraph(int $userId): array
    {
        $now = now();

        $customerId = DB::table('customers')->insertGetId([
            'name' => 'Booking Notification Customer',
            'company_name' => null,
            'code' => 'BN-'.Str::uuid()->toString(),
            'email' => null,
            'phone' => null,
            'address' => null,
            'customer_type' => 'individual',
            'created_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $inquiryId = DB::table('inquiries')->insertGetId([
            'inquiry_number' => 'INQ-BN-'.mt_rand(100000, 999999),
            'customer_id' => $customerId,
            'source' => 'web',
            'status' => 'converted_to_booking',
            'priority' => 'normal',
            'assigned_to' => null,
            'handled_by' => $userId,
            'deadline' => null,
            'notes' => null,
            'reminder_enabled' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $quotationId = DB::table('quotations')->insertGetId([
            'quotation_number' => 'QTN-BN-'.mt_rand(100000, 999999),
            'inquiry_id' => $inquiryId,
            'status' => 'converted_to_booking',
            'validity_date' => $now->copy()->addDays(7)->toDateString(),
            'sub_total' => 1000,
            'discount_type' => null,
            'discount_value' => 0,
            'final_amount' => 1000,
            'handled_by' => $userId,
            'created_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $bookingId = DB::table('bookings')->insertGetId([
            'booking_number' => 'BKG-TEST-001',
            'quotation_id' => $quotationId,
            'travel_date' => $now->copy()->addDays(5)->toDateString(),
            'status' => 'service_completed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$bookingId, $quotationId];
    }
}
