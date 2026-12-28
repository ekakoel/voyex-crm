<?php

namespace Tests\Feature\Quotations;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Services\Quotation\QuotationWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationServiceDateValidityGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_date_after_vendor_price_validity_blocks_send_transition(): void
    {
        $quotation = (new Quotation())->forceFill([
            'status' => QuotationStatus::Draft->value,
            'service_date' => today()->addDays(10)->toDateString(),
            'validity_date' => today()->addDays(5)->toDateString(),
        ]);

        $this->assertTrue($quotation->requiresVendorPriceRevalidation());
        $this->assertFalse(
            app(QuotationWorkflowService::class)->canTransition($quotation, QuotationStatus::Sent->value)
        );
    }

    public function test_missing_vendor_price_validity_requires_revalidation_when_service_date_exists(): void
    {
        $quotation = (new Quotation())->forceFill([
            'status' => QuotationStatus::Draft->value,
            'service_date' => today()->addDays(10)->toDateString(),
            'validity_date' => null,
        ]);

        $this->assertTrue($quotation->requiresVendorPriceRevalidation());
        $this->assertFalse(
            app(QuotationWorkflowService::class)->canTransition($quotation, QuotationStatus::Sent->value)
        );
    }

    public function test_expired_validity_requires_revalidation_even_without_service_date(): void
    {
        $quotation = (new Quotation())->forceFill([
            'status' => QuotationStatus::Draft->value,
            'service_date' => null,
            'validity_date' => today()->subDay()->toDateString(),
        ]);

        $this->assertTrue($quotation->requiresVendorPriceRevalidation());
        $this->assertFalse(
            app(QuotationWorkflowService::class)->canTransition($quotation, QuotationStatus::Sent->value)
        );
    }

    public function test_service_date_on_validity_end_date_remains_within_price_period(): void
    {
        $date = today()->addDays(5)->toDateString();
        $quotation = (new Quotation())->forceFill([
            'status' => QuotationStatus::Draft->value,
            'service_date' => $date,
            'validity_date' => $date,
        ]);

        $this->assertFalse($quotation->requiresVendorPriceRevalidation());
    }

    public function test_revalidation_transition_remains_available_when_service_date_exceeds_validity(): void
    {
        $quotation = (new Quotation())->forceFill([
            'status' => QuotationStatus::Sent->value,
            'service_date' => today()->addDays(10)->toDateString(),
            'validity_date' => today()->addDays(5)->toDateString(),
            'last_sent_at' => now()->subDay(),
        ]);

        $this->assertTrue(
            app(QuotationWorkflowService::class)->canTransition($quotation, QuotationStatus::NeedRevalidation->value)
        );
        $this->assertFalse(
            app(QuotationWorkflowService::class)->canTransition($quotation, QuotationStatus::Approved->value)
        );
    }
}
