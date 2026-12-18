<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BookingEditBladeCompilationTest extends TestCase
{
    public function test_booking_edit_workspace_partials_compile_without_blade_syntax_errors(): void
    {
        $this->assertTrue(class_exists(\\App\\Http\\Controllers\\BookingExtraController::class));
        $this->assertTrue(class_exists(\\App\\Services\\BookingExtraService::class));

        $viewPaths = [
            'modules/bookings/edit.blade.php',
            'modules/bookings/partials/_management-actions.blade.php',
            'modules/bookings/partials/_booking-extras-form.blade.php',
            'modules/bookings/partials/_services-workspace.blade.php',
            'modules/bookings/partials/_booking-extra-service-rows.blade.php',
            'modules/bookings/partials/_services-workspace-scripts.blade.php',
            'modules/bookings/partials/_additional-charges-workspace.blade.php',
            'modules/bookings/partials/_additional-charges-table.blade.php',
            'modules/bookings/partials/_adjustments-table.blade.php',
        ];

        foreach ($viewPaths as $viewPath) {
            $absolutePath = resource_path('views/'.$viewPath);

            $this->assertFileExists($absolutePath, 'Missing Booking Edit view: '.$viewPath);

            $source = file_get_contents($absolutePath);
            $this->assertNotFalse($source, 'Unable to read Booking Edit view: '.$viewPath);

            $compiled = Blade::compileString($source);
            $this->assertNotEmpty($compiled, 'Blade compilation returned an empty result: '.$viewPath);
        }
    }
}
