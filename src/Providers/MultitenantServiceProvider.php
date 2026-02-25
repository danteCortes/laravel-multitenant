<?php

namespace DevCortes\LaravelMultitenant\Providers;

use Illuminate\Support\ServiceProvider;
use DevCortes\LaravelMultitenant\Services\TenantService;
use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;
use DevCortes\LaravelMultitenant\Commands\CreateTenantCommand;
use DevCortes\LaravelMultitenant\Commands\ListTenantsCommand;
use DevCortes\LaravelMultitenant\Commands\DeleteTenantCommand;
use DevCortes\LaravelMultitenant\Commands\ActivateTenantCommand;
use DevCortes\LaravelMultitenant\Commands\DeactivateTenantCommand;
use DevCortes\LaravelMultitenant\Commands\MigrateTenantCommand;
use DevCortes\LaravelMultitenant\Commands\TenantInfoCommand;
use DevCortes\LaravelMultitenant\Middleware\IdentifyTenantMiddleware;

/**
 * MultitenantServiceProvider
 * 
 * Service provider for the Laravel Multitenant package.
 * Registers services, commands, migrations, and configuration.
 * 
 * This provider is automatically registered via Laravel's service provider
 * discovery when the package is installed.
 */
class MultitenantServiceProvider extends ServiceProvider
{
    /**
     * Register services in the container
     *
     * @return void
     */
    public function register(): void
    {
        // Merge the configuration
        $this->mergeConfigFrom(
            __DIR__.'/../Config/multitenant.php',
            'multitenant'
        );

        // Register services as singletons
        $this->app->singleton(TenantService::class, function () {
            return new TenantService();
        });

        $this->app->singleton(DatabaseManagerService::class, function () {
            return new DatabaseManagerService();
        });

        // Bind contracts to implementations
        $this->app->bind(
            'DevCortes\LaravelMultitenant\Contracts\TenantContract',
            TenantService::class
        );

        $this->app->bind(
            'DevCortes\LaravelMultitenant\Contracts\DatabaseManagerContract',
            DatabaseManagerService::class
        );
    }

    /**
     * Bootstrap services
     *
     * @return void
     */
    public function boot(): void
    {
        // Publish configuration
        $this->publishes([
            __DIR__.'/../Config/multitenant.php' => config_path('multitenant.php'),
        ], 'laravel-multitenant-config');

        // Publish migrations
        $this->publishes([
            __DIR__.'/../Migrations' => database_path('migrations'),
        ], 'laravel-multitenant-migrations');

        // Register migration files
        $this->loadMigrationsFrom(__DIR__.'/../Migrations');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateTenantCommand::class,
                ListTenantsCommand::class,
                DeleteTenantCommand::class,
                ActivateTenantCommand::class,
                DeactivateTenantCommand::class,
                MigrateTenantCommand::class,
                TenantInfoCommand::class,
            ]);
        }
    }

    /**
     * Get the services provided by the provider
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            TenantService::class,
            DatabaseManagerService::class,
            'DevCortes\LaravelMultitenant\Contracts\TenantContract',
            'DevCortes\LaravelMultitenant\Contracts\DatabaseManagerContract',
        ];
    }
}
