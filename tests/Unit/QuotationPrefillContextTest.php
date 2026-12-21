<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class QuotationPrefillContextTest extends TestCase
{
    public function test_create_form_inherits_itinerary_inquiry_and_customer_context_without_overwriting_an_explicit_inquiry(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Sales/QuotationController.php'));
        $form = file_get_contents(resource_path('views/modules/quotations/_form.blade.php'));

        $this->assertNotFalse($controller);
        $this->assertNotFalse($form);
        $this->assertStringContainsString('if (! $prefillInquiryId && $prefillItineraryId)', $controller);
        $this->assertStringContainsString('$selectedItinerary?->reference_inquiry_id', $controller);
        $this->assertStringContainsString('$prefillInquiryCustomerId', $form);
        $this->assertStringContainsString('prefillInquiryFromItineraryWhenEmpty', $form);
        $this->assertStringContainsString("String(inquirySelect.value || '').trim() !== ''", $form);
        $this->assertNotEmpty(Blade::compileString($form));
    }
}
