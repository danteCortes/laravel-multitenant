<?php

/**
 * Laravel Multitenant Configuration
 * 
 * This configuration file defines the settings for the multitenant package.
 * You can publish this file by running:
 * php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider"
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Database Configuration
    |--------------------------------------------------------------------------
    |
    | Define how the tenant databases should be created and managed.
    | Supports MySQL, PostgreSQL, SQLite, etc.
    |
    */
    'database' => [
        'connection' => env('TENANT_DB_CONNECTION', 'mysql'),
        'prefix' => env('TENANT_DB_PREFIX', 'tenant_'),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenant Model
    |--------------------------------------------------------------------------
    |
    | Define the model class to use for tenants.
    |
    */
    'tenant_model' => env('TENANT_MODEL', 'App\\Models\\Tenant'),

    /*
    |--------------------------------------------------------------------------
    | Tenant Identification
    |--------------------------------------------------------------------------
    |
    | Define how tenants are identified in requests:
    | - 'subdomain': Identify by subdomain (e.g., tenant1.example.com)
    | - 'domain': Identify by domain
    | - 'header': Identify by HTTP header
    | - 'path': Identify by URL path
    | - 'query': Identify by query parameter
    |
    */
    'identification' => [
        'method' => env('TENANT_IDENTIFICATION_METHOD', 'subdomain'),
        'header_name' => env('TENANT_HEADER_NAME', 'X-Tenant-ID'),
        'query_parameter' => env('TENANT_QUERY_PARAMETER', 'tenant'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Central Database
    |--------------------------------------------------------------------------
    |
    | Define the central database that stores tenant information.
    |
    */
    'central_database' => [
        'connection' => env('CENTRAL_DB_CONNECTION', 'mysql'),
        'host' => env('DB_HOST', 'localhost'),
        'port' => env('DB_PORT', 3306),
        'database' => env('DB_DATABASE', 'central'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Cache tenant information for better performance.
    |
    */
    'cache' => [
        'enabled' => env('TENANT_CACHE_ENABLED', true),
        'ttl' => env('TENANT_CACHE_TTL', 3600),
        'prefix' => 'multitenant_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Configuration
    |--------------------------------------------------------------------------
    |
    | Configure how migrations are handled for tenants.
    |
    */
    'migrations' => [
        'directory' => 'database/migrations',
        'namespace' => 'Database\\Migrations',
    ],
];
