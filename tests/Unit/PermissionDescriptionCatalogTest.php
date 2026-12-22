<?php

namespace Tests\Unit;

use App\Support\PermissionDescriptionCatalog;
use Database\Seeders\PermissionSeeder;
use ReflectionClass;
use Tests\TestCase;

class PermissionDescriptionCatalogTest extends TestCase
{
    public function test_every_global_permission_seeded_by_default_has_an_explicit_description(): void
    {
        $seeder = new ReflectionClass(PermissionSeeder::class);
        $globalPermissions = $seeder->getConstant('GLOBAL_PERMISSIONS');

        $this->assertIsArray($globalPermissions);
        foreach ($globalPermissions as $permissionName) {
            $this->assertTrue(
                PermissionDescriptionCatalog::hasExplicitDescription($permissionName),
                "Missing user-facing description for permission [{$permissionName}]."
            );
        }

        $rolePermissionSeeder = file_get_contents(database_path('seeders/RolePermissionSeeder.php'));
        $this->assertNotFalse($rolePermissionSeeder);
        preg_match_all("/'([a-z][a-z0-9_.-]+)'/", $rolePermissionSeeder, $matches);
        $defaultPermissions = array_filter(
            $matches[1] ?? [],
            fn (string $name): bool => str_contains($name, '.') && ! str_starts_with($name, 'module.')
        );
        foreach (array_unique($defaultPermissions) as $permissionName) {
            $this->assertTrue(
                PermissionDescriptionCatalog::hasExplicitDescription($permissionName),
                "Missing user-facing description for role-default permission [{$permissionName}]."
            );
        }
    }

    public function test_module_permission_descriptions_explain_the_enabled_and_disabled_effects(): void
    {
        $description = PermissionDescriptionCatalog::for(
            'module.activities.access',
            'Activities Access',
            'Activities'
        );

        $this->assertStringContainsString('open the Activities module', $description);
        $this->assertStringContainsString('When disabled', $description);
        $this->assertTrue(PermissionDescriptionCatalog::hasDescription('module.activities.access'));
        $this->assertFalse(PermissionDescriptionCatalog::hasDescription('new_custom.permission'));
    }

    public function test_shared_role_form_exposes_permission_help_for_mouse_keyboard_and_touch(): void
    {
        $form = file_get_contents(resource_path('views/modules/roles/_form.blade.php'));
        $option = file_get_contents(resource_path('views/modules/roles/partials/_permission-option.blade.php'));

        $this->assertNotFalse($form);
        $this->assertNotFalse($option);
        $this->assertStringContainsString('mouseenter', $form);
        $this->assertStringContainsString("trigger.addEventListener('focus'", $form);
        $this->assertStringContainsString("trigger.addEventListener('click'", $form);
        $this->assertStringContainsString('role="tooltip"', $option);
        $this->assertStringContainsString('aria-expanded="false"', $option);
        $this->assertStringContainsString('aria-describedby="{{ $permissionId }}"', $option);
        $this->assertStringContainsString('PermissionDescriptionCatalog::hasDescription($customPermission)', file_get_contents(app_path('Http/Controllers/Admin/RoleController.php')));
    }
}
