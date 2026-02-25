<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;
use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;

/**
 * MigrateTenantCommand
 * 
 * Artisan command to run migrations for a tenant.
 * 
 * Usage: php artisan tenant:migrate {--id=} {--slug=} {--all}
 */
class MigrateTenantCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:migrate
                            {--id= : The ID of the tenant to migrate}
                            {--slug= : The slug of the tenant to migrate}
                            {--all : Migrate all tenants}
                            {--seed : Run seeders after migration}
                            {--fresh : Run fresh migrations}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'Run migrations for a tenant or all tenants';

    /**
     * The tenant service instance
     *
     * @var TenantService
     */
    protected TenantService $tenantService;

    /**
     * The database manager service instance
     *
     * @var DatabaseManagerService
     */
    protected DatabaseManagerService $databaseManager;

    /**
     * Create a new command instance
     *
     * @param TenantService $tenantService
     * @param DatabaseManagerService $databaseManager
     */
    public function __construct(TenantService $tenantService, DatabaseManagerService $databaseManager)
    {
        parent::__construct();
        $this->tenantService = $tenantService;
        $this->databaseManager = $databaseManager;
    }

    /**
     * Execute the console command
     *
     * @return int
     */
    public function handle(): int
    {
        try {
            $tenantId = $this->option('id');
            $tenantSlug = $this->option('slug');
            $migrateAll = $this->option('all');
            $shouldSeed = $this->option('seed');

            if (!$tenantId && !$tenantSlug && !$migrateAll) {
                $this->error("You must provide --id, --slug, or use --all option.");
                return self::FAILURE;
            }

            // Get tenants to migrate
            if ($migrateAll) {
                $tenants = $this->tenantService->getAllActive();
                $this->info("Migrating all active tenants...");
            } else {
                $tenant = $tenantId 
                    ? $this->tenantService->find($tenantId)
                    : $this->tenantService->getBySlug($tenantSlug);
                $tenants = collect([$tenant]);
                $this->info("Migrating tenant '{$tenant->name}'...");
            }

            if ($tenants->isEmpty()) {
                $this->warn("No tenants found to migrate.");
                return self::SUCCESS;
            }

            // Migrate each tenant
            $successCount = 0;
            $failureCount = 0;

            foreach ($tenants as $tenant) {
                try {
                    $this->line("→ Migrating {$tenant->name}...");
                    $this->databaseManager->migrateDatabase($tenant->getDatabaseName());
                    
                    if ($shouldSeed) {
                        $this->databaseManager->seedDatabase($tenant->getDatabaseName());
                    }

                    $this->info("  ✓ {$tenant->name} migrated successfully");
                    $successCount++;
                } catch (\Exception $e) {
                    $this->error("  ✗ Failed to migrate {$tenant->name}: {$e->getMessage()}");
                    $failureCount++;
                }
            }

            $this->line('');
            $this->info("Migration complete! Success: {$successCount}, Failed: {$failureCount}");

            return $failureCount === 0 ? self::SUCCESS : self::FAILURE;
        } catch (\Exception $e) {
            $this->error("Failed to migrate tenants: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
