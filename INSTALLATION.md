# Installation Guide

## Prerequisites

Before installing this package, ensure you have:

- **PHP 7.4+** (PHP 8.0+ recommended)
- **Laravel Framework** (version depends on your Laravel installation)
- **Composer** installed
- **ZipArchive PHP extension** enabled
- **Database** configured (MySQL, PostgreSQL, SQLite, etc.)

## Installation Methods

### Method 1: Install via Composer (Recommended for Package Distribution)

If you're publishing this as a Composer package:

```bash
composer require your-vendor/laravel-module-manager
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
    Kashefy\Modules\ModuleManagement\src\Providers\ModuleManagerServiceProvider::class,
],
```

### Step 2: Publish Configuration (Optional)

If you want to customize the configuration:

```bash
php artisan vendor:publish --provider="Kashefy\Modules\ModuleManagement\src\Providers\ModuleManagerServiceProvider" --tag="config"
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

### Step 4: Create Required Application Traits

This package depends on application-specific traits. Create these in your Laravel application:

#### Create `app/Traits/Api/v1/Responsible.php`:

```php
<?php

namespace App\Traits\Api\v1;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait Responsible
{
    public function success(string $message, $data = [], int $statusCode = Response::HTTP_OK): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    public function error(string $message, int $statusCode = Response::HTTP_BAD_REQUEST, $error = true, $code = 0, $data = []): JsonResponse
    {
        return response()->json([
            'status' => false,
            'error' => $error,
            'message' => $message,
            'code' => $code,
            'data' => $data,
        ], $statusCode);
    }
}
```

#### Create `app/Traits/Api/v1/ResponseExceptionError.php`:

```php
<?php

namespace App\Traits\Api\v1;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

trait ResponseExceptionError
{
    public static function handleError(\Exception $e): JsonResponse
    {
        Log::error($e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'status' => false,
            'error' => true,
            'message' => 'An error occurred',
            'code' => $e->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR,
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
```

### Step 5: Configure Global Settings

Add these configuration values to your `config/globals.php` or create the file:

```php
<?php

return [
    'NAMESPACE_SEPARATOR' => '\\',
    'api_version' => 'v1',
];
```

### Step 6: Create Required Directories

Create the modules directory in your project root:

```bash
mkdir -p modules
mkdir -p install  # For module ZIP files
```

Or manually:
- Create `modules/` directory in `base_path()`
- Create `install/` directory in `base_path()` (for installing modules from ZIP)

### Step 7: Set Up Authentication Middleware

The package uses `auth:admin` middleware. Ensure you have:

1. An admin guard configured in `config/auth.php`:

```php
'guards' => [
    // ... other guards
    'admin' => [
        'driver' => 'sanctum', // or 'session', 'jwt', etc.
        'provider' => 'admins',
    ],
],
```

2. Middleware alias `pcm` (check what this middleware does in your app, or create a simple one)

3. Or modify the routes in `src/routes/v1/api.php` to use your authentication middleware

### Step 8: (Optional) Install Dependencies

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

## Troubleshooting

### Issue: "Class App\Traits\Api\v1\Responsible not found"

**Solution**: Create the traits as described in Step 4.

### Issue: "config('globals.NAMESPACE_SEPARATOR') returns null"

**Solution**: Create `config/globals.php` with the required configuration (Step 5).

### Issue: "Middleware 'pcm' not found"

**Solution**: Either create the middleware or update the routes file to use a different middleware.

### Issue: "Table 'modules' doesn't exist"

**Solution**: Run the migrations (Step 3).

### Issue: "Directory modules doesn't exist"

**Solution**: Create the `modules/` directory in your project root (Step 6).

## Next Steps

1. **Customize Configuration**: Edit `src/config/manager.php` to match your needs
2. **Create Your First Module**: Run `php artisan module:make YourModuleName`
3. **Explore Generated Structure**: Check the `modules/YourModuleName/` directory
4. **Test API Endpoints**: Use Postman or similar tools to test the module management API

## Notes

- Modules are stored in `base_path('modules')`
- Module ZIP files for installation should be placed in `base_path('install')`
- All generated modules follow the namespace pattern: `Kashefy\Modules\{ModuleName}\src\...`
- You may need to adjust namespaces and paths based on your project structure

