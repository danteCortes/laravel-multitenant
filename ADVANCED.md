# Advanced Usage Guide - Laravel Multitenant

This guide covers advanced usage patterns and customization options.

## Table of Contents

1. [Custom Tenant Models](#custom-tenant-models)
2. [Advanced Service Usage](#advanced-service-usage)
3. [Database Connection Management](#database-connection-management)
4. [Multi-Database Strategy](#multi-database-strategy)
5. [Performance Optimization](#performance-optimization)
6. [Custom Commands](#custom-commands)
7. [Webhook Integration](#webhook-integration)
8. [Monitoring and Analytics](#monitoring-and-analytics)

## Custom Tenant Models

### Extending the Default Model

```php
// app/Models/Tenant.php
namespace App\Models;

use DevCortes\LaravelMultitenant\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    protected $fillable = [
        'name',
        'slug',
        'domain',
        'database_name',
        'is_active',
        'metadata',
        'subscription_plan',
        'max_users',
        'storage_limit',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'metadata' => 'array',
        'max_users' => 'integer',
        'storage_limit' => 'integer',
    ];

    // Relationships
    public function users()
    {
        return $this->hasMany(TenantUser::class);
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class);
    }

    // Scopes
    public function scopePremium($query)
    {
        return $query->where('subscription_plan', 'premium');
    }

    public function scopeExpiring($query)
    {
        return $query->whereHas('subscription', function ($q) {
            $q->where('expires_at', '<', now()->addDays(7));
        });
    }

    // Methods
    public function isPremium(): bool
    {
        return $this->subscription_plan === 'premium';
    }

    public function getRemainingUsers(): int
    {
        return $this->max_users - $this->users()->count();
    }

    public function getRemainingStorage(): float
    {
        $used = Storage::disk($this->getDiskName())->size();
        return $this->storage_limit - $used;
    }

    public function getDiskName(): string
    {
        return 'tenant_' . $this->slug;
    }
}
```

Update configuration:
```php
// config/multitenant.php
'tenant_model' => 'App\Models\Tenant',
```

## Advanced Service Usage

### Extended Tenant Service

```php
// app/Services/AdvancedTenantService.php
namespace App\Services;

use DevCortes\LaravelMultitenant\Services\TenantService;
use DevCortes\LaravelMultitenant\Models\Tenant;

class AdvancedTenantService extends TenantService
{
    /**
     * Create a premium tenant with defaults
     *
     * @param array $data
     * @return Tenant
     */
    public function createPremiumTenant(array $data): Tenant
    {
        $data = array_merge($data, [
            'subscription_plan' => 'premium',
            'max_users' => 100,
            'storage_limit' => 1024 * 1024 * 1024, // 1GB
        ]);

        $tenant = $this->create($data);

        // Create subscription
        Subscription::create([
            'tenant_id' => $tenant->id,
            'plan' => 'premium',
            'expires_at' => now()->addYear(),
        ]);

        // Send welcome email
        Mail::queue(new TenantWelcomeEmail($tenant));

        return $tenant;
    }

    /**
     * Get tenants by subscription status
     *
     * @param string $status
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getBySubscriptionStatus(string $status)
    {
        return $this->model::whereHas('subscription', function ($query) use ($status) {
            $query->where('status', $status);
        })->get();
    }

    /**
     * Archive old tenants
     *
     * @return int
     */
    public function archiveOldTenants(): int
    {
        return $this->model::where('is_active', false)
            ->where('updated_at', '<', now()->subMonths(6))
            ->update(['archived_at' => now()]);
    }
}
```

Register in service provider:
```php
$this->app->bind(TenantService::class, AdvancedTenantService::class);
```

### Advanced Database Management

```php
// app/Services/AdvancedDatabaseManager.php
namespace App\Services;

use DevCortes\LaravelMultitenant\Services\DatabaseManagerService;
use Illuminate\Support\Facades\Storage;

class AdvancedDatabaseManager extends DatabaseManagerService
{
    /**
     * Backup a tenant database
     *
     * @param string $databaseName
     * @return string Path to backup
     */
    public function backupDatabase(string $databaseName): string
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        $backupFile = "backups/{$databaseName}_{$timestamp}.sql";

        exec(sprintf(
            'mysqldump -h %s -u %s -p%s %s > %s',
            config('database.connections.mysql.host'),
            config('database.connections.mysql.username'),
            config('database.connections.mysql.password'),
            $databaseName,
            storage_path($backupFile)
        ));

        // Store backup
        Storage::disk('s3')->putFileAs(
            'backups',
            new File(storage_path($backupFile)),
            basename($backupFile)
        );

        return $backupFile;
    }

    /**
     * Restore database from backup
     *
     * @param string $databaseName
     * @param string $backupFile
     * @return bool
     */
    public function restoreDatabase(string $databaseName, string $backupFile): bool
    {
        exec(sprintf(
            'mysql -h %s -u %s -p%s %s < %s',
            config('database.connections.mysql.host'),
            config('database.connections.mysql.username'),
            config('database.connections.mysql.password'),
            $databaseName,
            storage_path($backupFile)
        ));

        return true;
    }

    /**
     * Run database optimization
     *
     * @param string $databaseName
     * @return void
     */
    public function optimizeDatabase(string $databaseName): void
    {
        $tables = DB::select("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?", [$databaseName]);

        foreach ($tables as $table) {
            DB::statement("OPTIMIZE TABLE `{$table->TABLE_NAME}`");
        }
    }
}
```

## Database Connection Management

### Dynamic Connection Configuration

```php
// In your service or controller
use Illuminate\Support\Facades\DB;

class TenantAwareRepository
{
    /**
     * Get connection for current tenant
     *
     * @return \Illuminate\Database\Connection
     */
    protected function getTenantConnection()
    {
        $tenantDb = tenant_database();
        
        return DB::connection('tenant')
            ->setDatabaseName($tenantDb);
    }

    /**
     * Get data for current tenant
     *
     * @return \Illuminate\Support\Collection
     */
    public function getData()
    {
        return $this->getTenantConnection()
            ->table('your_table')
            ->get();
    }

    /**
     * Create data for current tenant
     *
     * @param array $data
     * @return mixed
     */
    public function create(array $data)
    {
        return $this->getTenantConnection()
            ->table('your_table')
            ->insertGetId($data);
    }
}
```

Configure in `config/database.php`:

```php
'connections' => [
    // ... existing connections ...
    
    'tenant' => [
        'driver' => 'mysql',
        'host' => env('DB_HOST', 'localhost'),
        'port' => env('DB_PORT', 3306),
        'database' => env('TENANT_DB_NAME', 'tenant_default'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ],
],
```

## Multi-Database Strategy

### Using Multiple Databases

```php
// Shared/Central Database (tenants table)
'central' => [
    'driver' => 'mysql',
    'host' => env('CENTRAL_DB_HOST'),
    'database' => env('CENTRAL_DB_NAME', 'central'),
],

// Tenant Specific Databases
'tenant' => [
    'driver' => 'mysql',
    'host' => env('TENANT_DB_HOST'),
    'database' => env('TENANT_DB_NAME'),
],

// Analytics Database
'analytics' => [
    'driver' => 'mysql',
    'host' => env('ANALYTICS_DB_HOST'),
    'database' => env('ANALYTICS_DB_NAME'),
],
```

### Querying Multiple Databases

```php
// Central database query
$tenant = DB::connection('central')->table('tenants')->find(1);

// Tenant specific query
$users = DB::connection('tenant')->table('users')->get();

// Analytics query
$stats = DB::connection('analytics')->table('tenant_stats')
    ->where('tenant_id', tenant_id())
    ->first();
```

## Performance Optimization

### Caching Strategy

```php
// app/Providers/TenantCacheProvider.php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use DevCortes\LaravelMultitenant\Helpers\MultitenantHelper;

class TenantCacheProvider extends ServiceProvider
{
    public function boot()
    {
        // Cache current tenant for the request
        if ($this->app->runningInConsole() === false) {
            $this->cacheCurrentTenant();
        }
    }

    protected function cacheCurrentTenant()
    {
        $identifier = $this->getTenantIdentifier();
        
        if ($identifier) {
            $tenant = cache()->remember(
                'tenant_' . $identifier,
                config('multitenant.cache.ttl'),
                function () use ($identifier) {
                    return Tenant::where('slug', $identifier)
                        ->orWhere('domain', $identifier)
                        ->firstOrFail();
                }
            );

            MultitenantHelper::setCurrentTenant($tenant);
        }
    }

    protected function getTenantIdentifier()
    {
        $method = config('multitenant.identification.method');

        return match ($method) {
            'subdomain' => $this->getSubdomain(),
            'domain' => request()->getHost(),
            'header' => request()->header(config('multitenant.identification.header_name')),
            'query' => request()->query(config('multitenant.identification.query_parameter')),
            default => null,
        };
    }

    protected function getSubdomain(): ?string
    {
        $host = request()->getHost();
        $parts = explode('.', $host);
        
        return count($parts) > 2 ? $parts[0] : null;
    }
}
```

### Query Optimization

```php
// Use eager loading to avoid N+1 queries
$tenants = Tenant::with('users', 'subscription')
    ->where('is_active', true)
    ->get();

// Use select to load only needed columns
$tenants = Tenant::select('id', 'name', 'slug', 'subscription_plan')
    ->get();

// Use pagination for large datasets
$tenants = Tenant::paginate(15);
```

## Custom Commands

### Create a Custom Tenant Command

```php
// app/Console/Commands/CreatePremiumTenant.php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AdvancedTenantService;
use App\Services\AdvancedDatabaseManager;

class CreatePremiumTenant extends Command
{
    protected $signature = 'tenant:create-premium {name} {--domain=}';
    protected $description = 'Create a premium tenant with all features';

    protected $tenantService;
    protected $dbManager;

    public function __construct(AdvancedTenantService $tenantService, AdvancedDatabaseManager $dbManager)
    {
        parent::__construct();
        $this->tenantService = $tenantService;
        $this->dbManager = $dbManager;
    }

    public function handle()
    {
        $name = $this->argument('name');
        $domain = $this->option('domain');

        $this->info("Creating premium tenant: {$name}");

        try {
            // Create tenant
            $tenant = $this->tenantService->createPremiumTenant([
                'name' => $name,
                'domain' => $domain,
            ]);

            // Create database
            $this->dbManager->createDatabase($tenant->getDatabaseName());
            $this->dbManager->migrateDatabase($tenant->getDatabaseName());

            // Backup initial state
            $this->dbManager->backupDatabase($tenant->getDatabaseName());

            $this->info("✅ Premium tenant created: {$tenant->slug}");
        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");
            return 1;
        }

        return 0;
    }
}
```

## Webhook Integration

### Tenant Lifecycle Webhooks

```php
// app/Observers/TenantObserver.php
namespace App\Observers;

use App\Models\Tenant;
use App\Events\TenantCreated;
use App\Events\TenantDeleted;

class TenantObserver
{
    public function created(Tenant $tenant)
    {
        event(new TenantCreated($tenant));
        
        // Send webhook
        dispatch(new SendTenantWebhook(
            'tenant.created',
            $tenant->toArray()
        ));
    }

    public function deleted(Tenant $tenant)
    {
        event(new TenantDeleted($tenant));
        
        dispatch(new SendTenantWebhook(
            'tenant.deleted',
            $tenant->toArray()
        ));
    }

    public function updated(Tenant $tenant)
    {
        dispatch(new SendTenantWebhook(
            'tenant.updated',
            $tenant->toArray()
        ));
    }
}
```

Register observer:
```php
// app/Providers/AppServiceProvider.php
use App\Models\Tenant;
use App\Observers\TenantObserver;

public function boot()
{
    Tenant::observe(TenantObserver::class);
}
```

## Monitoring and Analytics

### Track Tenant Usage

```php
// app/Services/TenantAnalyticsService.php
namespace App\Services;

use App\Models\Tenant;

class TenantAnalyticsService
{
    /**
     * Get tenant usage statistics
     *
     * @param int $tenantId
     * @return array
     */
    public function getUsageStats(int $tenantId): array
    {
        $tenant = Tenant::findOrFail($tenantId);
        $dbName = $tenant->getDatabaseName();

        return [
            'tenant_id' => $tenantId,
            'users_count' => DB::connection($dbName)->table('users')->count(),
            'database_size' => $this->getDatabaseSize($dbName),
            'last_activity' => DB::connection($dbName)->table('activity_logs')->latest()->first()?->created_at,
        ];
    }

    /**
     * Get database size in MB
     *
     * @param string $databaseName
     * @return float
     */
    protected function getDatabaseSize(string $databaseName): float
    {
        $result = DB::select(
            "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size_mb
             FROM information_schema.TABLES
             WHERE table_schema = ?",
            [$databaseName]
        );

        return $result[0]->size_mb ?? 0;
    }

    /**
     * Log tenant action
     *
     * @param int $tenantId
     * @param string $action
     * @param array $data
     * @return void
     */
    public function logAction(int $tenantId, string $action, array $data = []): void
    {
        DB::table('tenant_analytics')->insert([
            'tenant_id' => $tenantId,
            'action' => $action,
            'data' => json_encode($data),
            'created_at' => now(),
        ]);
    }
}
```

---

These advanced patterns help you build scalable, maintainable multi-tenant applications! 🚀
