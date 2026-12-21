<?php

namespace Tests\Unit;

use App\Support\RoleOtherPermissionGroups;
use Tests\TestCase;

class RoleOtherPermissionGroupsTest extends TestCase
{
    public function test_other_permissions_are_grouped_by_their_module_namespace(): void
    {
        $groups = RoleOtherPermissionGroups::group([
            'payments.view',
            'dashboard.manager.view',
            'bookings.operation.start',
            'bookings.operation.view',
            'quotations.approve',
            'booking_adjustments.approve',
        ]);

        $this->assertSame([
            'Booking Adjustments',
            'Bookings',
            'Dashboard',
            'Payments',
            'Quotations',
        ], array_keys($groups));
        $this->assertSame([
            'bookings.operation.start',
            'bookings.operation.view',
        ], $groups['Bookings']);
    }

    public function test_role_form_renders_one_card_for_each_permission_group(): void
    {
        $source = file_get_contents(resource_path('views/modules/roles/_form.blade.php'));

        $this->assertNotFalse($source);
        $this->assertStringContainsString('data-other-permission-group="{{ Str::slug($permissionGroupName) }}"', $source);
        $this->assertStringContainsString('@foreach ($otherPermissionGroups as $permissionGroupName => $permissions)', $source);
        $this->assertStringContainsString('name="permissions[]"', $source);
    }
}
