<?php

namespace DevCortes\LaravelMultitenant\Services;

use Illuminate\Support\Str;
use DevCortes\LaravelMultitenant\Models\Tenant;
use DevCortes\LaravelMultitenant\Contracts\TenantContract;
use DevCortes\LaravelMultitenant\Exceptions\TenantNotFoundException;
use DevCortes\LaravelMultitenant\Exceptions\TenantCreationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * TenantService
 * 
 * Service layer for managing tenant operations.
 * Implements the TenantContract to provide a standardized interface.
 * 
 * This service handles:
 * - Creating new tenants
 * - Retrieving tenant information
 * - Updating tenant data
 * - Deleting tenants
 */
class TenantService implements TenantContract
{
    /**
     * The model class to use for tenant operations
     *
     * @var string
     */
    protected string $model = Tenant::class;

    /**
     * Create a new tenant in the database
     *
     * @param array $data Tenant data (name, slug, domain, etc.)
     * @return Tenant
     * @throws TenantCreationException
     */
    public function create(array $data): Tenant
    {
        try {
            // Generate slug if not provided
            if (!isset($data['slug'])) {
                $data['slug'] = Str::slug($data['name'] ?? 'tenant-' . time());
            }

            // Generate database name if not provided
            if (!isset($data['database_name'])) {
                $data['database_name'] = config('multitenant.database.prefix') . $data['slug'];
            }

            // Set active status (true by default)
            $data['is_active'] = $data['is_active'] ?? true;

            // Create the tenant
            $tenant = $this->model::create($data);

            return $tenant;
        } catch (\Exception $e) {
            throw new TenantCreationException(
                "Failed to create tenant: {$e->getMessage()}"
            );
        }
    }

    /**
     * Find a tenant by ID
     *
     * @param mixed $id
     * @return Tenant
     * @throws TenantNotFoundException
     */
    public function find(mixed $id): Tenant
    {
        $tenant = $this->model::find($id);

        if (!$tenant) {
            throw new TenantNotFoundException(
                "Tenant with ID '{$id}' not found"
            );
        }

        return $tenant;
    }

    /**
     * Find a tenant by identifier (slug or domain)
     *
     * @param string $identifier
     * @return Tenant
     * @throws TenantNotFoundException
     */
    public function findByIdentifier(string $identifier): Tenant
    {
        $tenant = $this->model::where('slug', $identifier)
            ->orWhere('domain', $identifier)
            ->first();

        if (!$tenant) {
            throw new TenantNotFoundException(
                "Tenant with identifier '{$identifier}' not found"
            );
        }

        return $tenant;
    }

    /**
     * Get all tenants
     *
     * @return Collection
     */
    public function all(): Collection
    {
        return $this->model::all();
    }

    /**
     * Get all active tenants
     *
     * @return Collection
     */
    public function getAllActive(): Collection
    {
        return $this->model::where('is_active', true)->get();
    }

    /**
     * Update a tenant
     *
     * @param mixed $id
     * @param array $data
     * @return Tenant
     * @throws TenantNotFoundException
     */
    public function update(mixed $id, array $data): Tenant
    {
        $tenant = $this->find($id);
        $tenant->update($data);

        return $tenant->fresh();
    }

    /**
     * Delete a tenant
     *
     * @param mixed $id
     * @return bool
     * @throws TenantNotFoundException
     */
    public function delete(mixed $id): bool
    {
        $tenant = $this->find($id);
        return $tenant->delete();
    }

    /**
     * Activate a tenant
     *
     * @param mixed $id
     * @return Tenant
     * @throws TenantNotFoundException
     */
    public function activate(mixed $id): Tenant
    {
        $tenant = $this->find($id);
        $tenant->activate();

        return $tenant;
    }

    /**
     * Deactivate a tenant
     *
     * @param mixed $id
     * @return Tenant
     * @throws TenantNotFoundException
     */
    public function deactivate(mixed $id): Tenant
    {
        $tenant = $this->find($id);
        $tenant->deactivate();

        return $tenant;
    }

    /**
     * Get tenant by slug
     *
     * @param string $slug
     * @return Tenant
     * @throws TenantNotFoundException
     */
    public function getBySlug(string $slug): Tenant
    {
        $tenant = $this->model::where('slug', $slug)->first();

        if (!$tenant) {
            throw new TenantNotFoundException(
                "Tenant with slug '{$slug}' not found"
            );
        }

        return $tenant;
    }

    /**
     * Count total tenants
     *
     * @return int
     */
    public function count(): int
    {
        return $this->model::count();
    }

    /**
     * Count active tenants
     *
     * @return int
     */
    public function countActive(): int
    {
        return $this->model::where('is_active', true)->count();
    }
}
