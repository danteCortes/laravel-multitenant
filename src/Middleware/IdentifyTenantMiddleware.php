<?php

namespace DevCortes\LaravelMultitenant\Middleware;

use Closure;
use Illuminate\Http\Request;
use DevCortes\LaravelMultitenant\Helpers\MultitenantHelper;
use DevCortes\LaravelMultitenant\Services\TenantService;
use Symfony\Component\HttpFoundation\Response;

/**
 * IdentifyTenantMiddleware
 * 
 * Middleware to identify and set the current tenant based on the request.
 * Supports multiple identification methods:
 * - Subdomain
 * - Domain
 * - Header
 * - Query parameter
 * - URL path
 */
class IdentifyTenantMiddleware
{
    /**
     * The tenant service instance
     *
     * @var TenantService
     */
    protected TenantService $tenantService;

    /**
     * Create a new middleware instance
     *
     * @param TenantService $tenantService
     */
    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * Handle an incoming request
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Get identification method from config
            $method = config('multitenant.identification.method', 'subdomain');

            // Identify tenant based on method
            $tenantIdentifier = match ($method) {
                'subdomain' => $this->getSubdomainTenantIdentifier($request),
                'domain' => $this->getDomainTenantIdentifier($request),
                'header' => $this->getHeaderTenantIdentifier($request),
                'query' => $this->getQueryTenantIdentifier($request),
                'path' => $this->getPathTenantIdentifier($request),
                default => null,
            };

            // If tenant identifier found, load and set the tenant
            if ($tenantIdentifier) {
                $tenant = $this->tenantService->findByIdentifier($tenantIdentifier);
                MultitenantHelper::setCurrentTenant($tenant);
            }
        } catch (\Exception $e) {
            // Log the error but continue with the request
            \Illuminate\Support\Facades\Log::warning(
                "Failed to identify tenant: {$e->getMessage()}"
            );
        }

        return $next($request);
    }

    /**
     * Get tenant identifier from subdomain
     *
     * @param Request $request
     * @return string|null
     */
    protected function getSubdomainTenantIdentifier(Request $request): ?string
    {
        $host = $request->getHost();
        $appDomain = config('app.domain', 'example.com');

        // Get the subdomain
        $parts = explode('.', $host);

        if (count($parts) > 2) {
            return $parts[0];
        }

        return null;
    }

    /**
     * Get tenant identifier from domain
     *
     * @param Request $request
     * @return string|null
     */
    protected function getDomainTenantIdentifier(Request $request): ?string
    {
        return $request->getHost();
    }

    /**
     * Get tenant identifier from header
     *
     * @param Request $request
     * @return string|null
     */
    protected function getHeaderTenantIdentifier(Request $request): ?string
    {
        $headerName = config('multitenant.identification.header_name', 'X-Tenant-ID');
        return $request->header($headerName);
    }

    /**
     * Get tenant identifier from query parameter
     *
     * @param Request $request
     * @return string|null
     */
    protected function getQueryTenantIdentifier(Request $request): ?string
    {
        $paramName = config('multitenant.identification.query_parameter', 'tenant');
        return $request->query($paramName);
    }

    /**
     * Get tenant identifier from URL path
     *
     * @param Request $request
     * @return string|null
     */
    protected function getPathTenantIdentifier(Request $request): ?string
    {
        $pathSegments = explode('/', trim($request->getPathInfo(), '/'));

        if (count($pathSegments) > 0 && !empty($pathSegments[0])) {
            return $pathSegments[0];
        }

        return null;
    }
}
