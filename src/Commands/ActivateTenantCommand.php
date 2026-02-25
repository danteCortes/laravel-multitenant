<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;

/**
 * ActivateTenantCommand
 * 
 * Artisan command to activate a tenant.
 * 
 * Usage: php artisan tenant:activate {--id=} {--slug=}
 */
class ActivateTenantCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:activate
                            {--id= : The ID of the tenant to activate}
                            {--slug= : The slug of the tenant to activate}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'Activate a tenant';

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
            $tenantId = $this->option('id');
            $tenantSlug = $this->option('slug');

            if (!$tenantId && !$tenantSlug) {
                $this->error("You must provide either --id or --slug option.");
                return self::FAILURE;
            }

            // Find and activate tenant
            $tenant = $tenantId 
                ? $this->tenantService->find($tenantId)
                : $this->tenantService->getBySlug($tenantSlug);

            $this->tenantService->activate($tenant->id);

            $this->info("✅ Tenant '{$tenant->name}' activated successfully!");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to activate tenant: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
