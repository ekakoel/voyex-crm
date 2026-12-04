<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();
        $this->guardUnsafeTestingDatabase($app);

        return $app;
    }

    private function guardUnsafeTestingDatabase(Application $app): void
    {
        if (! $app->environment('testing')) {
            return;
        }

        $defaultConnection = (string) $app['config']->get('database.default');
        $connection = (array) $app['config']->get("database.connections.{$defaultConnection}", []);
        $driver = strtolower((string) ($connection['driver'] ?? $defaultConnection));
        $database = (string) ($connection['database'] ?? '');

        if (
            ! in_array($driver, ['mysql', 'mariadb'], true)
            || $database !== 'voyex_crm_testing'
        ) {
            throw new RuntimeException(sprintf(
                'Unsafe test database detected: connection "%s" (driver: %s, database: %s). Automated tests must use MariaDB database "voyex_crm_testing".',
                $defaultConnection,
                $driver,
                $database !== '' ? $database : '[empty]'
            ));
        }
    }
}
