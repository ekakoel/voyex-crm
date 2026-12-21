<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_notification_with_uuid_id_can_be_marked_read(): void
    {
        $user = User::factory()->create();
        $notificationId = (string) Str::uuid();

        $user->notifications()->create([
            'id' => $notificationId,
            'type' => 'App\\Notifications\\ItineraryAssignedNotification',
            'data' => [
                'type' => 'itinerary_assigned',
                'itinerary_id' => 426,
            ],
        ]);

        $this->actingAs($user)
            ->postJson(route('notifications.read'), ['notification_id' => $notificationId])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'notifiable_id' => $user->id,
        ]);
        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }
}
