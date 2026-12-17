<?php

namespace App\Http\View;

use App\Models\ActivityLog;
use App\Models\Notification as NotificationModel;
use App\Models\QuotationFollowUpNotification;
use App\Services\ModuleService;
use App\Support\CompanySettingsCache;
use App\Support\InquiryDeadlineReminder;
use App\Support\SchemaInspector;
use App\Support\Workflow\BookingWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SidebarComposer
{
    /**
     * Bind data to the view.
     *
     * @return void
     */
    public function compose(View $view)
    {
        $menuItems = $this->getMenuItems();
        $user = Auth::user();
        $enabledModules = ModuleService::enabledMap();

        $view->with('menuItems', $this->filterMenuItems($menuItems, $user, $enabledModules));

        $companySettings = CompanySettingsCache::get();
        if ($companySettings && $companySettings->company_name) {
            $companySettings->company_name = $this->cleanHtmlEntities($companySettings->company_name);
        }
        $view->with('companySettings', $companySettings);

        $currentCurrency = \App\Support\Currency::current();
        $currencyOptions = \App\Support\Currency::activeOptions();

        $view->with('currentCurrency', $currentCurrency);
        $view->with('currencyOptions', $currencyOptions);
        $view->with('bookingNotification', $this->buildBookingNotification($user, $enabledModules));
        $view->with('quotationFollowUpNotification', $this->buildQuotationFollowUpNotification($user, $enabledModules));
        $view->with('editorManualItemNotification', $this->buildEditorManualItemNotification($user, $enabledModules));
        $view->with('inquiryAttentionNotification', $this->buildInquiryAttentionNotification($user, $enabledModules));
        $view->with('inquiryAssignmentNotification', $this->buildInquiryAssignmentNotification($user, $enabledModules));
        $view->with('itineraryAssignmentNotification', $this->buildItineraryAssignmentNotification($user, $enabledModules));
        $view->with('paymentReviewNotification', $this->buildPaymentReviewNotification($user));
    }

    /**
     * Defines the entire sidebar menu structure.
     */
    private function getMenuItems(): array
    {
        return [
            // [
            //     'type' => 'label',
            //     'title' => 'Core',
            // ],
            [
                'title' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'dashboard',
                'any_permissions' => [
                    'dashboard.administrator.view',
                    'dashboard.manager.view',
                    'dashboard.marketing.view',
                    'dashboard.reservation.view',
                    'dashboard.finance.view',
                    'dashboard.director.view',
                    'dashboard.editor.view',
                ],
            ],
            [
                'title' => 'User Manual',
                'route' => 'user-manual',
                'icon' => 'book-open',
            ],
            [
                'type' => 'separator',
            ],
            [
                'type' => 'label',
                'title' => 'CRM & Sales',
            ],
            [
                'title' => 'Customers',
                'route' => '#',
                'icon' => 'chalkboard-user',
                'children' => [
                    [
                        'title' => 'Agents',
                        'route' => 'customers.index',
                        'icon' => 'users',
                        'module' => 'customer_management',
                    ],
                    [
                        'title' => 'Guests',
                        'route' => 'guests.index',
                        'icon' => 'user-group',
                        'module' => 'customer_management',
                    ],
                ],
            ],
            [
                'title' => 'Reservations',
                'route' => '#',
                'icon' => 'cart-flatbed-suitcase',
                'children' => [
                    [
                        'title' => 'Inquiries',
                        'route' => 'inquiries.index',
                        'icon' => 'file-lines',
                        'module' => 'inquiries',
                    ],
                    [
                        'title' => 'Itineraries',
                        'route' => 'itineraries.index',
                        'icon' => 'route',
                        'module' => 'itineraries',
                    ],
                    [
                        'title' => 'Quotations',
                        'route' => 'quotations.index',
                        'icon' => 'file-circle-plus',
                        'module' => 'quotations',
                    ],
                    [
                        'title' => 'Bookings',
                        'route' => 'bookings.index',
                        'icon' => 'tags',
                        'module' => 'bookings',
                        'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager'],
                    ],
                    [
                        'title' => 'Invoices',
                        'route' => 'invoices.index',
                        'icon' => 'file-invoice-dollar',
                        'module' => 'invoices',
                        'roles' => ['Administrator', 'Super Admin', 'Finance', 'Director'],
                    ],
                    [
                        'title' => 'Payment',
                        'route' => 'payments.index',
                        'icon' => 'money-bill-wave',
                        'always_visible' => true,
                    ],
                ],
            ],
            [
                'type' => 'separator',
            ],
            [
                'type' => 'label',
                'title' => 'Product & Reservation',
            ],
            [
                'title' => 'Airports',
                'route' => 'airports.index',
                'icon' => 'plane-departure',
                'module' => 'airports',
                'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
            ],
            [
                'title' => 'Destinations',
                'route' => 'destinations.index',
                'icon' => 'map-location-dot',
                'module' => 'destinations',
                'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
            ],
            [
                'title' => 'Vendors / Providers',
                'route' => 'vendors.index',
                'icon' => 'handshake',
                'module' => 'vendor_management',
                'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
            ],
            [
                'title' => 'Item Validation',
                'route' => 'itineraries.manual-item-validation-queue',
                'icon' => 'clipboard-check',
                'module' => 'item_validation_queue',
                'permission' => 'itineraries.manual_item_queue.view',
            ],
            [
                'title' => 'Service Items',
                'route' => '#',
                'icon' => 'briefcase',
                'children' => [
                    [
                        'title' => 'Activities',
                        'route' => 'activities.index',
                        'icon' => 'person-hiking',
                        'module' => 'activities',
                        'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
                    ],
                    [
                        'title' => 'Island Transfers',
                        'route' => 'island-transfers.index',
                        'icon' => 'ship',
                        'module' => 'island_transfers',
                        'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
                    ],
                    [
                        'title' => 'F&B',
                        'route' => 'food-beverages.index',
                        'icon' => 'utensils',
                        'module' => 'food_beverages',
                        'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
                    ],
                    [
                        'title' => 'Hotels',
                        'route' => 'hotels.index',
                        'icon' => 'bed',
                        'module' => 'hotels',
                        'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
                    ],
                    [
                        'title' => 'Transports',
                        'route' => 'transports.index',
                        'icon' => 'bus',
                        'module' => 'transports',
                        'roles' => ['Administrator', 'Super Admin', 'Reservation', 'Manager', 'Marketing', 'Editor'],
                    ],
                    [
                        'title' => 'Tourist Attractions',
                        'route' => 'tourist-attractions.index',
                        'icon' => 'landmark',
                        'module' => 'tourist_attractions',
                    ],
                ],
            ],
            [
                'type' => 'separator',
            ],
            [
                'type' => 'label',
                'title' => 'Administration',
            ],
            [
                'title' => 'Company Settings',
                'route' => 'company-settings.edit',
                'icon' => 'building',
                'permission' => 'company_settings.manage',
            ],
            [
                'title' => 'Currencies',
                'route' => 'currencies.index',
                'icon' => 'coins',
                'module' => 'currencies',
                'roles' => ['Administrator', 'Super Admin', 'Director'],
            ],
            [
                'title' => 'System Admin',
                'route' => '#',
                'icon' => 'shield-halved',
                'roles' => ['Administrator', 'Super Admin'],
                'children' => [
                    [
                        'title' => 'Modules',
                        'route' => 'services.index',
                        'icon' => 'cubes',
                        'module' => 'service_manager',
                        'roles' => ['Administrator', 'Super Admin'],
                    ],
                    [
                        'title' => 'Service Map',
                        'route' => 'services.map',
                        'icon' => 'earth-asia',
                        'module' => 'service_manager',
                        'permission' => 'services.map.view',
                        'roles' => ['Administrator', 'Super Admin'],
                    ],
                    [
                        'title' => 'Role & Permissions',
                        'route' => 'roles.index',
                        'icon' => 'user-shield',
                        'module' => 'role_manager',
                        'roles' => ['Administrator', 'Super Admin'],
                    ],
                    [
                        'title' => 'Access Matrix',
                        'route' => 'superadmin.access-matrix',
                        'icon' => 'table-cells',
                        'permission' => 'superadmin.access_matrix.view',
                    ],
                    [
                        'title' => 'User Manager',
                        'route' => 'users.index',
                        'icon' => 'user-gear',
                        'module' => 'user_manager',
                        'roles' => ['Administrator', 'Super Admin'],
                    ],
                ],
            ],
        ];
    }

    private function buildPaymentReviewNotification($user): array
    {
        $visible = $user && ($user->isSuperAdmin() || $user->hasAnyRole(['Administrator', 'Director', 'Finance']));
        if (! $visible) {
            return ['visible' => false, 'count' => 0];
        }

        return [
            'visible' => true,
            'count' => (int) \App\Models\Payment::query()
                ->where('status', 'pending')
                ->count(),
        ];
    }

    /**
     * Filter menu recursively by module toggle and role access.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array<int, array<string, mixed>>
     */
    private function filterMenuItems(array $items, $user, array $enabledModules): array
    {
        $accessible = [];

        foreach ($items as $item) {
            if (($item['type'] ?? null) === 'separator') {
                $accessible[] = $item;

                continue;
            }
            if (($item['type'] ?? null) === 'label') {
                $accessible[] = $item;

                continue;
            }

            if ($user && ! $user->isSuperAdmin() && ($item['always_visible'] ?? false) !== true) {
                $requiredPermission = $item['permission'] ?? (! empty($item['module']) ? "module.{$item['module']}.access" : null);
                if ($requiredPermission && ! $user->can($requiredPermission)) {
                    continue;
                }

                if (! empty($item['any_permissions']) && is_array($item['any_permissions'])) {
                    $hasAnyPermission = false;
                    foreach ($item['any_permissions'] as $permissionName) {
                        if ($user->can((string) $permissionName)) {
                            $hasAnyPermission = true;
                            break;
                        }
                    }

                    if (! $hasAnyPermission) {
                        continue;
                    }
                }
            }

            if (($item['always_visible'] ?? false) === true && ! $user) {
                continue;
            }

            if (($item['always_visible'] ?? false) !== true
                && ! empty($item['module'])
                && ! ($enabledModules[$item['module']] ?? (bool) config('modules.fail_open', false))) {
                continue;
            }

            if (
                $this->shouldEnforceRoleConstraint($item)
                && ! empty($item['roles'])
                && (! $user || (! $user->isSuperAdmin() && ! $user->hasAnyRole($item['roles'])))
            ) {
                continue;
            }

            if (! empty($item['children']) && is_array($item['children'])) {
                $item['children'] = $this->filterMenuItems($item['children'], $user, $enabledModules);

                if (empty($item['children'])) {
                    // If after filtering, no children left, only skip if it's just a container
                    if (empty($item['route']) || $item['route'] === '#') {
                        continue;
                    }
                    // If menu has its own route, keep it even if children are empty
                }
                // If children still exist, or if menu has its own route, add it
            }

            $accessible[] = $item;
        }

        return $this->normalizeSeparators($accessible);
    }

    /**
     * Sidebar is permission-first by default.
     * Static role constraints are only enforced for menu items that are explicitly role-locked
     * or for standalone role-only entries with no permission/module signal.
     *
     * @param  array<string, mixed>  $item
     */
    private function shouldEnforceRoleConstraint(array $item): bool
    {
        if (($item['enforce_roles'] ?? false) === true) {
            return true;
        }

        $hasPermissionSignal = ! empty($item['permission'])
            || ! empty($item['module'])
            || ! empty($item['any_permissions']);
        $hasChildren = ! empty($item['children']) && is_array($item['children']);

        return ! $hasPermissionSignal && ! $hasChildren;
    }

    /**
     * Clean separators so they don't appear at the top/bottom or consecutively.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function normalizeSeparators(array $items): array
    {
        $normalized = [];

        foreach ($items as $item) {
            $isSeparator = ($item['type'] ?? null) === 'separator';
            $isLabel = ($item['type'] ?? null) === 'label';

            if ($isSeparator) {
                if ($normalized === []) {
                    continue;
                }

                $last = end($normalized);
                if (($last['type'] ?? null) === 'separator') {
                    continue;
                }
            }

            if ($isLabel) {
                $last = end($normalized);
                if (($last['type'] ?? null) === 'label') {
                    continue;
                }
            }

            $normalized[] = $item;
        }

        while ($normalized !== []) {
            $last = end($normalized);
            if (($last['type'] ?? null) === 'separator' || ($last['type'] ?? null) === 'label') {
                array_pop($normalized);

                continue;
            }
            break;
        }

        while ($normalized !== []) {
            $first = $normalized[0];
            if (($first['type'] ?? null) === 'separator') {
                array_shift($normalized);

                continue;
            }
            break;
        }

        return $normalized;
    }

    /**
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array{visible: bool, count: int}
     */
    private function buildInquiryAttentionNotification($user, array $enabledModules): array
    {
        $empty = [
            'visible' => false,
            'count' => 0,
        ];

        if (! $user || ! SchemaInspector::hasTable('inquiries')) {
            return $empty;
        }

        if (! ($enabledModules['inquiries'] ?? false)) {
            return $empty;
        }

        if (! $user->can('module.inquiries.access')) {
            return $empty;
        }

        $hasHandledBy = SchemaInspector::hasColumn('inquiries', 'handled_by');
        $hasAssignedTo = SchemaInspector::hasColumn('inquiries', 'assigned_to');
        if (! $hasHandledBy && ! $hasAssignedTo) {
            return $empty;
        }

        $count = Cache::remember(
            "sidebar:inquiry_attention_notification:{$user->id}:" . now()->toDateString(),
            now()->addSeconds(20),
            function () use ($user): int {
                return (int) InquiryDeadlineReminder::attentionQueryForUser($user)->count();
            }
        );

        return [
            'visible' => true,
            'count' => max(0, (int) $count),
        ];
    }

    /**
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array{visible: bool, count: int}
     */
    private function buildQuotationFollowUpNotification($user, array $enabledModules): array
    {
        $empty = [
            'visible' => false,
            'count' => 0,
        ];

        if (! $user || ! SchemaInspector::hasTable('quotation_follow_up_notifications')) {
            return $empty;
        }

        if (! ($enabledModules['quotations'] ?? false)) {
            return $empty;
        }

        if (! $user->can('module.quotations.access')) {
            return $empty;
        }

        $count = Cache::remember(
            "sidebar:quotation_follow_up_notification:{$user->id}",
            now()->addSeconds(20),
            fn (): int => (int) QuotationFollowUpNotification::query()
                ->where('user_id', (int) $user->id)
                ->where('notification_type', '!=', QuotationFollowUpNotification::TYPE_BOOKING_REVIEW_REQUIRED)
                ->where('is_read', false)
                ->count()
        );

        return [
            'visible' => true,
            'count' => max(0, (int) $count),
        ];
    }

    /**
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array{visible: bool, count: int}
     */
    private function buildBookingNotification($user, array $enabledModules): array
    {
        $empty = [
            'visible' => false,
            'count' => 0,
        ];

        if (! $user || ! SchemaInspector::hasTable('quotation_follow_up_notifications')) {
            return $empty;
        }

        if (! ($enabledModules['bookings'] ?? false)) {
            return $empty;
        }

        if (! $user->can('module.bookings.access')) {
            return $empty;
        }

        $count = Cache::remember(
            "sidebar:booking_notification:{$user->id}",
            now()->addSeconds(20),
            fn (): int => (int) QuotationFollowUpNotification::query()
                ->where('user_id', (int) $user->id)
                ->where('notification_type', QuotationFollowUpNotification::TYPE_BOOKING_REVIEW_REQUIRED)
                ->where('is_read', false)
                ->whereHas('quotation.booking', function (Builder $query): void {
                    $query->whereNotIn('status', [
                        BookingWorkflow::STATUS_CLOSED,
                        BookingWorkflow::STATUS_CANCELLED,
                    ]);
                })
                ->count()
        );

        return [
            'visible' => true,
            'count' => max(0, (int) $count),
        ];
    }

    private function cleanHtmlEntities(string $value): string
    {
        $value = trim($value);

        // First, decode HTML entities once
        $cleaned = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove excessive ampersand encoding (common issue with &amp;amp;...)
        // Keep doing this while we find excessive encoding
        while (strpos($cleaned, '&amp;amp;') !== false || strpos($cleaned, '&#38;') !== false) {
            $prev = $cleaned;
            $cleaned = html_entity_decode($cleaned, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            // If nothing changed, break to avoid infinite loop
            if ($cleaned === $prev) {
                break;
            }
        }

        return trim($cleaned);
    }

    /**
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array{visible: bool, count: int}
     */
    private function buildEditorManualItemNotification($user, array $enabledModules): array
    {
        $empty = [
            'visible' => false,
            'count' => 0,
        ];

        if (! $user || ! SchemaInspector::hasTable('activity_logs')) {
            return $empty;
        }

        if (! ($enabledModules['item_validation_queue'] ?? false)) {
            return $empty;
        }

        if (! $user->can('itineraries.manual_item_queue.view')) {
            return $empty;
        }

        $count = (int) ActivityLog::query()
            ->where('module', 'itinerary_day_planner')
            ->where('action', 'manual_item_created')
            ->where(function (Builder $query): void {
                $query->whereNull('properties')
                    ->orWhereRaw("JSON_EXTRACT(properties, '$.validated_at') IS NULL");
            })
            ->count();

        return [
            'visible' => true,
            'count' => max(0, (int) $count),
        ];
    }

    /**
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array{visible: bool, count: int}
     */
    private function buildInquiryAssignmentNotification($user, array $enabledModules): array
    {
        $empty = [
            'visible' => false,
            'count' => 0,
        ];

        if (! $user || ! SchemaInspector::hasTable('notifications')) {
            return $empty;
        }

        if (! ($enabledModules['inquiries'] ?? false)) {
            return $empty;
        }

        if (! $user->can('module.inquiries.access')) {
            return $empty;
        }

        $count = Cache::remember(
            "sidebar:inquiry_assignment_notification:{$user->id}",
            now()->addSeconds(20),
            fn (): int => (int) NotificationModel::query()
                ->where('notifiable_id', (int) $user->id)
                ->where('notifiable_type', get_class($user))
                ->where('type', 'App\Notifications\InquiryAssignedNotification')
                ->where('read_at', null)
                ->count()
        );

        return [
            'visible' => true,
            'count' => max(0, (int) $count),
        ];
    }

    /**
     * @param  mixed  $user
     * @param  array<string, bool>  $enabledModules
     * @return array{visible: bool, count: int}
     */
    private function buildItineraryAssignmentNotification($user, array $enabledModules): array
    {
        $empty = [
            'visible' => false,
            'count' => 0,
        ];

        if (! $user || ! SchemaInspector::hasTable('notifications')) {
            return $empty;
        }

        if (! ($enabledModules['itineraries'] ?? false)) {
            return $empty;
        }

        if (! $user->can('module.itineraries.access')) {
            return $empty;
        }

        $count = Cache::remember(
            "sidebar:itinerary_assignment_notification:{$user->id}",
            now()->addSeconds(20),
            fn (): int => (int) NotificationModel::query()
                ->where('notifiable_id', (int) $user->id)
                ->where('notifiable_type', get_class($user))
                ->where('type', 'App\Notifications\ItineraryAssignedNotification')
                ->where('read_at', null)
                ->count()
        );

        return [
            'visible' => true,
            'count' => max(0, (int) $count),
        ];
    }
}
