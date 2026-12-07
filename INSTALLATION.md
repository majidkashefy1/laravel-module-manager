# Installation Guide

## Prerequisites

Before installing this package, ensure you have:

- **PHP 8.2+** (Laravel 13 needs PHP 8.3+)
- **Laravel 12 or 13** (tested in CI). Laravel 11 and older are end-of-life and every release is affected by unpatched security advisories, so Composer refuses to install them by default.
- **Composer** installed
- **ZipArchive PHP extension** enabled
- **Database** configured (MySQL, PostgreSQL, SQLite, etc.)

## Installation Methods

### Method 1: Install via Composer (Recommended for Package Distribution)

If you're publishing this as a Composer package:

```bash
composer require kashefy/laravel-module-manager
```

### Method 2: Install as Local Package

If you're installing from a local directory:

1. Copy the entire `ModuleManagement` directory to your Laravel project
2. Add to `composer.json`:

```json
{
    "autoload": {
        "psr-4": {
            "Kashefy\\Modules\\ModuleManagement\\": "path/to/ModuleManagement/src/"
        }
    }
}
```

3. Run:
```bash
composer dump-autoload
```

### Method 3: Install Manually

1. Copy the `src` directory to `app/Modules/ModuleManagement/` or your preferred location
2. Update namespaces accordingly
3. Register the service provider manually

## Setup Steps

### Step 1: Register Service Provider

Add the service provider to `config/app.php`:

```php
'providers' => [
    // ... other providers
    Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider::class,
],
```

### Step 2: Publish Configuration (Optional)

If you want to customize the configuration:

```bash
php artisan vendor:publish --provider="Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider" --tag="config"
```

### Step 3: Run Migrations

Create the modules table:

```bash
php artisan migrate
```

Or manually run the migration:
```bash
php artisan migrate --path=src/database/migrations/2021_09_29_101848_create_modules_table.php
```

### Step 4: Configure Route Middleware

The package no longer needs any classes or config files from your application. The only thing to check is the middleware used by the routes. The defaults in `config/modulemanager.php` (publish it in Step 2) are:

```php
'routes' => [
    'prefix' => '{locale}/api/v1',
    'middleware' => ['api', 'auth:sanctum'],
    'ability' => 'manage-modules',
],

'module_routes' => [
    'middleware' => ['pcm'],                  // all routes of generated modules
    'admin_middleware' => ['api', 'admin'],   // their admin-api.php routes
    'client_middleware' => ['api', 'client'], // their user-api.php routes
],
```

`routes` applies to the module manager API, and `module_routes` applies to the routes of generated modules. Only active modules have their service provider and routes loaded. Every alias listed must exist in your application, so remove or replace the ones you don't have. Authentication for the API is covered in Step 6.

### Step 5: Create Required Directories

Create the modules directory in your project root:

```bash
mkdir -p modules
mkdir -p install  # For module ZIP files
```

Or manually:
- Create `modules/` directory in `base_path()`
- Create `install/` directory in `base_path()` (for installing modules from ZIP)

Then let Composer autoload the modules. Generated modules use the namespace `Kashefy\Modules\{Module}\src\...`, so add this to your application's `composer.json` and run `composer dump-autoload`:

```json
"autoload": {
    "psr-4": {
        "App\\": "app/",
        "Kashefy\\Modules\\": "modules/"
    }
}
```

Run `composer dump-autoload` again after creating or installing a module.

### Step 6: Set Up Authentication

By default the module manager API requires an authenticated user (`auth:sanctum`, run `php artisan install:api` if Sanctum is not installed) **and** the `manage-modules` Gate ability. The package defines that ability to deny everyone, so nobody can manage modules until you grant it, for example in `AppServiceProvider::boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('manage-modules', fn ($user) => $user->is_admin);
```

Guests get `401`, authenticated users without the ability get `403`.

New module folders are activated as soon as they are discovered. In production, set `MODULES_AUTO_ACTIVATE=false` in `.env` so new modules stay inactive until an administrator activates them through the API. Modules that are already registered keep their state.

To use your own authentication instead, change `routes.middleware`, and set `routes.ability` to `null` if that middleware already checks permissions. For example, an application with an `admin` guard and `pcm`/`admin` middleware:

```php
'routes' => [
    'prefix' => '{locale}/api/v1',
    'middleware' => ['pcm', 'api', 'admin', 'auth:admin'],
    'ability' => null,
],
```

### Step 7: (Optional) Install Dependencies

If you're using permission management:

```bash
composer require spatie/laravel-permission
```

## Verification

### Test Installation

1. Check if the service provider is registered:
```bash
php artisan route:list | grep module
```

2. Try creating a test module:
```bash
php artisan module:make TestModule
```

3. Check if the modules table exists:
```bash
php artisan tinker
>>> Schema::hasTable('modules')
```

### Available Commands

After installation, you should have access to:

- `php artisan module:make {name}` - Create a new module
- `php artisan module:rename {old} {new}` - Rename a module
- `php artisan module:table-migrate {module}` - Run module migrations
- `php artisan module:table-drop {module}` - Rollback module migrations

### API Endpoints

Once installed, these endpoints should be available (if authenticated as admin):

- `GET /{locale}/api/v1/admin/auth/modules/` - List all modules
- `GET /{locale}/api/v1/admin/auth/modules/single/{slug}` - Get module details
- `POST /{locale}/api/v1/admin/auth/modules/active/{slug}` - Activate module
- `POST /{locale}/api/v1/admin/auth/modules/inactive/{slug}` - Deactivate module
- `POST /{locale}/api/v1/admin/auth/modules/install/{name}` - Install module
- `POST /{locale}/api/v1/admin/auth/modules/uninstall/{slug}` - Uninstall module

For `install/{name}`, the archive `base_path('install/{name}.zip')` must contain a single top-level `{name}/` folder. The module's migrations are run after extraction, and `uninstall` rolls back all of them before deleting the folder.

## Troubleshooting

### Issue: The module manager API returns 401 or 403

**Solution**: `401` means the request is not authenticated for the configured middleware (`auth:sanctum` by default). `403` means the user lacks the `manage-modules` ability: define it with `Gate::define()`, or set `routes.ability` to `null` (Step 6).

### Issue: "Auth guard [sanctum] is not defined"

**Solution**: Install Sanctum with `php artisan install:api`, or replace `auth:sanctum` in `routes.middleware` with your own authentication middleware (Step 6).

### Issue: "Target class [pcm] does not exist" (or another middleware alias)

**Solution**: Publish the config and adjust `routes.middleware` and `module_routes.middleware` to aliases that exist in your application (Step 4).

### Issue: "Table 'modules' doesn't exist"

**Solution**: Run the migrations (Step 3).

### Issue: "Directory modules doesn't exist"

**Solution**: Create the `modules/` directory in your project root (Step 5).

## Next Steps

1. **Customize Configuration**: Publish and edit `config/modulemanager.php` to match your needs
2. **Create Your First Module**: Run `php artisan module:make YourModuleName`
3. **Explore Generated Structure**: Check the `modules/YourModuleName/` directory
4. **Test API Endpoints**: Use Postman or similar tools to test the module management API

## Notes

- Modules are stored in `base_path('modules')`
- Module ZIP files for installation should be placed in `base_path('install')`
- All generated modules follow the namespace pattern: `Kashefy\Modules\{ModuleName}\src\...`
- You may need to adjust namespaces and paths based on your project structure

