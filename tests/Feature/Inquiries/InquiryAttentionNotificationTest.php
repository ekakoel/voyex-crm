<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\Module;
use App\Models\User;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InquiryAttentionNotificationTest extends TestCase
{
    use RefreshDatabase;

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

        $response = $this->actingAs($user)->getJson(route('inquiries.attention-notifications.poll'));

        $response->assertOk()
            ->assertJsonPath('enabled', true)
            ->assertJsonPath('count', 2)
            ->assertJsonFragment([
                'id' => $unprocessed->id,
                'type' => 'unprocessed',
            ])
            ->assertJsonFragment([
                'id' => $nearDeadline->id,
                'type' => 'deadline',
            ]);
    }
}
