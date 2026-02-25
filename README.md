# Laravel Multitenant

A simple and powerful Laravel package for building multi-tenant applications with MySQL support. This package provides an easy way to manage multiple tenants with separate databases, supporting simple installation, management, and scaling.

## Features

- 🏢 **Multi-tenant Support**: Create and manage multiple tenants with separate databases
- 🗄️ **Database Management**: Easy database creation, migration, and seeding
- 🔐 **Tenant Identification**: Multiple methods (subdomain, domain, header, query parameter, path)
- 🎯 **Simple Commands**: Artisan commands for tenant management
- 💾 **Caching Support**: Built-in tenant caching for better performance
- 🧹 **Clean Architecture**: Well-organized, maintainable code following SOLID principles
- 📝 **Well Documented**: Comprehensive documentation and examples
- 🔧 **Flexible Configuration**: Highly customizable configuration

## Requirements

- PHP 8.1 or higher
- Laravel 10.0 or higher
- MySQL 5.7 or higher

## Installation

### Step 1: Install via Composer

```bash
composer require devcortes/laravel-multitenant
```

### Step 2: Publish Configuration

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-config"
```

### Step 3: Publish Migrations

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-migrations"
```

### Step 4: Run Migrations

```bash
php artisan migrate
```

### Step 5: Add Middleware (Optional)

In your `app/Http/Kernel.php`, add the middleware to automatically identify tenants:

```php
protected $middleware = [
    // ...
    \DevCortes\LaravelMultitenant\Middleware\IdentifyTenantMiddleware::class,
];
```

Or add it to specific route groups:

```php
Route::middleware(['web', 'identify.tenant'])->group(function () {
    // Your routes here
});
```

## Quick Start

### Creating a Tenant

```bash
php artisan tenant:create "Acme Corporation" --slug=acme --domain=acme.example.com
```

Options:
- `--slug`: The slug for the tenant (optional, auto-generated from name)
- `--domain`: Custom domain for the tenant (optional)
- `--seed`: Run seeders after creating the database

### Listing Tenants

```bash
# List all tenants
php artisan tenant:list

# List only active tenants
php artisan tenant:list --active

# List only inactive tenants
php artisan tenant:list --inactive
```

### Viewing Tenant Information

```bash
php artisan tenant:info --id=1
# or
php artisan tenant:info --slug=acme
```

### Activating/Deactivating Tenants

```bash
# Activate a tenant
php artisan tenant:activate --id=1
php artisan tenant:activate --slug=acme

# Deactivate a tenant
php artisan tenant:deactivate --id=1
php artisan tenant:deactivate --slug=acme
```

### Running Migrations for Tenants

```bash
# Migrate a specific tenant
php artisan tenant:migrate --id=1

# Migrate a specific tenant by slug
php artisan tenant:migrate --slug=acme

# Migrate all active tenants
php artisan tenant:migrate --all

# Migrate and run seeders
php artisan tenant:migrate --all --seed
```

### Deleting a Tenant

```bash
# Delete a tenant with database
php artisan tenant:delete --id=1

# Delete only the tenant record, keep database
php artisan tenant:delete --id=1 --keep-db

# Force delete without confirmation
php artisan tenant:delete --id=1 --force
```

## Configuration

After publishing the configuration file, you can customize the settings in `config/multitenant.php`:

### Database Configuration

```php
'database' => [
    'connection' => env('TENANT_DB_CONNECTION', 'mysql'),
    'prefix' => env('TENANT_DB_PREFIX', 'tenant_'),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
],
```

### Tenant Identification Method

```php
'identification' => [
    'method' => env('TENANT_IDENTIFICATION_METHOD', 'subdomain'),
    // Options: 'subdomain', 'domain', 'header', 'path', 'query'
    'header_name' => env('TENANT_HEADER_NAME', 'X-Tenant-ID'),
    'query_parameter' => env('TENANT_QUERY_PARAMETER', 'tenant'),
],
```

### Central Database

```php
'central_database' => [
    'connection' => env('CENTRAL_DB_CONNECTION', 'mysql'),
    'host' => env('DB_HOST', 'localhost'),
    'port' => env('DB_PORT', 3306),
    'database' => env('DB_DATABASE', 'central'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
],
```

### Caching

```php
'cache' => [
    'enabled' => env('TENANT_CACHE_ENABLED', true),
    'ttl' => env('TENANT_CACHE_TTL', 3600),
    'prefix' => 'multitenant_',
],
```

## Usage in Your Application

### Getting the Current Tenant

Using helper functions:

```php
// Get current tenant
$tenant = tenant();

// Get current tenant ID
$tenantId = tenant_id();

// Get current tenant slug
$slug = tenant_slug();

// Get current tenant database name
$database = tenant_database();
```

Using the static helper class:

```php
use DevCortes\LaravelMultitenant\Helpers\MultitenantHelper;

$currentTenant = MultitenantHelper::getCurrentTenant();
$tenantId = MultitenantHelper::getCurrentTenantId();
```

### Using the Tenant Service

