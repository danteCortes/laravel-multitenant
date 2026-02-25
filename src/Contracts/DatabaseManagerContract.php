<?php

namespace DevCortes\LaravelMultitenant\Contracts;

/**
 * DatabaseManagerContract
 * 
 * Contract that defines the methods for database management in multi-tenant systems.
 */
interface DatabaseManagerContract
{
    /**
     * Create a database for a tenant
     *
     * @param string $databaseName
     * @return bool
     */
    public function createDatabase(string $databaseName): bool;

    /**
     * Drop a database for a tenant
     *
     * @param string $databaseName
     * @return bool
     */
    public function dropDatabase(string $databaseName): bool;

    /**
     * Run migrations for a specific tenant
     *
     * @param string $databaseName
     * @return void
     */
    public function migrateDatabase(string $databaseName): void;

    /**
     * Check if database exists
     *
     * @param string $databaseName
     * @return bool
     */
    public function databaseExists(string $databaseName): bool;

    /**
     * Seed a database for a tenant
     *
     * @param string $databaseName
     * @param string|null $seeder
     * @return void
     */
    public function seedDatabase(string $databaseName, ?string $seeder = null): void;
}
