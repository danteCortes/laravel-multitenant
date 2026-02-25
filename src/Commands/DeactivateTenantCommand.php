<?php

namespace DevCortes\LaravelMultitenant\Commands;

use Illuminate\Console\Command;
use DevCortes\LaravelMultitenant\Services\TenantService;

/**
 * DeactivateTenantCommand
 * 
 * Artisan command to deactivate a tenant.
 * 
 * Usage: php artisan tenant:deactivate {--id=} {--slug=}
 */
class DeactivateTenantCommand extends Command
{
    /**
     * The name and signature of the console command
     *
     * @var string
     */
    protected $signature = 'tenant:deactivate
                            {--id= : The ID of the tenant to deactivate}
                            {--slug= : The slug of the tenant to deactivate}';

    /**
     * The console command description
     *
     * @var string
     */
    protected $description = 'Deactivate a tenant';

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

            // Find and deactivate tenant
            $tenant = $tenantId 
                ? $this->tenantService->find($tenantId)
                : $this->tenantService->getBySlug($tenantSlug);

            $this->tenantService->deactivate($tenant->id);

            $this->info("✅ Tenant '{$tenant->name}' deactivated successfully!");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to deactivate tenant: {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