```php
use DevCortes\LaravelMultitenant\Services\TenantService;

$tenantService = app(TenantService::class);

// Create a tenant
$tenant = $tenantService->create([
    'name' => 'New Company',
    'slug' => 'new-company',
    'domain' => 'newcompany.example.com',
]);

// Find a tenant
$tenant = $tenantService->find(1);
$tenant = $tenantService->getBySlug('acme');

// Get all tenants
$tenants = $tenantService->all();
$activeTenants = $tenantService->getAllActive();

// Update a tenant
$tenant = $tenantService->update(1, [
    'name' => 'Updated Company',
]);

// Delete a tenant
$tenantService->delete(1);

// Activate/Deactivate
$tenantService->activate(1);
$tenantService->deactivate(1);
```

### Using the Database Manager Service

```php
use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;

$dbManager = app(DatabaseManagerService::class);

// Create database
$dbManager->createDatabase('tenant_acme');

// Check if database exists
if ($dbManager->databaseExists('tenant_acme')) {
    // Database exists
}

// Run migrations
$dbManager->migrateDatabase('tenant_acme');

// Seed database
$dbManager->seedDatabase('tenant_acme', 'DatabaseSeeder');

// Get database statistics
$stats = $dbManager->getDatabaseStats('tenant_acme');
// Returns: ['table_count' => 10, 'size_mb' => 2.5]

// Drop database
$dbManager->dropDatabase('tenant_acme');
```

## Middleware Configuration

The package includes a middleware for automatic tenant identification. Configure it in your `.env`:

```env
# Tenant identification method: subdomain, domain, header, query, path
TENANT_IDENTIFICATION_METHOD=subdomain

# HTTP header for tenant identification
TENANT_HEADER_NAME=X-Tenant-ID

# Query parameter for tenant identification
TENANT_QUERY_PARAMETER=tenant

# Cache configuration
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=3600
```

## Architecture Overview

The package follows Clean Architecture and SOLID principles:

### Layers

1. **Commands Layer**: Artisan commands for CLI operations
2. **Services Layer**: Business logic for tenant and database management
3. **Models Layer**: Database models representing tenants
4. **Middleware Layer**: Request handling and tenant identification
5. **Contracts Layer**: Interfaces defining service contracts

### Folder Structure

```
src/
├── Commands/              # Artisan commands
├── Models/               # Eloquent models
├── Services/             # Business logic services
├── Middleware/           # HTTP middleware
├── Helpers/              # Helper functions
├── Contracts/            # Interfaces/contracts
├── Exceptions/           # Custom exceptions
├── Config/               # Configuration files
├── Migrations/           # Database migrations
└── Providers/            # Service providers
```

## Examples

### Example 1: Creating a Multi-Tenant API

```php
// routes/api.php
Route::middleware('identify.tenant')->group(function () {
    Route::apiResource('users', UserController::class);
    Route::get('current-tenant', function () {
        return response()->json(tenant());
    });
});

// app/Http/Controllers/UserController.php
class UserController extends Controller
{
    public function index()
    {
        // Automatically returns users for current tenant
        return User::where('tenant_id', tenant_id())->get();
    }

    public function store(Request $request)
    {
        return User::create([
            'tenant_id' => tenant_id(),
            'name' => $request->name,
            'email' => $request->email,
        ]);
    }
}
```

### Example 2: Setting up Tenant-Aware Models

```php
// app/Models/Post.php
class Post extends Model
{
    protected $fillable = ['tenant_id', 'title', 'content'];

    public function scopeCurrentTenant($query)
    {
        return $query->where('tenant_id', tenant_id());
    }
}

// Usage
$posts = Post::currentTenant()->get();
```

### Example 3: Querying Specific Tenant Database

```php
// Switch database connection
DB::connection('tenant_' . tenant_slug())->table('users')->get();

// Or use the helper
$databaseName = tenant_database();
$users = DB::connection($databaseName)->table('users')->get();
```

## Advanced Features

### Caching Tenants

Tenants are automatically cached with a configurable TTL:

```php
// Cache is enabled by default
$tenant = tenant(1); // First call hits database, subsequent calls use cache

// Clear cache
MultitenantHelper::clearTenantCache(1); // Clear specific tenant cache
MultitenantHelper::clearTenantCache(); // Clear all cache
```

### Tenant Metadata

Store custom data in tenant metadata:

```php
$tenant = tenant();

// Set metadata
$tenant->setMetadata([
    'subscription_tier' => 'premium',
    'max_users' => 100,
]);

// Get metadata
$tier = $tenant->getMetadata('subscription_tier');
$maxUsers = $tenant->getMetadata('max_users', 50);
```

## Troubleshooting

### Issue: Tenant not being identified

Check your middleware is registered and the identification method matches your setup:

```php
// Verify in config/multitenant.php
'identification' => [
    'method' => 'subdomain', // Check this is correct
],

// Test manually
dd(app(\DevCortes\LaravelMultitenant\Helpers\MultitenantHelper::class)->getCurrentTenant());
```

### Issue: Database creation fails

Ensure your database user has permissions to CREATE DATABASE:

```sql
GRANT CREATE on *.* to 'user'@'localhost';
```

### Issue: Migrations not running

Ensure migrations are published and run:

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-migrations"
php artisan migrate
```

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

This package is open-source software licensed under the MIT license.

## Support

For support, please open an issue on GitHub or contact dev@example.com.

## Changelog

### Version 1.0.0
- Initial release
- Basic tenant management
- Database management commands
- Tenant identification middleware
- Comprehensive documentation

---

**Created with ❤️ for Laravel developers**
