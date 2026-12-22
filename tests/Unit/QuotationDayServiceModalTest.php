<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class QuotationDayServiceModalTest extends TestCase
{
    public function test_each_day_card_opens_one_shared_service_modal_with_its_day_context(): void
    {
        $source = file_get_contents(resource_path('views/modules/quotations/_form.blade.php'));

        $this->assertNotFalse($source);
        $this->assertNotEmpty(Blade::compileString($source));
        $this->assertSame(1, substr_count($source, '<x-modal name="quotation-add-service-modal"'));
        $this->assertStringContainsString('<x-slot name="header">', $source);
        $this->assertStringContainsString('<x-slot name="footer">', $source);
        $this->assertStringContainsString('x-init="$dispatch(\'quotation-service-modal-ready\')"', $source);
        $this->assertStringContainsString("addServiceButton.dataset.addServiceForDay = '1'", $source);
        $this->assertStringContainsString('addServiceButton.dataset.dayNumber = key', $source);
        $this->assertStringContainsString('addLabel.textContent = i18n.addService', $source);
        $this->assertStringNotContainsString("addIcon.className = 'fa-solid fa-plus'", $source);
        $this->assertStringContainsString("day_number: Number.parseInt(String(activeServiceDayNumber || '1'), 10) || 1", $source);
        $this->assertStringContainsString("new CustomEvent('open-modal', { detail: 'quotation-add-service-modal' })", $source);
        $this->assertStringContainsString("new CustomEvent('close-modal', { detail: 'quotation-add-service-modal' })", $source);
        $this->assertStringNotContainsString('id="service-item-day"', $source);
        $this->assertStringNotContainsString('syncServiceItemDayOptions', $source);
    }

    public function test_shared_modal_component_provides_centered_header_body_and_footer_structure(): void
    {
        $source = file_get_contents(resource_path('views/components/modal.blade.php'));

        $this->assertNotFalse($source);
        $this->assertStringContainsString('items-center justify-center', $source);
        $this->assertStringContainsString('@isset($header)', $source);
        $this->assertStringContainsString('min-h-0 flex-1 overflow-y-auto', $source);
        $this->assertStringContainsString('@isset($footer)', $source);
        $this->assertStringContainsString('role="dialog"', $source);
        $this->assertStringContainsString('aria-modal="true"', $source);
    }
}
