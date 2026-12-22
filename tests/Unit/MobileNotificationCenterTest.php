<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MobileNotificationCenterTest extends TestCase
{
    public function test_master_layout_compiles_with_mobile_notification_center(): void
    {
        $source = file_get_contents(resource_path('views/layouts/master.blade.php'));

        $this->assertNotFalse($source);
        $this->assertNotEmpty(Blade::compileString($source));
        $this->assertStringContainsString('data-mobile-notification-center="1"', $source);
        $this->assertStringContainsString('class="md:hidden" x-data="{ open: false }" data-mobile-notification-center="1"', $source);
        $this->assertStringContainsString('absolute left-3 right-3 top-full z-40 mt-2', $source);
        $this->assertStringContainsString('sm:left-auto sm:right-4 sm:w-80', $source);
        $this->assertStringContainsString('data-mobile-notification-bell="1"', $source);
        $this->assertStringContainsString('data-mobile-notification-total="1"', $source);
        $this->assertStringContainsString('data-mobile-notification-empty="1"', $source);
    }

    public function test_mobile_header_compacts_secondary_controls_for_small_screens(): void
    {
        $source = file_get_contents(resource_path('views/layouts/master.blade.php'));

        $this->assertNotFalse($source);
        $this->assertStringContainsString('flex items-center justify-between gap-2 sm:gap-3', $source);
        $this->assertStringContainsString('ml-auto flex items-center gap-1 sm:gap-2 min-w-0', $source);
        $this->assertSame(2, substr_count($source, 'hidden sm:inline-flex'));
    }

    public function test_mobile_notification_center_groups_all_supported_modules(): void
    {
        $source = file_get_contents(resource_path('views/layouts/master.blade.php'));

        $this->assertNotFalse($source);
        $this->assertStringContainsString(
            '<div class="hidden md:flex items-center gap-2" data-desktop-notification-group="1">',
            $source
        );

        $modules = ['payments', 'bookings', 'quotations', 'item_validation', 'inquiries', 'itineraries'];

        $this->assertSame(6, substr_count($source, 'data-mobile-notification-initial-count="'));

        foreach ($modules as $module) {
            $this->assertSame(
                1,
                substr_count($source, 'data-mobile-notification-module="' . $module . '"'),
                "Expected one mobile notification group for {$module}."
            );
        }

        foreach (['bookings', 'quotations', 'item_validation', 'inquiries', 'itineraries'] as $module) {
            $this->assertStringContainsString('data-mobile-notification-list="' . $module . '"', $source);
        }

        $this->assertStringContainsString('data-mobile-notification-list="inquiries"', $source);
        $this->assertStringContainsString('data-mobile-notification-list="itineraries"', $source);
    }

    public function test_every_notification_poller_updates_its_mobile_module_count(): void
    {
        $source = file_get_contents(resource_path('views/layouts/master.blade.php'));

        $this->assertNotFalse($source);

        foreach (['payments', 'bookings', 'quotations', 'item_validation', 'inquiries', 'itineraries'] as $module) {
            $this->assertStringContainsString(
                "updateMobileNotificationModule('{$module}',",
                $source,
                "Poller for {$module} must update the mobile notification center."
            );
        }

        $this->assertSame(4, substr_count($source, 'mobileListNode.innerHTML = html;'));
    }

    public function test_mobile_notification_labels_are_translated_in_all_locales(): void
    {
        $expected = [
            'en' => [
                'Notifications' => 'Notifications',
                'No unread notifications' => 'No unread notifications',
                'Payments' => 'Payments',
                'Payments awaiting verification' => 'Payments awaiting verification',
            ],
            'zh_Hans' => [
                'Notifications' => '通知',
                'No unread notifications' => '暂无未读通知',
                'Payments' => '付款',
                'Payments awaiting verification' => '待核验付款',
            ],
            'zh_Hant' => [
                'Notifications' => '通知',
                'No unread notifications' => '暫無未讀通知',
                'Payments' => '付款',
                'Payments awaiting verification' => '待核驗付款',
            ],
        ];

        foreach ($expected as $locale => $labels) {
            app()->setLocale($locale);

            foreach ($labels as $key => $translation) {
                $this->assertSame($translation, ui_phrase($key), "Unexpected {$locale} translation for {$key}.");
            }
        }
    }
}
