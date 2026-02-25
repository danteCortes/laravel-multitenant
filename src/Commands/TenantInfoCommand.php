<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;
use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;

/**
 * TenantInfoCommand
 * 
 * Artisan command to display information about a tenant.
 * 
 * Usage: php artisan tenant:info {--id=} {--slug=}
 */
class TenantInfoCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:info
                            {--id= : The ID of the tenant}
                            {--slug= : The slug of the tenant}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'Display detailed information about a tenant';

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

            if (!$tenantId && !$tenantSlug) {
                $this->error("You must provide either --id or --slug option.");
                return self::FAILURE;
            }

            // Find tenant
            $tenant = $tenantId 
                ? $this->tenantService->find($tenantId)
                : $this->tenantService->getBySlug($tenantSlug);

            // Display tenant information
            $this->info("=== Tenant Information ===\n");

            $info = [
                'ID' => $tenant->id,
                'Name' => $tenant->name,
                'Slug' => $tenant->slug,
                'Domain' => $tenant->domain ?? 'Not set',
                'Database' => $tenant->getDatabaseName(),
                'Status' => $tenant->is_active ? '✓ Active' : '✗ Inactive',
                'Created' => $tenant->created_at,
                'Updated' => $tenant->updated_at,
            ];

            foreach ($info as $key => $value) {
                $this->line("<comment>{$key}:</comment> {$value}");
            }

            // Database stats
            $this->line('');
            $this->info("=== Database Statistics ===\n");

            $stats = $this->databaseManager->getDatabaseStats($tenant->getDatabaseName());
            
            if (isset($stats['error'])) {
                $this->warn("Unable to retrieve database stats: {$stats['error']}");
            } else {
                $this->line("Tables: {$stats['table_count']}");
                $this->line("Size: {$stats['size_mb']} MB");
            }

            // Metadata
            if ($tenant->metadata && count($tenant->metadata) > 0) {
                $this->line('');
                $this->info("=== Metadata ===\n");

                foreach ($tenant->metadata as $key => $value) {
                    $this->line("<comment>{$key}:</comment> " . json_encode($value));
                }
            }

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to retrieve tenant info: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
