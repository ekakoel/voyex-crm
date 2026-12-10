<?php

namespace Tests\Unit;

use App\Http\Controllers\Sales\QuotationController;
use App\Models\Quotation;
use App\Models\QuotationItem;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class QuotationCurrencySummaryTest extends TestCase
{
    public function test_summary_uses_persisted_transaction_unit_price_instead_of_recomputing_master_markup(): void
    {
        $quotation = new Quotation([
            'discount_type' => 'fixed',
            'discount_value' => 15000,
        ]);

        $quotation->setRelation('items', collect([
            new QuotationItem([
                'qty' => 2,
                'unit_price' => 120000,
                'contract_rate' => 100000,
                'markup_type' => 'fixed',
                'markup' => 50000,
                'discount_type' => 'fixed',
                'discount' => 10000,
            ]),
        ]));

        $controller = (new ReflectionClass(QuotationController::class))->newInstanceWithoutConstructor();
        $method = (new ReflectionClass(QuotationController::class))->getMethod('computeQuotationKpiSummary');
        $summary = $method->invoke($controller, $quotation);

        // (2 x IDR 120,000) - IDR 10,000 item discount = IDR 230,000.
        // Then subtract the IDR 15,000 quotation-level discount.
        $this->assertSame(230000.0, $summary['sub_total']);
        $this->assertSame(15000.0, $summary['global_discount_amount']);
        $this->assertSame(215000.0, $summary['final_amount']);
    }
}
