<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class KpiDesignSystemTest extends TestCase
{
    public function test_shared_kpi_components_compile_and_use_the_compact_tile_contract(): void
    {
        $componentPaths = [
            resource_path('views/components/ui/metric-card.blade.php'),
            resource_path('views/components/index-stats.blade.php'),
        ];

        foreach ($componentPaths as $componentPath) {
            $this->assertFileExists($componentPath);

            $source = file_get_contents($componentPath);
            $this->assertNotFalse($source);
            $this->assertNotEmpty(Blade::compileString($source));
            $this->assertStringContainsString('app-kpi-card', $source);
        }

        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertNotFalse($css);
        $this->assertStringContainsString('Voyex CRM KPI Design System', $css);
        $this->assertStringContainsString('grid-template-columns: repeat(2, minmax(0, 1fr)) !important;', $css);
        $this->assertStringContainsString('position: static !important;', $css);
        $this->assertStringContainsString('.app-kpi-value', $css);
        $this->assertStringContainsString('.app-kpi-label', $css);
    }
}
