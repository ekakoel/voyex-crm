<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BookingEditBladeCompilationTest extends TestCase
{
    public function test_booking_hotel_prefix_regex_does_not_generate_invalid_tailwind_candidate(): void
    {
        $viewPaths = [
            'modules/bookings/show.blade.php',
            'modules/bookings/partials/_services-workspace.blade.php',
        ];

        foreach ($viewPaths as $viewPath) {
            $source = file_get_contents(resource_path('views/'.$viewPath));

            $this->assertNotFalse($source);
            $this->assertStringNotContainsString('[-:|]', $source);
        }

        $pattern = '/^\\s*Hotel Name\\s*(?:-|:|\\|)\\s*/i';

        foreach (['Hotel Name - Deluxe Room', 'Hotel Name: Deluxe Room', 'Hotel Name|Deluxe Room'] as $value) {
            $this->assertSame('Deluxe Room', preg_replace($pattern, '', $value));
        }
    }

    public function test_booking_service_vouchers_are_automatically_synchronized_and_reissued_after_source_changes(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/BookingController.php'));
        $voucherService = file_get_contents(app_path('Services/BookingVoucherService.php'));

        $this->assertNotFalse($controller);
        $this->assertNotFalse($voucherService);
        $this->assertStringContainsString('$this->voucherService->synchronize($bookingItem);', $controller);
        $this->assertStringContainsString('$this->isSourceUpdated($lockedBookingItem)', $voucherService);
        $this->assertStringContainsString('$this->reissueLocked($lockedBookingItem)', $voucherService);
        $this->assertStringContainsString('$this->archiveVoucherRevision($voucher);', $voucherService);

        $bookingMethodStart = strpos($controller, 'public function bookServiceItem');
        $bookingMethodEnd = strpos($controller, 'public function bookServiceGroup', $bookingMethodStart);
        $bookingMethod = substr($controller, $bookingMethodStart, $bookingMethodEnd - $bookingMethodStart);
        $this->assertLessThan(
            strpos($bookingMethod, '$this->syncBookingItemVoucherAndProforma('),
            strpos($bookingMethod, '$this->syncProviderContactFromBookingInput(')
        );

        $groupMethodStart = strpos($controller, 'public function bookServiceGroup');
        $groupMethodEnd = strpos($controller, 'private function bookHotelStay', $groupMethodStart);
        $groupMethod = substr($controller, $groupMethodStart, $groupMethodEnd - $groupMethodStart);
        $this->assertLessThan(
            strpos($groupMethod, '$this->syncBookingItemVoucherAndProforma('),
            strpos($groupMethod, '$this->syncProviderContactFromBookingInput(')
        );

        $updateMethodStart = strpos($controller, 'public function updateServiceItem');
        $updateMethodEnd = strpos($controller, 'public function cancelServiceItem', $updateMethodStart);
        $updateMethod = substr($controller, $updateMethodStart, $updateMethodEnd - $updateMethodStart);
        $this->assertLessThan(
            strpos($updateMethod, '$this->syncBookingItemVoucherAndProforma('),
            strpos($updateMethod, '$this->syncProviderContactFromBookingInput(')
        );
    }

    public function test_booking_edit_workspace_partials_compile_without_blade_syntax_errors(): void
    {
        $this->assertTrue(class_exists(\App\Http\Controllers\BookingExtraController::class));
        $this->assertTrue(class_exists(\App\Services\BookingExtraService::class));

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
