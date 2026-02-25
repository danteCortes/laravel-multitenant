# Project Structure

This document explains the structure of the Laravel Multitenant package.

## Directory Structure

```
laravel-multitenant/
├── src/                           # Source code
│   ├── Commands/                  # Artisan commands
│   │   ├── CreateTenantCommand.php
│   │   ├── ListTenantsCommand.php
│   │   ├── DeleteTenantCommand.php
│   │   ├── ActivateTenantCommand.php
│   │   ├── DeactivateTenantCommand.php
│   │   ├── MigrateTenantCommand.php
│   │   └── TenantInfoCommand.php
│   │
│   ├── Contracts/                 # Interfaces (abstraction layer)
│   │   ├── TenantContract.php
│   │   └── DatabaseManagerContract.php
│   │
│   ├── Exceptions/                # Custom exceptions
│   │   ├── TenantNotFoundException.php
│   │   ├── TenantCreationException.php
│   │   └── DatabaseCreationException.php
│   │
│   ├── Helpers/                   # Helper functions
│   │   └── MultitenantHelper.php
│   │
│   ├── Middleware/                # HTTP middleware
│   │   └── IdentifyTenantMiddleware.php
│   │
│   ├── Models/                    # Eloquent models
│   │   └── Tenant.php
│   │
│   ├── Services/                  # Business logic
│   │   ├── TenantService.php
│   │   └── DatabaseManagerService.php
│   │
│   ├── Migrations/                # Database migrations
│   │   └── 2024_01_01_000000_create_tenants_table.php
│   │
│   ├── Config/                    # Configuration files
│   │   └── multitenant.php
│   │
│   └── Providers/                 # Service providers
│       └── MultitenantServiceProvider.php
│
├── database/
│   └── migrations/                # User-published migrations
│
├── stubs/                         # Code generation templates
│   ├── migration.stub
│   ├── model.stub
│   ├── seeder.stub
│   └── README.md
│
├── tests/                         # Unit tests
│   ├── Unit/
│   └── Feature/
│
├── .gitignore                     # Git ignore rules
├── .env.example                   # Example environment file
├── composer.json                  # Composer configuration
├── LICENSE                        # MIT License
├── README.md                      # Main documentation
├── INSTALLATION.md                # Installation guide
├── CHANGELOG.md                   # Version history
└── PROJECT_STRUCTURE.md           # This file
```

## Architecture Layers

### 1. Commands Layer (`src/Commands/`)

Artisan commands that provide CLI functionality. These are the entry points for users to interact with the package.

**Responsibilities:**
- Parse command arguments and options
- Call appropriate services
- Display user-friendly output
- Handle errors gracefully

**Key Commands:**
- `CreateTenantCommand` - Create new tenants
- `ListTenantsCommand` - View all tenants
- `DeleteTenantCommand` - Remove tenants
- `MigrateTenantCommand` - Run migrations
- `ActivateTenantCommand` / `DeactivateTenantCommand` - Manage status

### 2. Contracts Layer (`src/Contracts/`)

Interfaces that define service contracts. Used for dependency injection and loose coupling.

**Key Interfaces:**
- `TenantContract` - Defines tenant management interface
- `DatabaseManagerContract` - Defines database operations interface

### 3. Services Layer (`src/Services/`)

The business logic of the application. Contains core functionality for managing tenants and databases.

**Key Services:**
- `TenantService` - CRUD operations for tenants
- `DatabaseManagerService` - Database operations

**Why Separate?**
- Reusable logic for commands, controllers, and other parts
- Easy to test
- Single Responsibility Principle

### 4. Models Layer (`src/Models/`)

Eloquent ORM models representing database entities.

**Key Models:**
- `Tenant` - Represents a tenant in the system

**Features:**
- Query scopes for common filters
- Helper methods for tenant operations
- Relationships and metadata handling

### 5. Middleware Layer (`src/Middleware/`)

HTTP middleware for request processing and tenant identification.

**Key Middleware:**
- `IdentifyTenantMiddleware` - Auto-detects current tenant from request

**Identification Methods:**
- Subdomain (default)
- Domain
- Header
- Query parameter
- URL path

### 6. Helpers Layer (`src/Helpers/`)

Global helper functions and static utility classes.

**Features:**
- Global `tenant()` function
- Helper functions (`tenant_id()`, `tenant_slug()`, etc.)
- Caching utilities
- Validation helpers

### 7. Exception Layer (`src/Exceptions/`)

