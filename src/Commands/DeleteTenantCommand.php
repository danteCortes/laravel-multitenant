<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;
use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;

/**
 * DeleteTenantCommand
 * 
 * Artisan command to delete a tenant and its database.
 * 
 * Usage: php artisan tenant:delete {--id=} {--slug=}
 */
class DeleteTenantCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:delete
                            {--id= : The ID of the tenant to delete}
                            {--slug= : The slug of the tenant to delete}
                            {--force : Delete without confirmation}
                            {--keep-db : Keep the database after deleting the tenant}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'Delete a tenant and optionally its database';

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
            // Get tenant ID or slug
            $tenantId = $this->option('id');
            $tenantSlug = $this->option('slug');
            $force = $this->option('force');
            $keepDb = $this->option('keep-db');

            if (!$tenantId && !$tenantSlug) {
                $this->error("You must provide either --id or --slug option.");
                return self::FAILURE;
            }

            // Find tenant
            $tenant = $tenantId 
                ? $this->tenantService->find($tenantId)
                : $this->tenantService->getBySlug($tenantSlug);

            // Show confirmation
            if (!$force) {
                $this->warn("You are about to delete tenant: {$tenant->name} (ID: {$tenant->id})");
                
                if (!$keepDb) {
                    $this->warn("The database '{$tenant->getDatabaseName()}' will also be deleted.");
                }

                if (!$this->confirm('Do you want to continue?')) {
                    $this->info('Delete cancelled.');
                    return self::SUCCESS;
                }
            }

            // Delete the database if requested
            if (!$keepDb && $this->databaseManager->databaseExists($tenant->getDatabaseName())) {
                $this->info("Deleting database '{$tenant->getDatabaseName()}'...");
                $this->databaseManager->dropDatabase($tenant->getDatabaseName());
                $this->info("✓ Database deleted");
            }

            // Delete the tenant
            $this->info("Deleting tenant record...");
            $this->tenantService->delete($tenant->id);
            $this->info("✓ Tenant record deleted");

            $this->line('');
            $this->info("✅ Tenant '{$tenant->name}' deleted successfully!");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to delete tenant: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
