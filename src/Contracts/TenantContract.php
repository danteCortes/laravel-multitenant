<?php

namespace DevCortes\LaravelMultitenant\Contracts;

/**
 * TenantContract
 * 
 * Contract that defines the methods that a Tenant Manager must implement.
 */
interface TenantContract
{
    /**
     * Create a new tenant
     *
     * @param array $data
     * @return mixed
     */
    public function create(array $data): mixed;

    /**
     * Get a tenant by ID
     *
     * @param mixed $id
     * @return mixed
     */
    public function find(mixed $id): mixed;

    /**
     * Get a tenant by identifier (slug/domain)
     *
     * @param string $identifier
     * @return mixed
     */
    public function findByIdentifier(string $identifier): mixed;

    /**
     * Get all tenants
     *
     * @return mixed
     */
    public function all(): mixed;

    /**
     * Update a tenant
     *
     * @param mixed $id
     * @param array $data
     * @return mixed
     */
    public function update(mixed $id, array $data): mixed;

    /**
     * Delete a tenant
     *
     * @param mixed $id
     * @return bool
     */
    public function delete(mixed $id): bool;
}
