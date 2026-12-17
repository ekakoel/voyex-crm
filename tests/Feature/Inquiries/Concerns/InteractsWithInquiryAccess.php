<?php

namespace Tests\Feature\Inquiries\Concerns;

use App\Models\Module;
use App\Services\ModuleService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait InteractsWithInquiryAccess
{
    protected function setUpInquiryAccess(): void
    {
        Module::query()->updateOrCreate(
            ['key' => 'inquiries'],
            ['name' => 'Inquiries', 'is_enabled' => true]
        );

        ModuleService::flushCache();

        $permissionNames = [
            'module.inquiries.access',
            'module.inquiries.read',
            'module.inquiries.update',
            'module.inquiries.delete',
        ];

        $permissions = collect($permissionNames)
            ->map(fn (string $name) => Permission::findOrCreate($name, 'web'))
            ->all();

        $reservation = Role::findOrCreate('Reservation', 'web');
        $reservation->syncPermissions($permissions);

        $manager = Role::findOrCreate('Manager', 'web');
        $manager->givePermissionTo('module.inquiries.update');

        $administrator = Role::findOrCreate('Administrator', 'web');
        $administrator->syncPermissions($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ModuleService::flushCache();
    }
}
