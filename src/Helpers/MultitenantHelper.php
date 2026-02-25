<?php

namespace DevCortes\LaravelMultitenant\Helpers;

use DevCortes\LaravelMultitenant\Models\Tenant;
use Illuminate\Support\Facades\Cache;

/**
 * MultitenantHelper
 * 
 * Helper class providing utility functions for multitenant operations.
 * This provides a convenient way to access current tenant and related functions.
 */
class MultitenantHelper
{
    /**
     * Current tenant instance
     *
     * @var Tenant|null
     */
    protected static ?Tenant $currentTenant = null;

    /**
     * Get the current tenant
     *
     * @return Tenant|null
     */
    public static function getCurrentTenant(): ?Tenant
    {
        return self::$currentTenant;
    }

    /**
     * Set the current tenant
     *
     * @param Tenant|null $tenant
     * @return void
     */
    public static function setCurrentTenant(?Tenant $tenant): void
    {
        self::$currentTenant = $tenant;
    }

    /**
     * Get the current tenant ID
     *
     * @return int|string|null
     */
    public static function getCurrentTenantId(): int|string|null
    {
        return self::$currentTenant?->id;
    }

    /**
     * Get the current tenant slug
     *
     * @return string|null
     */
    public static function getCurrentTenantSlug(): ?string
    {
        return self::$currentTenant?->slug;
    }

    /**
     * Get the current tenant database name
     *
     * @return string|null
     */
    public static function getCurrentTenantDatabase(): ?string
    {
        return self::$currentTenant?->getDatabaseName();
    }

    /**
     * Check if a tenant is set
     *
     * @return bool
     */
    public static function hasTenant(): bool
    {
        return self::$currentTenant !== null;
    }

    /**
     * Get tenant by ID with caching
     *
     * @param int $id
     * @return Tenant|null
     */
    public static function getTenantById(int $id): ?Tenant
    {
        $cacheKey = config('multitenant.cache.prefix') . "tenant_{$id}";
        $ttl = config('multitenant.cache.ttl', 3600);
        $cacheEnabled = config('multitenant.cache.enabled', true);

        if ($cacheEnabled) {
            return Cache::remember($cacheKey, $ttl, function () use ($id) {
                return Tenant::find($id);
            });
        }

        return Tenant::find($id);
    }

    /**
     * Get tenant by slug with caching
     *
     * @param string $slug
     * @return Tenant|null
     */
    public static function getTenantBySlug(string $slug): ?Tenant
    {
        $cacheKey = config('multitenant.cache.prefix') . "tenant_slug_{$slug}";
        $ttl = config('multitenant.cache.ttl', 3600);
        $cacheEnabled = config('multitenant.cache.enabled', true);

        if ($cacheEnabled) {
            return Cache::remember($cacheKey, $ttl, function () use ($slug) {
                return Tenant::where('slug', $slug)->first();
            });
        }

        return Tenant::where('slug', $slug)->first();
    }

    /**
     * Clear tenant cache
     *
     * @param int|null $tenantId
     * @return void
     */
    public static function clearTenantCache(?int $tenantId = null): void
    {
        if ($tenantId) {
            $cacheKey = config('multitenant.cache.prefix') . "tenant_{$tenantId}";
            Cache::forget($cacheKey);
        } else {
            Cache::flush();
        }
    }

    /**
     * Generate a unique slug
     *
     * @param string $name
     * @return string
     */
    public static function generateSlug(string $name): string
    {
        $slug = \Illuminate\Support\Str::slug($name);
        $count = 1;
        $originalSlug = $slug;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$count}";
            $count++;
        }

        return $slug;
    }

    /**
     * Generate database name
     *
     * @param string $slug
     * @return string
     */
    public static function generateDatabaseName(string $slug): string
    {
        return config('multitenant.database.prefix') . $slug;
    }

    /**
     * Validate tenant data
     *
     * @param array $data
     * @return array
     */
    public static function validateTenantData(array $data): array
    {
        $errors = [];

        if (empty($data['name'])) {
            $errors['name'] = 'Tenant name is required';
        }

        if (isset($data['slug']) && Tenant::where('slug', $data['slug'])->exists()) {
            $errors['slug'] = 'Tenant slug already exists';
        }

        if (isset($data['domain']) && Tenant::where('domain', $data['domain'])->exists()) {
            $errors['domain'] = 'Tenant domain already exists';
        }

        return $errors;
    }
}

/**
 * Global helper functions
 */

if (!function_exists('tenant')) {
    /**
     * Get the current tenant or a specific tenant by ID
     *
     * @param int|null $id
     * @return Tenant|null
     */
    function tenant(?int $id = null): ?Tenant
    {
        if ($id !== null) {
            return MultitenantHelper::getTenantById($id);
        }

        return MultitenantHelper::getCurrentTenant();
    }
}

if (!function_exists('tenant_id')) {
    /**
     * Get the current tenant ID
     *
     * @return int|string|null
     */
    function tenant_id(): int|string|null
    {
        return MultitenantHelper::getCurrentTenantId();
    }
}

if (!function_exists('tenant_slug')) {
    /**
     * Get the current tenant slug
     *
     * @return string|null
     */
    function tenant_slug(): ?string
    {
        return MultitenantHelper::getCurrentTenantSlug();
    }
}

if (!function_exists('tenant_database')) {
    /**
     * Get the current tenant database name
     *
     * @return string|null
     */
    function tenant_database(): ?string
    {
        return MultitenantHelper::getCurrentTenantDatabase();
    }
}
