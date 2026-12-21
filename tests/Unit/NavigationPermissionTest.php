<?php

namespace Tests\Unit;

use App\Http\View\SidebarComposer;
use Tests\TestCase;

class NavigationPermissionTest extends TestCase
{
    public function test_invoice_booking_and_payment_links_follow_permissions_and_module_state(): void
    {
        $user = new class(['module.invoices.read', 'module.bookings.read', 'payments.view']) {
            public function __construct(private array $permissions) {}

            public function isSuperAdmin(): bool
            {
                return false;
            }

            public function can(string $permission): bool
            {
                return in_array($permission, $this->permissions, true);
            }

            public function hasAnyRole(array $roles): bool
            {
                return false;
            }
        };

        $menu = app(SidebarComposer::class)->menuItemsFor($user, [
            'invoices' => true,
            'bookings' => true,
        ]);

        $routes = $this->flattenRoutes($menu);
        $this->assertContains('invoices.index', $routes);
        $this->assertContains('bookings.index', $routes);
        $this->assertContains('payments.index', $routes);

        $menu = app(SidebarComposer::class)->menuItemsFor($user, [
            'invoices' => false,
            'bookings' => true,
        ]);

        $routes = $this->flattenRoutes($menu);
        $this->assertNotContains('invoices.index', $routes);
        $this->assertContains('bookings.index', $routes);
        $this->assertContains('payments.index', $routes);
    }

    public function test_payment_routes_enforce_view_and_create_permissions(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertContains('permission:payments.view', $routes->getByName('payments.index')->gatherMiddleware());
        $this->assertContains('permission:payments.view', $routes->getByName('payments.show')->gatherMiddleware());
        $this->assertContains('permission:payments.create', $routes->getByName('payments.create')->gatherMiddleware());
        $this->assertContains('permission:payments.create', $routes->getByName('payments.store')->gatherMiddleware());
    }

    /** @param array<int, array<string, mixed>> $items
     *  @return array<int, string>
     */
    private function flattenRoutes(array $items): array
    {
        $routes = [];

        foreach ($items as $item) {
            if (isset($item['route']) && $item['route'] !== '#') {
                $routes[] = $item['route'];
            }

            if (! empty($item['children'])) {
                $routes = array_merge($routes, $this->flattenRoutes($item['children']));
            }
        }

        return $routes;
    }
}
