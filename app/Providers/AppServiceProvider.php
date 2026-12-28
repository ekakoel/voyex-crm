<?php

namespace App\Providers;

use App\Http\View\CompanyBrandComposer;
use App\Http\View\IndexStatsComposer;
use App\Http\View\SidebarComposer;
use App\Support\ResilientFileStore;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $helpers = app_path('Support/helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }

        $extendFileCache = function ($cache): void {
            $cache->extend('file', function ($app, array $config) use ($cache) {
                $store = (new ResilientFileStore(
                    $app['files'],
                    $config['path'],
                    $config['permission'] ?? null
                ))->setLockDirectory($config['lock_path'] ?? null);

                return $cache->repository($store);
            });
        };

        if ($this->app->resolved('cache')) {
            $extendFileCache($this->app->make('cache'));
        } else {
            $this->app->resolving('cache', $extendFileCache);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.master', SidebarComposer::class);
        View::composer('modules.*.index', IndexStatsComposer::class);
        View::composer([
            'auth.login',
            'auth.forgot-password',
            'auth.reset-password',
        ], CompanyBrandComposer::class);
    }
}
