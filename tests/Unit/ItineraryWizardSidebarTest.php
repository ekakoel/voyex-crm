<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ItineraryWizardSidebarTest extends TestCase
{
    public function test_inquiry_detail_stays_visible_across_shared_create_edit_wizard_steps(): void
    {
        $formPath = resource_path('views/modules/itineraries/_form.blade.php');
        $source = file_get_contents($formPath);

        $this->assertNotFalse($source);
        $this->assertNotEmpty(Blade::compileString($source));
        $this->assertStringContainsString('data-wizard-sidebar-persistent', $source);
        $this->assertStringContainsString(
            "querySelectorAll('[data-wizard-sidebar-panel], [data-wizard-sidebar-persistent]')",
            $source
        );
        $this->assertStringContainsString('!isPersistent && panelStep !== wizardStep', $source);
        $this->assertStringContainsString("'assigned_name' => ui_user_name(\$inquiry->handledBy ?? \$inquiry->assignedTo)", $source);
        $this->assertStringContainsString("detailField('inq-detail-assigned').textContent = detail.assigned_name || '-'", $source);

        $inquiryCardPosition = strpos($source, 'id="inquiry-detail-card"');
        $lastStepPosition = strpos($source, 'data-wizard-step="4"');
        $this->assertNotFalse($inquiryCardPosition);
        $this->assertNotFalse($lastStepPosition);
        $this->assertGreaterThan($lastStepPosition, $inquiryCardPosition);

        foreach (['create.blade.php', 'edit.blade.php'] as $page) {
            $pageSource = file_get_contents(resource_path("views/modules/itineraries/{$page}"));
            $this->assertNotFalse($pageSource);
            $this->assertStringContainsString("modules.itineraries._form", $pageSource);
        }
    }
}
