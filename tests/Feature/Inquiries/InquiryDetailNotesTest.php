<?php

namespace Tests\Feature\Inquiries;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryDetailNotesTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithInquiryAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();
    }

    public function test_notes_preserve_line_breaks_on_inquiry_detail(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Reservation');
        $inquiry = Inquiry::factory()->create([
            'handled_by' => $user->id,
            'notes' => "First line\nSecond line\nThird line",
        ]);

        $response = $this->actingAs($user)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $response->assertSee('whitespace-pre-wrap', false);
        $response->assertSee('First line');
        $response->assertSee('Second line');
        $response->assertSee('Third line');
    }
}
