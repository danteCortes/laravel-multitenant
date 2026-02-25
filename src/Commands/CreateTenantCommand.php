<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;
use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;

/**
 * CreateTenantCommand
 * 
 * Artisan command to create a new tenant with database.
 * 
 * Usage: php artisan tenant:create {name} {--slug=} {--domain=}
 */
class CreateTenantCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:create 
                            {name : The name of the tenant}
                            {--slug= : The slug for the tenant (optional)}
                            {--domain= : The domain for the tenant (optional)}
                            {--seed : Run seeders after migration}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'Create a new tenant with database and tables';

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
            // Get input values
            $name = $this->argument('name');
            $slug = $this->option('slug');
            $domain = $this->option('domain');
            $shouldSeed = $this->option('seed');

            // Prepare tenant data
            $tenantData = ['name' => $name];
            
            if ($slug) {
                $tenantData['slug'] = $slug;
            }

            if ($domain) {
                $tenantData['domain'] = $domain;
            }

            $this->info("Creating tenant '{$name}'...");

            // Create the tenant in the database
            $tenant = $this->tenantService->create($tenantData);
            $this->info("✓ Tenant created successfully with ID: {$tenant->id}");

            // Create the database
            $databaseName = $tenant->getDatabaseName();
            $this->info("Creating database '{$databaseName}'...");
            
            if ($this->databaseManager->databaseExists($databaseName)) {
                $this->warn("Database '{$databaseName}' already exists, skipping creation.");
            } else {
                $this->databaseManager->createDatabase($databaseName);
                $this->info("✓ Database created successfully");
            }

            // Run migrations
            $this->info("Running migrations...");
            $this->databaseManager->migrateDatabase($databaseName);
            $this->info("✓ Migrations completed");

            // Run seeders if requested
            if ($shouldSeed) {
                $this->info("Running seeders...");
                $this->databaseManager->seedDatabase($databaseName);
                $this->info("✓ Seeders completed");
            }

            $this->line('');
            $this->info("✅ Tenant '{$name}' created successfully!");
            $this->line("Tenant ID: {$tenant->id}");
            $this->line("Slug: {$tenant->slug}");
            $this->line("Database: {$databaseName}");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to create tenant: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
