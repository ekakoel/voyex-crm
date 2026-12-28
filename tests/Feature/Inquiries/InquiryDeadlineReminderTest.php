<?php

namespace Tests\Feature\Inquiries;

use App\Models\Inquiry;
use App\Models\User;
use App\Support\InquiryDeadlineReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InquiryDeadlineReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_deadline_watch_includes_overdue_inquiries_until_a_quotation_is_sent(): void
    {
        $handler = User::factory()->create();
        $overdueDate = today()->subDays(2)->toDateString();

        $withoutQuotation = Inquiry::factory()->withHandler($handler)->create([
            'deadline' => $overdueDate,
            'priority' => 'normal',
        ]);
        $withDraftQuotation = Inquiry::factory()->withHandler($handler)->create([
            'deadline' => $overdueDate,
            'priority' => 'normal',
        ]);
        $withSentQuotation = Inquiry::factory()->withHandler($handler)->create([
            'deadline' => $overdueDate,
            'priority' => 'normal',
        ]);

        DB::table('quotations')->insert([
            [
                'quotation_number' => 'Q-DEADLINE-DRAFT',
                'inquiry_id' => $withDraftQuotation->id,
                'status' => 'draft',
                'validity_date' => today()->addDays(30)->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'quotation_number' => 'Q-DEADLINE-SENT',
                'inquiry_id' => $withSentQuotation->id,
                'status' => 'sent',
                'send_status' => 'sent',
                'last_sent_at' => now()->subDay(),
                'sent_at' => now()->subDay(),
                'validity_date' => today()->addDays(30)->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $visibleIds = InquiryDeadlineReminder::queryForUser($handler)
            ->pluck('inquiries.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assertContains((int) $withoutQuotation->id, $visibleIds);
        $this->assertContains((int) $withDraftQuotation->id, $visibleIds);
        $this->assertNotContains((int) $withSentQuotation->id, $visibleIds);
        $this->assertSame('Overdue 2d', InquiryDeadlineReminder::reminderLabel(today()->subDays(2)));
    }
}
