<?php

namespace Tests\Feature\Modules;

use App\Services\ModuleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use ReflectionProperty;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ModuleServiceBootstrapTest extends TestCase
{
    use DatabaseTransactions;

    private const BUILT_IN_ROLES = [
        'Administrator',
        'Super Admin',
        'Manager',
        'Marketing',
        'Reservation',
        'Editor',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        ModuleService::flushCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::BUILT_IN_ROLES as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }
    }

    protected function tearDown(): void
    {
        ModuleService::flushCache();

        parent::tearDown();
    }

    public function test_bootstrap_assigns_missing_module_permissions_to_built_in_roles(): void
    {
        $map = ModuleService::enabledMap();

        $this->assertArrayHasKey('hotels', $map);
        $this->assertArrayHasKey('island_transfers', $map);
        $this->assertArrayHasKey('item_validation_queue', $map);

        foreach (self::BUILT_IN_ROLES as $roleName) {
            $role = Role::findByName($roleName, 'web');

            $this->assertTrue($role->hasPermissionTo('module.hotels.access'));
            $this->assertTrue($role->hasPermissionTo('module.island_transfers.access'));
            $this->assertTrue($role->hasPermissionTo('module.item_validation_queue.access'));
        }
    }

    public function test_bootstrap_does_not_flush_permission_cache_when_role_permissions_are_complete(): void
    {
        ModuleService::enabledMap();
        ModuleService::flushCache();

        $registrar = app(PermissionRegistrar::class);
        $registrar->getPermissions();

        $cacheProperty = new ReflectionProperty($registrar, 'cache');
        $cacheProperty->setAccessible(true);

        $cacheSpy = Mockery::mock($cacheProperty->getValue($registrar));
        $cacheSpy->shouldNotReceive('forget');
        $cacheProperty->setValue($registrar, $cacheSpy);

        ModuleService::enabledMap();

        $this->assertTrue(Role::findByName('Administrator', 'web')->hasPermissionTo('module.hotels.access'));
    }
}
