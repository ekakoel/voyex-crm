<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class KpiDesignSystemTest extends TestCase
{
    public function test_shared_kpi_components_compile_and_use_the_standard_contract(): void
    {
        $componentPaths = [
            resource_path('views/components/ui/kpi-grid.blade.php'),
            resource_path('views/components/ui/metric-card.blade.php'),
            resource_path('views/components/index-stats.blade.php'),
        ];

        foreach ($componentPaths as $componentPath) {
            $this->assertFileExists($componentPath);

            $source = file_get_contents($componentPath);
            $this->assertNotFalse($source);
            $this->assertNotEmpty(Blade::compileString($source));
        }

        $grid = file_get_contents($componentPaths[0]);
        $card = file_get_contents($componentPaths[1]);
        $wrapper = file_get_contents($componentPaths[2]);

        $this->assertStringContainsString("class(['app-kpi-grid'])", $grid);
        $this->assertStringContainsString('x-ui.metric-card', $grid);
        $this->assertStringContainsString('->take((int) $limit)', $grid);
        $this->assertStringContainsString('$resolvedCards->isNotEmpty()', $grid);

        $this->assertStringContainsString("'app-kpi-card'", $card);
        $this->assertStringContainsString("app-kpi-card--'.\$resolvedTone", $card);
        $this->assertStringContainsString('data-progressive-item', $card);
        $this->assertStringContainsString('app-kpi-label', $card);
        $this->assertStringContainsString('app-kpi-icon', $card);
        $this->assertStringContainsString('app-kpi-value', $card);
        $this->assertStringContainsString('app-kpi-caption', $card);
        $this->assertStringContainsString("'tael' => 'teal'", $card);
        $this->assertStringContainsString("format === 'money'", $card);
        $this->assertStringContainsString("format === 'number'", $card);

        $this->assertStringContainsString('x-ui.kpi-grid', $wrapper);
        $this->assertStringNotContainsString('app-kpi-grid', $wrapper);
    }

    public function test_kpi_css_uses_two_columns_mobile_and_four_columns_from_tablet(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertNotFalse($css);
        $this->assertStringContainsString('Voyex CRM KPI Design System', $css);
        $this->assertMatchesRegularExpression(
            '/\.app-kpi-grid\s*\{[^}]*grid-template-columns:\s*repeat\(2,\s*minmax\(0,\s*1fr\)\);/s',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(min-width:\s*768px\)\s*\{\s*\.app-kpi-grid\s*\{[^}]*grid-template-columns:\s*repeat\(4,\s*minmax\(0,\s*1fr\)\);/s',
            $css
        );
        $this->assertStringNotContainsString('grid-template-columns: repeat(2, minmax(0, 1fr)) !important;', $css);
        $this->assertStringNotContainsString('position: static !important;', $css);
        $this->assertDoesNotMatchRegularExpression('/\.app-kpi-grid[^}]*grid-template-columns:\s*(?:1fr|repeat\(1,)/s', $css);

        foreach (['slate', 'teal', 'sky', 'indigo', 'violet', 'emerald', 'amber', 'rose', 'cyan', 'lime'] as $tone) {
            $this->assertStringContainsString('.app-kpi-card--'.$tone, $css);
        }
    }

    public function test_legacy_kpi_grids_and_classes_are_retired(): void
    {
        $legacyClasses = [
            'dashboard-kpi-grid',
            'module-kpi-grid',
            'director-kpi-card',
            'reservation-dashboard-kpi-grid',
            'sa-kpi',
            'icon-kpi',
        ];

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse($css);

        foreach ($legacyClasses as $legacyClass) {
            $this->assertStringNotContainsString($legacyClass, $css);
        }

        $viewFiles = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($viewFiles as $viewFile) {
            if (! $viewFile->isFile() || $viewFile->getExtension() !== 'php') {
                continue;
            }

            $source = file_get_contents($viewFile->getPathname());
            $this->assertNotFalse($source);

            foreach ($legacyClasses as $legacyClass) {
                $this->assertStringNotContainsString(
                    $legacyClass,
                    $source,
                    $viewFile->getPathname()." still references {$legacyClass}."
                );
            }
        }
    }

    public function test_kpi_pages_use_the_shared_grid_component(): void
    {
        foreach ($this->kpiViewPaths() as $view) {
            $source = file_get_contents(resource_path($view));
            $this->assertNotFalse($source);
            $this->assertStringContainsString(
                'x-ui.kpi-grid',
                $source,
                "{$view} does not use the shared KPI grid."
            );
        }
    }

    public function test_kpi_pages_compile_with_blade(): void
    {
        foreach ($this->kpiViewPaths() as $view) {
            $source = file_get_contents(resource_path($view));
            $this->assertNotFalse($source);
            $this->assertNotEmpty(Blade::compileString($source), "{$view} failed to compile.");
        }
    }

    private function kpiViewPaths(): array
    {
        return [
            'views/admin/dashboard.blade.php',
            'views/administrator/dashboard/partials/master-data-catalog.blade.php',
            'views/administrator/dashboard/partials/operational-overview.blade.php',
            'views/administrator/dashboard/partials/system-management.blade.php',
            'views/director/dashboard.blade.php',
            'views/editor/dashboard.blade.php',
            'views/finance/dashboard.blade.php',
            'views/manager/dashboard.blade.php',
            'views/marketing/dashboard.blade.php',
            'views/modules/activities/index.blade.php',
            'views/modules/bookings/index.blade.php',
            'views/modules/bookings/reconciliation.blade.php',
            'views/modules/customers/index.blade.php',
            'views/modules/destinations/show.blade.php',
            'views/modules/guests/index.blade.php',
            'views/modules/inquiries/index.blade.php',
            'views/modules/invoices/index.blade.php',
            'views/modules/itineraries/index.blade.php',
            'views/modules/payments/index.blade.php',
            'views/modules/quotations/index.blade.php',
            'views/modules/roles/index.blade.php',
            'views/modules/vendors/index.blade.php',
            'views/reservation/dashboard.blade.php',
            'views/sales/dashboard.blade.php',
        ];
    }

    public function test_kpi_grid_renders_cards_with_limit_links_formatting_and_keyword_defaults(): void
    {
        $cards = [
            [
                'label' => 'Total Customers',
                'value' => 12,
                'caption' => 'Active accounts',
                'icon' => 'users',
                'color' => 'blue',
                'href' => '/customers',
            ],
            [
                'label' => 'Revenue',
                'value' => 1500000,
                'format' => 'money',
            ],
            [
                'label' => 'Conversion',
                'value' => 12.5,
                'format' => 'number',
                'decimals' => 1,
                'suffix' => '%',
            ],
            [
                'title' => 'Pending',
                'value' => 3,
                'key' => 'pending',
            ],
            [
                'label' => 'Over Limit',
                'value' => 99,
            ],
        ];

        $html = Blade::render('<x-ui.kpi-grid :cards="$cards" :limit="4" />', ['cards' => $cards]);

        $this->assertSame(4, substr_count($html, 'data-progressive-item'));
        $this->assertStringNotContainsString('Over Limit', $html);
        $this->assertStringContainsString('app-kpi-grid', $html);
        $this->assertStringContainsString('app-kpi-card--sky', $html);
        $this->assertStringContainsString('href="/customers"', $html);
        $this->assertStringContainsString('fa-solid fa-users', $html);
        $this->assertStringContainsString('Active accounts', $html);
        $this->assertStringContainsString('12.5%', $html);
        $this->assertStringContainsString('app-kpi-card--amber', $html);
        $this->assertStringContainsString('fa-solid fa-clock', $html);
        $this->assertStringContainsString('app-kpi-caption', $html);
    }

    public function test_metric_card_normalizes_legacy_tones_and_escapes_text(): void
    {
        $toneCases = [
            'tael' => 'teal',
            'bg-green-100 text-green-700' => 'emerald',
            'text-orange-600' => 'amber',
            'bg-red-50' => 'rose',
            'bg-purple-100' => 'violet',
        ];

        foreach ($toneCases as $input => $expected) {
            $html = Blade::render(
                '<x-ui.metric-card title="Legacy tone" :value="4" :tone="$tone" />',
                ['tone' => $input]
            );

            $this->assertStringContainsString('app-kpi-card--'.$expected, $html);
            $this->assertStringContainsString('data-progressive-item', $html);
        }

        $html = Blade::render('<x-ui.metric-card title="Total <Customers>" :value="7" />');
        $this->assertStringContainsString('Total &lt;Customers&gt;', $html);
        $this->assertStringContainsString('app-kpi-card--indigo', $html);
    }

    public function test_kpi_grid_supports_slot_cards_and_hides_empty_collections(): void
    {
        $html = Blade::render(
            '<x-ui.kpi-grid class="mb-3" data-progressive-group>'
            .'<x-ui.metric-card title="First" :value="1" />'
            .'<x-ui.metric-card title="Second" :value="2" />'
            .'</x-ui.kpi-grid>'
        );

        $this->assertStringContainsString('app-kpi-grid', $html);
        $this->assertStringContainsString('mb-3', $html);
        $this->assertStringContainsString('data-progressive-group', $html);
        $this->assertSame(2, substr_count($html, 'data-progressive-item'));

        $empty = Blade::render('<x-ui.kpi-grid :cards="[]" class="mb-3" />');
        $this->assertSame('', trim($empty));

        $wrapper = Blade::render(
            '<x-index-stats :cards="$cards" :limit="1" />',
            ['cards' => [['label' => 'Only One', 'value' => 1], ['label' => 'Hidden', 'value' => 2]]]
        );
        $this->assertStringContainsString('app-kpi-grid', $wrapper);
        $this->assertSame(1, substr_count($wrapper, 'data-progressive-item'));
        $this->assertStringNotContainsString('Hidden', $wrapper);
    }

    public function test_metric_card_supports_custom_value_slot(): void
    {
        $html = Blade::render(
            '<x-ui.metric-card title="Unpaid Balance">'
            .'<x-slot:value><strong>Rp 5.000</strong></x-slot:value>'
            .'</x-ui.metric-card>'
        );

        $this->assertStringContainsString('<strong>Rp 5.000</strong>', $html);
        $this->assertStringContainsString('app-kpi-value', $html);
    }
}
