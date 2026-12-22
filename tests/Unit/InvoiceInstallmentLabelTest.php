<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InvoiceInstallmentLabelTest extends TestCase
{
    public function test_installment_label_replaces_number_placeholder(): void
    {
        app()->setLocale('en');
        $this->assertSame('Installment 3', ui_phrase('Installment :number', ['number' => 3]));

        app()->setLocale('zh_Hans');
        $this->assertSame('第 3 期', ui_phrase('Installment :number', ['number' => 3]));

        app()->setLocale('zh_Hant');
        $this->assertSame('第 3 期', ui_phrase('Installment :number', ['number' => 3]));
    }

    public function test_invoice_detail_payment_schedule_compiles_with_installment_number(): void
    {
        $source = file_get_contents(resource_path('views/modules/invoices/show.blade.php'));

        $this->assertNotFalse($source);
        $this->assertStringContainsString(
            "ui_phrase('Installment :number', ['number' => \$installment->installment_number])",
            $source
        );
        $this->assertNotEmpty(Blade::compileString($source));
    }

    public function test_invoice_detail_uses_responsive_card_fallbacks_for_schedule_and_additional_charges(): void
    {
        $source = file_get_contents(resource_path('views/modules/invoices/show.blade.php'));

        $this->assertNotFalse($source);

        foreach (['Payment Schedule', 'Additional Services & Charges'] as $sectionTitle) {
            $pattern = "/<x-ui\\.section-card[^>]*:title=\"ui_phrase\\('" . preg_quote($sectionTitle, '/') . "'\\)\"[^>]*>.*?<\\/x-ui\\.section-card>/s";

            $this->assertSame(1, preg_match($pattern, $source, $matches), "Expected one {$sectionTitle} section.");

            $section = $matches[0];
            $this->assertStringContainsString('responsive-data-shell', $section);
            $this->assertStringContainsString('responsive-data-mobile', $section);
            $this->assertStringContainsString('responsive-data-desktop', $section);
        }

        preg_match("/<x-ui\\.section-card[^>]*:title=\"ui_phrase\\('Additional Services & Charges'\\)\"[^>]*>.*?<\\/x-ui\\.section-card>/s", $source, $additionalChargesMatches);
        $this->assertSame(2, substr_count($additionalChargesMatches[0], "ui_phrase('Additional Services & Charges Total')"));
    }

    public function test_invoice_detail_header_actions_include_standard_icons(): void
    {
        $source = file_get_contents(resource_path('views/modules/invoices/show.blade.php'));

        $this->assertNotFalse($source);
        $this->assertSame(1, preg_match("/@section\\('page_actions'\\).*?@endsection/s", $source, $matches));
        $this->assertSame(5, substr_count($matches[0], '<i class="fa-solid '));
    }
}
