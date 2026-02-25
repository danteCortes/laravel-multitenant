<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;

/**
 * ListTenantsCommand
 * 
 * Artisan command to list all tenants.
 * 
 * Usage: php artisan tenant:list
 */
class ListTenantsCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:list
                            {--active : Show only active tenants}
                            {--inactive : Show only inactive tenants}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'List all tenants';

    /**
     * The tenant service instance
     *
     * @var TenantService
     */
    protected TenantService $tenantService;

    /**
     * Create a new command instance
     *
     * @param TenantService $tenantService
     */
    public function __construct(TenantService $tenantService)
    {
        parent::__construct();
        $this->tenantService = $tenantService;
    }

    /**
     * Execute the console command
     *
     * @return int
     */
    public function handle(): int
    {
        try {
            // Get tenants based on filters
            if ($this->option('active')) {
                $tenants = $this->tenantService->getAllActive();
                $this->info("Active Tenants:");
            } elseif ($this->option('inactive')) {
                $tenants = $this->tenantService->all()->filter(function ($tenant) {
                    return !$tenant->is_active;
                });
                $this->info("Inactive Tenants:");
            } else {
                $tenants = $this->tenantService->all();
                $this->info("All Tenants:");
            }

            if ($tenants->isEmpty()) {
                $this->warn("No tenants found.");
                return self::SUCCESS;
            }

            // Prepare table headers
            $headers = ['ID', 'Name', 'Slug', 'Domain', 'Database', 'Status', 'Created'];

            // Prepare table rows
            $rows = $tenants->map(function ($tenant) {
                return [
                    $tenant->id,
                    $tenant->name,
                    $tenant->slug,
                    $tenant->domain ?? 'N/A',
                    $tenant->getDatabaseName(),
                    $tenant->is_active ? '✓ Active' : '✗ Inactive',
                    $tenant->created_at->format('Y-m-d H:i'),
                ];
            });

            // Display table
            $this->table($headers, $rows);

            // Display summary
            $this->line('');
            $total = $this->tenantService->count();
            $active = $this->tenantService->countActive();
            $this->info("Total: {$total} | Active: {$active}");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to list tenants: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
