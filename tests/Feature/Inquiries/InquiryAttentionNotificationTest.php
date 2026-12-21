<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\Module;
use App\Models\User;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\DatabaseNotification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InquiryAttentionNotificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_attention_notifications_include_unprocessed_and_near_deadline_inquiries_for_the_current_user(): void
    {
        Module::query()->updateOrCreate(
            ['key' => 'inquiries'],
            ['name' => 'Inquiries', 'is_enabled' => true]
        );
        ModuleService::flushCache();

        $user = User::factory()->create();
        $role = Role::findOrCreate('Reservation', 'web');
        $role->givePermissionTo(Permission::findOrCreate('module.inquiries.access', 'web'));
        $user->assignRole($role);

        $unprocessed = Inquiry::factory()->create([
            'handled_by' => $user->id,
            'status' => 'new_request',
            'deadline' => null,
        ]);
        $nearDeadline = Inquiry::factory()->create([
            'handled_by' => $user->id,
            'status' => 'contacted',
            'priority' => 'normal',
            'deadline' => now()->addDay()->toDateString(),
            'reminder_enabled' => true,
        ]);
        Inquiry::factory()->create([
            'status' => 'new_request',
            'deadline' => null,
        ]);

        $assignmentNotification = DatabaseNotification::query()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => \App\Notifications\InquiryAssignedNotification::class,
            'notifiable_type' => get_class($user),
            'notifiable_id' => $user->id,
            'data' => [
                'type' => 'inquiry_assigned',
                'title' => 'Inquiry assigned to you',
                'inquiry_id' => $unprocessed->id,
                'inquiry_number' => $unprocessed->inquiry_number,
                'customer_name' => $unprocessed->customer?->name ?? '-',
                'status' => 'new_request',
                'priority' => 'normal',
                'url' => route('inquiries.show', $unprocessed),
            ],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->getJson(route('inquiries.notifications.poll'));

        $response->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonPath('count', 2)
            ->assertJsonFragment([
                'id' => $nearDeadline->id,
                'type' => 'deadline',
            ])
            ->assertJsonFragment([
                'id' => $unprocessed->id,
                'notification_id' => $assignmentNotification->id,
                'type' => 'assignment',
            ]);
    }
}
