# Installation Guide - Laravel Multitenant Package

This guide will help you install and use the Laravel Multitenant package in your Laravel projects.

## Prerequisites

- PHP 8.1 or higher
- Laravel 10.0 or higher
- Composer
- MySQL 5.7 or higher
- A local development environment (Herd, Valet, Docker, etc.)

## Installation Steps

### Option 1: Using Path Repository (For Local Development)

If you're testing the package locally before publishing to Packagist:

1. **Add the package to your Laravel project's `composer.json`:**

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "/path/to/laravel-multitenant",
            "options": {
                "symlink": true
            }
        }
    ],
    "require": {
        "devcortes/laravel-multitenant": "*"
    }
}
```

2. **Run Composer install:**

```bash
composer update
```

### Option 2: Publishing to Packagist (Production)

1. **Create a GitHub Repository:**
   - Go to https://github.com/new
   - Create a public repository named `laravel-multitenant`
   - Initialize it with your package code

2. **Push Your Code:**

```bash
cd laravel-multitenant
git init
git add .
git commit -m "Initial commit"
git remote add origin https://github.com/yourusername/laravel-multitenant.git
git branch -M main
git push -u origin main
```

3. **Register on Packagist:**
   - Go to https://packagist.org/
   - Click "Submit Package"
   - Enter your GitHub repository URL
   - Click "Check"
   - Click "Submit"

4. **Enable GitHub Hook:**
   - Go to your GitHub repository settings
   - Add webhook for https://packagist.org/api/github?username=yourpackagistusername

5. **Install in Your Projects:**

```bash
composer require yourusername/laravel-multitenant
```

## Post-Installation Setup

### Step 1: Publish Configuration

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-config"
```

This creates `config/multitenant.php` in your Laravel project.

### Step 2: Publish Migrations

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-migrations"
```

### Step 3: Run Migrations

```bash
php artisan migrate
```

This creates the `tenants` table in your central database.

### Step 4: Environment Configuration

Update your `.env` file:

```env
# Central Database (where tenant information is stored)
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=central
DB_USERNAME=root
DB_PASSWORD=

# Tenant Configuration
TENANT_DB_CONNECTION=mysql
TENANT_DB_PREFIX=tenant_
TENANT_IDENTIFICATION_METHOD=subdomain
TENANT_CACHE_ENABLED=true
TENANT_CACHE_TTL=3600
```

### Step 5: Register Middleware (Optional)

Add to `app/Http/Kernel.php` to automatically identify tenants:

```php
protected $middleware = [
    // ... other middleware
    \DevCortes\LaravelMultitenant\Middleware\IdentifyTenantMiddleware::class,
];
```

Or add to specific route groups:

```php
Route::middleware('identify.tenant')->group(function () {
    // Your routes
});
```

## Verifying Installation

Check that the package is properly installed:

```bash
# List available tenant commands
php artisan list | grep tenant

# You should see:
# tenant:activate
# tenant:create
# tenant:deactivate
# tenant:delete
# tenant:info
# tenant:list
# tenant:migrate
```

## Quick Test

Create your first tenant:

```bash
php artisan tenant:create "Test Company" --slug=test
```

You should see output like:

```
Creating tenant 'Test Company'...
✓ Tenant created successfully with ID: 1
Creating database 'tenant_test'...
✓ Database created successfully
Running migrations...
✓ Migrations completed

✅ Tenant 'Test Company' created successfully!
Tenant ID: 1
Slug: test
Database: tenant_test
```

## Next Steps

1. Read the [README.md](README.md) for comprehensive documentation
2. Check the [Examples](#examples) section for usage patterns
3. Explore the [Configuration](README.md#configuration) options
4. Review [Architecture](#architecture-overview) to understand the structure

## Troubleshooting

### Issue: Commands not showing up

**Solution:** Clear the command cache:

```bash
php artisan optimize:clear
```

### Issue: Database permission denied

**Solution:** Grant CREATE DATABASE permission:

```sql
GRANT CREATE on *.* to 'your_user'@'localhost';
```

### Issue: Migrations not found

**Solution:** Republish migrations:

```bash
php artisan vendor:publish --provider="DevCortes\LaravelMultitenant\Providers\MultitenantServiceProvider" --tag="laravel-multitenant-migrations" --force
```

### Issue: Middleware not working

**Solution:** Verify middleware is registered in Kernel.php and that your request matches the tenant structure.

## Support

For issues and support:
- Create an issue on GitHub
- Check the README.md
- Review the examples in the package

## Development

To contribute to this package:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Write tests
5. Submit a pull request

---

Happy multi-tenanting! 🚀
