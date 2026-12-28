<?php

namespace Tests\Unit\Support;

use App\Support\ResilientFileStore;
use ErrorException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class ResilientFileStoreTest extends TestCase
{
    public function test_file_cache_driver_resolves_to_resilient_file_store(): void
    {
        $this->assertInstanceOf(
            ResilientFileStore::class,
            Cache::store('file')->getStore()
        );
    }

    public function test_put_retries_after_transient_permission_denied_error(): void
    {
        Log::spy();

        $files = Mockery::mock(Filesystem::class);
        $files->shouldReceive('exists')->andReturn(true);

        $attempts = 0;
        $files->shouldReceive('put')
            ->times(3)
            ->andReturnUsing(function () use (&$attempts) {
                $attempts++;

                if ($attempts < 3) {
                    throw new ErrorException(
                        'file_put_contents(cache): Failed to open stream: Permission denied',
                        0,
                        E_WARNING
                    );
                }

                return 15;
            });

        $store = new ResilientFileStore($files, 'cache');

        $this->assertTrue($store->put('key', 'value', 60));
        $this->assertSame(3, $attempts);
        Log::shouldNotHaveReceived('error');
    }

    public function test_put_returns_false_when_permission_denied_error_persists(): void
    {
        Log::spy();

        $files = Mockery::mock(Filesystem::class);
        $files->shouldReceive('exists')->andReturn(true);

        $attempts = 0;
        $files->shouldReceive('put')
            ->times(3)
            ->andReturnUsing(function () use (&$attempts) {
                $attempts++;

                throw new ErrorException(
                    'file_put_contents(cache): Failed to open stream: Permission denied',
                    0,
                    E_WARNING
                );
            });

        $store = new ResilientFileStore($files, 'cache');

        $this->assertFalse($store->put('key', 'value', 60));
        $this->assertSame(3, $attempts);
    }

    public function test_put_rethrows_non_transient_errors(): void
    {
        $files = Mockery::mock(Filesystem::class);
        $files->shouldReceive('exists')->andReturn(true);
        $files->shouldReceive('put')
            ->once()
            ->andThrow(new ErrorException(
                'file_put_contents(cache): Failed to open stream: No such file or directory',
                0,
                E_WARNING
            ));

        $store = new ResilientFileStore($files, 'cache');

        $this->expectException(ErrorException::class);
        $store->put('key', 'value', 60);
    }
}
