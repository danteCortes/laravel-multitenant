<?php

namespace DevCortes\LaravelMultitenant\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use DevCortes\LaravelMultitenant\Contracts\DatabaseManagerContract;
use DevCortes\LaravelMultitenant\Exceptions\DatabaseCreationException;

/**
 * DatabaseManagerService
 * 
 * Service layer for managing tenant databases.
 * Implements the DatabaseManagerContract to provide a standardized interface.
 * 
 * This service handles:
 * - Creating tenant databases
 * - Dropping tenant databases
 * - Running migrations for tenants
 * - Seeding tenant databases
 * - Checking database existence
 */
class DatabaseManagerService implements DatabaseManagerContract
{
    /**
     * The root database connection for administrative tasks
     *
     * @var string
     */
    protected string $rootConnection = 'mysql';

    /**
     * Create a new database for a tenant
     *
     * @param string $databaseName
     * @return bool
     * @throws DatabaseCreationException
     */
    public function createDatabase(string $databaseName): bool
    {
        try {
            // Check if database already exists
            if ($this->databaseExists($databaseName)) {
                throw new DatabaseCreationException(
                    "Database '{$databaseName}' already exists"
                );
            }

            // Create the database
            $charset = config('multitenant.database.charset', 'utf8mb4');
            $collation = config('multitenant.database.collation', 'utf8mb4_unicode_ci');

            DB::statement(
                "CREATE DATABASE `{$databaseName}` CHARACTER SET {$charset} COLLATE {$collation}"
            );

            return true;
        } catch (\Exception $e) {
            throw new DatabaseCreationException(
                "Failed to create database '{$databaseName}': {$e->getMessage()}"
            );
        }
    }

    /**
     * Drop a database for a tenant
     *
     * @param string $databaseName
     * @return bool
     * @throws DatabaseCreationException
     */
    public function dropDatabase(string $databaseName): bool
    {
        try {
            if (!$this->databaseExists($databaseName)) {
                throw new DatabaseCreationException(
                    "Database '{$databaseName}' does not exist"
                );
            }

            DB::statement("DROP DATABASE IF EXISTS `{$databaseName}`");

            return true;
        } catch (\Exception $e) {
            throw new DatabaseCreationException(
                "Failed to drop database '{$databaseName}': {$e->getMessage()}"
            );
        }
    }

    /**
     * Run migrations for a specific tenant database
     *
     * @param string $databaseName
     * @return void
     */
    public function migrateDatabase(string $databaseName): void
    {
        try {
            // Set the database temporarily for migrations
            $originalConnection = config('database.default');
            config(['database.default' => 'tenant']);
            
            // Update the tenant connection to point to the specific database
            config([
                "database.connections.tenant.database" => $databaseName,
            ]);

            // Run migrations
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true,
            ]);

            // Restore original configuration
            config(['database.default' => $originalConnection]);
        } catch (\Exception $e) {
            throw new DatabaseCreationException(
                "Failed to migrate database '{$databaseName}': {$e->getMessage()}"
            );
        }
    }

    /**
     * Check if a database exists
     *
     * @param string $databaseName
     * @return bool
     */
    public function databaseExists(string $databaseName): bool
    {
        try {
            $databases = DB::select('SHOW DATABASES');
            
            foreach ($databases as $database) {
                // Get database name from different database systems
                $dbName = $database->Database ?? $database->datname ?? null;
                
                if ($dbName === $databaseName) {
                    return true;
                }
            }

            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Seed a database for a tenant
     *
     * @param string $databaseName
     * @param string|null $seeder
     * @return void
     */
    public function seedDatabase(string $databaseName, ?string $seeder = null): void
    {
        try {
            // Set the database temporarily for seeding
            $originalConnection = config('database.default');
            config(['database.default' => 'tenant']);
            
            // Update the tenant connection to point to the specific database
            config([
                "database.connections.tenant.database" => $databaseName,
            ]);

            // Run seeders
            $command = [
                '--database' => 'tenant',
                '--force' => true,
            ];

            if ($seeder) {
                $command['--class'] = $seeder;
            }

            Artisan::call('db:seed', $command);

            // Restore original configuration
            config(['database.default' => $originalConnection]);
        } catch (\Exception $e) {
            throw new DatabaseCreationException(
                "Failed to seed database '{$databaseName}': {$e->getMessage()}"
            );
        }
    }

    /**
     * Get database statistics
     *
     * @param string $databaseName
     * @return array
     */
    public function getDatabaseStats(string $databaseName): array
    {
        try {
            $stats = DB::select("
                SELECT 
                    table_schema,
                    COUNT(*) as table_count,
                    ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
                FROM information_schema.TABLES
                WHERE table_schema = ?
                GROUP BY table_schema
            ", [$databaseName]);

            if (empty($stats)) {
                return [
                    'table_count' => 0,
                    'size_mb' => 0,
                ];
            }

            return [
                'table_count' => $stats[0]->table_count ?? 0,
                'size_mb' => $stats[0]->size_mb ?? 0,
            ];
        } catch (\Exception $e) {
            return [
                'error' => $e->getMessage(),
            ];
        }
    }
}
