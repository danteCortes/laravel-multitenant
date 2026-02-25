# Quick Start Guide

Get up and running with Laravel Multitenant in 5 minutes! 🚀

## 1. Install the Package

```bash
composer require devcortes/laravel-multitenant
```

## 2. Publish Configuration & Migrations

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-config"
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-migrations"
php artisan migrate
```

## 3. Create Your First Tenant

```bash
php artisan tenant:create "Your Company" --slug=yourcompany --domain=yourcompany.example.com
```

That's it! 🎉

## Common Commands

### List all tenants
```bash
php artisan tenant:list
```

### Get tenant info
```bash
php artisan tenant:info --slug=yourcompany
```

### Run migrations for all tenants
```bash
php artisan tenant:migrate --all
```

### Activate/Deactivate tenant
```bash
php artisan tenant:activate --slug=yourcompany
php artisan tenant:deactivate --slug=yourcompany
```

### Delete a tenant
```bash
php artisan tenant:delete --slug=yourcompany
```

## Use in Your Code

### Get current tenant
```php
$tenant = tenant();
$tenantId = tenant_id();
$tenantSlug = tenant_slug();
$tenantDatabase = tenant_database();
```

### Using the service
```php
$tenantService = app(\DevCortes\LaravelMultitenant\Services\TenantService::class);

// Create tenant programmatically
$tenant = $tenantService->create([
    'name' => 'New Company',
    'slug' => 'new-company',
]);

// Get tenant
$tenant = $tenantService->find(1);
$tenant = $tenantService->getBySlug('new-company');

// Update tenant
$tenantService->update(1, ['name' => 'Updated Name']);

// Delete tenant
$tenantService->delete(1);
```

## Configuration

Edit `.env`:

```env
# Tenant identification method: subdomain, domain, header, query, path
TENANT_IDENTIFICATION_METHOD=subdomain

# Database prefix for tenant databases
TENANT_DB_PREFIX=tenant_

# Cache configuration
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=3600
```

## Use Middleware (Optional)

Add to `app/Http/Kernel.php`:

```php
protected $middleware = [
    // ... other middleware
    \DevCortes\LaravelMultitenant\Middleware\IdentifyTenantMiddleware::class,
];
```

This automatically sets the current tenant based on your configuration.

## Create Tenant-Aware Models

```php
// Your model
class User extends Model
{
    protected $fillable = ['tenant_id', 'name', 'email'];

    public function scopeCurrentTenant($query)
    {
        return $query->where('tenant_id', tenant_id());
    }
}

// Use in your controller
$users = User::currentTenant()->get();
```

## Next Steps

- Read [README.md](README.md) for comprehensive documentation
- Check [INSTALLATION.md](INSTALLATION.md) for detailed setup
- See [ADVANCED.md](ADVANCED.md) for advanced patterns
- Review [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) to understand the architecture

---

**Questions?** See the [README.md](README.md) for more help! 💪