Custom exception classes for better error handling.

**Custom Exceptions:**
- `TenantNotFoundException`
- `TenantCreationException`
- `DatabaseCreationException`

### 8. Configuration Layer (`src/Config/`)

Configuration options for the package.

**Configuration Keys:**
- Database settings
- Tenant identification method
- Cache settings
- Migration paths

## Data Flow

### Creating a Tenant

```
Command → TenantService → DatabaseManagerService → Database
  ↓
Model (Tenant)
  ↓
Helper Functions / Cache
```

### Identifying Current Tenant

```
HTTP Request
  ↓
Middleware (IdentifyTenantMiddleware)
  ↓
Determine Tenant Identifier
  ↓
TenantService.findByIdentifier()
  ↓
Set Current Tenant (Helper)
  ↓
Continue Request
```

## SOLID Principles Applied

### Single Responsibility Principle (SRP)
- Each class has one reason to change
- `TenantService` handles only tenant operations
- `DatabaseManagerService` handles only database operations

### Open/Closed Principle (OCP)
- Open for extension, closed for modification
- Contracts allow new implementations
- Configuration allows behavior changes

### Liskov Substitution Principle (LSP)
- Services implement contracts correctly
- Can swap implementations without breaking code

### Interface Segregation Principle (ISP)
- Interfaces are focused and specific
- `TenantContract` for tenant operations
- `DatabaseManagerContract` for database operations

### Dependency Inversion Principle (DIP)
- Depend on abstractions (contracts), not implementations
- Commands receive services via constructor injection

## Clean Code Practices

### 1. Meaningful Names
- Classes: `TenantService`, `DatabaseManagerService`
- Methods: `createDatabase()`, `findByIdentifier()`
- Variables: `$databaseName`, `$tenantId`

### 2. Functions Should Do One Thing
- Service methods are focused
- Each command has a single responsibility

### 3. Comments
- Explain the "why", not the "what"
- PHPDoc for public methods
- Comments for complex logic

### 4. Error Handling
- Custom exceptions for different scenarios
- Errors are caught and logged
- User-friendly error messages

### 5. Consistency
- Naming conventions followed throughout
- Code style is consistent
- Method signatures are predictable

## Testing Strategy

### Unit Tests
- Test individual services
- Mock dependencies
- Verify business logic

### Feature Tests
- Test commands
- Test middleware
- Test end-to-end flows

### Test Example Structure
```
tests/
├── Unit/
│   ├── Services/
│   │   ├── TenantServiceTest.php
│   │   └── DatabaseManagerServiceTest.php
│   └── Helpers/
│       └── MultitenantHelperTest.php
└── Feature/
    ├── Commands/
    │   ├── CreateTenantCommandTest.php
    │   └── ListTenantsCommandTest.php
    └── Middleware/
        └── IdentifyTenantMiddlewareTest.php
```

## Configuration Customization

Users can customize behavior through configuration:

```php
// config/multitenant.php

'database' => [
    'connection' => 'mysql',
    'prefix' => 'tenant_',
],

'identification' => [
    'method' => 'subdomain',
],

'cache' => [
    'enabled' => true,
    'ttl' => 3600,
],
```

## Extension Points

### Custom Tenant Model
Override in configuration:
```php
'tenant_model' => 'App\Models\CustomTenant',
```

### Custom Commands
Extend existing commands or create new ones:
```php
class CustomCommand extends Command {
    // ...
}
```

### Custom Middleware
Implement IdentifyTenantMiddleware interface:
```php
class CustomIdentification extends Middleware {
    // ...
}
```

## Performance Considerations

### Caching
- Tenants are cached with TTL
- Reduces database queries
- Configurable via config

### Database Optimization
- Indexes on frequently queried columns
- Connection pooling for multiple databases
- Lazy loading relationships

### Query Optimization
- Scopes for common filters
- Selective column loading
- Eager loading relationships

## Security Considerations

### Input Validation
- User input validated before processing
- Database names properly escaped
- SQL injection prevention

### Permission Checks
- Tenant-scoped queries
- Proper access control
- Authorization checks

### Sensitive Data
- Environment variables for credentials
- No hardcoded secrets
- Secure configuration practices

---

This structure and architecture make the package:
- **Easy to understand** - Clear separation of concerns
- **Easy to maintain** - Changes are isolated
- **Easy to test** - Each layer is testable
- **Easy to extend** - New features can be added without breaking existing code
- **Professional** - Follows Laravel and community best practices
