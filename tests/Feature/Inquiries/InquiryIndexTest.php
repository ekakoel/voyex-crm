<?php

namespace Tests\Feature\Inquiries;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inquiries\Concerns\InteractsWithInquiryAccess;
use Tests\TestCase;

class InquiryIndexTest extends TestCase
{
    use RefreshDatabase;
    use InteractsWithInquiryAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInquiryAccess();

        $this->user = User::factory()->create();
        $this->user->assignRole('Reservation');
        $this->actingAs($this->user);
    }

    public function test_index_returns_view_with_inquiries(): void
    {
        Inquiry::factory()->count(5)->create([
            'handled_by' => $this->user->id,
        ]);

        $response = $this->get(route('inquiries.index'));

        $response->assertStatus(200);
        $response->assertViewIs('modules.inquiries.index');
        $response->assertViewHas('inquiries');
        $response->assertViewHas('statsCards');
        $response->assertViewHas('inquiryTabs');
    }

    public function test_index_shows_kpi_cards(): void
    {
        $customer = Customer::factory()->create(['name' => 'KPI Inquiry Fixture']);
        Inquiry::factory()->count(3)->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id]);
        Inquiry::factory()->count(2)->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->count(1)->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['q' => 'KPI Inquiry Fixture']));

        $response->assertStatus(200);
        $response->assertViewHas('statsCards', function ($cards) {
            $this->assertCount(4, $cards);
            $this->assertEquals('Inquiries', $cards[0]['label']);
            $this->assertEquals('6', $cards[0]['value']);

            return true;
        });
    }

    public function test_index_filters_by_tab_new(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['tab' => 'new']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_filters_by_tab_in_progress(): void
    {
        $customer = Customer::factory()->create(['name' => 'In Progress Inquiry Fixture']);
        Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'new_request']);
        Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['tab' => 'in_progress', 'q' => 'In Progress Inquiry Fixture']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_filters_by_tab_archived(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'new_request']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'qualified']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'status' => 'lost']);

        $response = $this->get(route('inquiries.index', ['tab' => 'archived']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_search_works(): void
    {
        $customer = Customer::factory()->create(['name' => 'John Doe']);
        Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'inquiry_number' => 'INQ-001']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'inquiry_number' => 'INQ-002']);

        $response = $this->get(route('inquiries.index', ['q' => 'John']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_priority_filter_works(): void
    {
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'priority' => 'high']);
        Inquiry::factory()->create(['handled_by' => $this->user->id, 'priority' => 'low']);

        $response = $this->get(route('inquiries.index', ['priority' => 'high']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
    }

    public function test_index_includes_trashed_in_query_but_tabs_filter_them(): void
    {
        $customer = Customer::factory()->create(['name' => 'Trashed Inquiry Fixture']);
        $active = Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'new_request']);
        $trashed = Inquiry::factory()->create(['customer_id' => $customer->id, 'handled_by' => $this->user->id, 'status' => 'new_request']);
        $trashed->delete();

        $response = $this->get(route('inquiries.index', ['tab' => 'new', 'q' => 'Trashed Inquiry Fixture']));

        $response->assertStatus(200);
        $inquiries = $response->viewData('inquiries');
        $this->assertEquals(1, $inquiries->total());
        $this->assertEquals($active->id, $inquiries->first()->id);
    }
}
