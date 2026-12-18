<?php

namespace Tests\Unit;

use App\Http\Controllers\BookingController;
use App\Services\BookingBillingBreakdownService;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BookingDetailBladeCompilationTest extends TestCase
{
    public function test_booking_detail_and_billing_read_model_compile(): void
    {
        $this->assertTrue(class_exists(BookingController::class));
        $this->assertTrue(class_exists(BookingBillingBreakdownService::class));

        $viewPath = resource_path('views/modules/bookings/show.blade.php');
        $this->assertFileExists($viewPath);

        $source = file_get_contents($viewPath);
        $this->assertNotFalse($source);

        $compiled = Blade::compileString($source);

        $this->assertNotEmpty($compiled);
    }
}
