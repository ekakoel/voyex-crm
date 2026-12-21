<?php

namespace Tests\Unit;

use App\Http\Controllers\Sales\QuotationController;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\ValidationException;
use ReflectionClass;
use Tests\TestCase;

class QuotationAdditionalServiceDateTest extends TestCase
{
    public function test_additional_service_date_is_persisted_and_converted_to_its_day_number(): void
    {
        $controller = (new ReflectionClass(QuotationController::class))->newInstanceWithoutConstructor();
        $method = (new ReflectionClass(QuotationController::class))->getMethod('computeTotals');
        $result = $method->invoke($controller, [[
            'description' => 'Airport transfer',
            'qty' => 1,
            'rate' => 100,
            'unit_price' => 100,
            'itinerary_item_type' => 'manual',
            'service_date' => '2026-12-23',
        ]], null, 0, '2026-12-21');

        $this->assertSame('2026-12-23', $result['items'][0]['service_date']);
        $this->assertSame(3, $result['items'][0]['day_number']);
    }

    public function test_additional_service_date_outside_duration_is_rejected(): void
    {
        $controller = (new ReflectionClass(QuotationController::class))->newInstanceWithoutConstructor();
        $method = (new ReflectionClass(QuotationController::class))->getMethod('assertItemServiceDatesWithinDuration');

        $this->expectException(ValidationException::class);
        $method->invoke($controller, [[
            'service_date' => '2026-12-24',
        ]], '2026-12-21', 3);
    }

    public function test_form_limits_additional_service_dates_to_quotation_service_window(): void
    {
        $source = file_get_contents(resource_path('views/modules/quotations/_form.blade.php'));

        $this->assertNotFalse($source);
        $this->assertNotEmpty(Blade::compileString($source));
        $this->assertStringContainsString('data-field="service_date"', $source);
        $this->assertStringContainsString('syncAdditionalServiceDateOptions', $source);
        $this->assertStringContainsString('items.*.service_date', file_get_contents(app_path('Http/Controllers/Sales/QuotationController.php')));
    }
}
