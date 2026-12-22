<?php

namespace Tests\Feature\Quotations;

use App\Http\Controllers\Sales\QuotationController;
use App\Models\Quotation;
use App\Models\QuotationItem;
use ReflectionClass;
use Tests\TestCase;

class QuotationPdfLocaleColorsTest extends TestCase
{
    public function test_chinese_pdf_uses_semibold_body_font_and_bold_heading_font(): void
    {
        $controller = (new ReflectionClass(QuotationController::class))->newInstanceWithoutConstructor();
        $method = (new ReflectionClass(QuotationController::class))->getMethod('resolvePdfFontConfig');

        $expectedFonts = [
            'zh_Hant' => ['NotoSansTC-SemiBold.ttf', 'NotoSansTC-Bold.ttf'],
            'zh_Hans' => ['NotoSansSC-SemiBold.ttf', 'NotoSansSC-Bold.ttf'],
        ];

        foreach ($expectedFonts as $locale => [$normalFont, $boldFont]) {
            $config = $method->invoke($controller, $locale);

            $this->assertSame($normalFont, basename((string) $config['font_path']));
            $this->assertSame($boldFont, basename((string) $config['bold_font_path']));
            foreach ([400, 500, 600] as $weight) {
                $this->assertStringContainsString("font-weight: {$weight}; src: url('".$config['font_url']."')", $config['font_face_css']);
            }
            foreach ([700, 800, 900] as $weight) {
                $this->assertStringContainsString("font-weight: {$weight}; src: url('".$config['bold_font_url']."')", $config['font_face_css']);
            }
        }

        $englishConfig = $method->invoke($controller, 'en');

        $this->assertNull($englishConfig['font_path']);
    }

    public function test_chinese_pdf_uses_black_service_text_and_darker_text_colors(): void
    {
        foreach (['zh_Hant', 'zh_Hans'] as $locale) {
            $html = $this->renderQuotationPdf($locale);

            $this->assertMatchesRegularExpression('/body,\s*\.desc-detail\s*\{[^}]*color:\s*#000000;/s', $html);
            $this->assertMatchesRegularExpression('/\.desc-type\s*\{[^}]*color:\s*#000000;/s', $html);
        }
    }

    public function test_non_chinese_pdf_keeps_existing_colors(): void
    {
        $html = $this->renderQuotationPdf('en');

        $this->assertDoesNotMatchRegularExpression('/body,\s*\.desc-detail\s*\{/', $html);
        $this->assertMatchesRegularExpression('/\.desc-type\s*\{\s*font-weight:\s*700;\s*color:\s*#0f766e;\s*\}/s', $html);
    }

    private function renderQuotationPdf(string $locale): string
    {
        app()->setLocale($locale);

        $quotation = new Quotation([
            'quotation_number' => 'QUO-TEST-001',
            'revision_number' => 1,
            'currency_code' => 'IDR',
            'currency_symbol' => 'Rp',
            'pax_adult' => 2,
            'pax_child' => 0,
        ]);
        $quotation->setRelation('inquiry', null);
        $quotation->setRelation('itinerary', null);
        $quotation->setRelation('items', collect());

        $item = new QuotationItem([
            'description' => 'Service: Airport Transfer',
            'unit_price' => 100000,
            'qty' => 1,
            'total' => 100000,
        ]);

        return view('pdf.quotation', [
            'quotation' => $quotation,
            'kpiSummary' => [],
            'groupedItemsByDay' => collect(['without_day' => collect([$item])]),
            'pdfFontFamilyCss' => "'DejaVu Sans', Arial, sans-serif",
            'pdfFontFaceCss' => '',
            'pdfLocale' => $locale,
        ])->render();
    }
}
