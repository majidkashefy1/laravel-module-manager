# Laravel Module Manager

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![tests](https://github.com/majidkashefy1/laravel-module-manager/actions/workflows/tests.yml/badge.svg)](https://github.com/majidkashefy1/laravel-module-manager/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.2-blue.svg)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/laravel-12%20%7C%2013-red.svg)](https://laravel.com/)

A comprehensive Laravel package that provides a complete module management system for Laravel applications. Create, manage, install, activate/deactivate, and organize modules within your Laravel application using a modular architecture pattern.

## ✨ Features

- 🚀 **Module Scaffolding** - Generate complete module structures with Artisan commands
- 📦 **Module Lifecycle** - Install, activate, deactivate, and uninstall modules
- 🔄 **Auto-Discovery** - Automatic module detection and registration
- 🗄️ **Database Management** - Track modules with migrations support
- 🌍 **Multi-Language** - Built-in internationalization support
- 🔐 **Admin API** - RESTful API for module management
- 🏗️ **Repository Pattern** - Clean architecture with Admin/Client separation
- 🧪 **Testing Ready** - Built-in test structure and support
- 🎯 **Event System** - Hooks for module lifecycle events

## 📋 Requirements

- PHP 8.2+ (Laravel 13 needs PHP 8.3+)
- Laravel 12 or 13 (tested in CI). Laravel 11 and older are end-of-life and every release is affected by unpatched security advisories, so Composer refuses to install them by default.
- Composer
- ZipArchive PHP extension
- Database (MySQL, PostgreSQL, SQLite, etc.)

## 📦 Installation

### Via Composer

```bash
composer require kashefy/laravel-module-manager
```

### Manual Installation

1. Clone or download this repository
2. Copy to your Laravel project
3. Add to `composer.json` autoload:
```json
{
    "autoload": {
        "psr-4": {
            "Kashefy\\Modules\\ModuleManagement\\": "path/to/ModuleManagement/src/"
        }
    }
}
```
4. Run `composer dump-autoload`

## 🔧 Setup

### 1. Register Service Provider

Add to `config/app.php`:

```php
'providers' => [
    // ...
    Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider::class,
],
```

### 2. Run Migrations

```bash
php artisan migrate
```

### 3. Create Required Directories

```bash
mkdir -p modules
mkdir -p install
```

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

### 4. Configure Route Middleware

Publish the config and make sure every middleware alias it lists exists in your application:

```bash
php artisan vendor:publish --provider="Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider" --tag="config"
```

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

### 5. Set Up Authentication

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

📖 **For detailed installation instructions, see [INSTALLATION.md](INSTALLATION.md)**

## 🚀 Quick Start

### Create Your First Module

```bash
php artisan module:make BlogModule
```

This will generate a complete module structure in `modules/BlogModule/` with:
- Controllers (Admin & Client)
- Repositories
- Services
- Routes
- Migrations
- Tests
- Translations
- And more!

### Manage Modules via API

```bash
# List all modules
GET /{locale}/api/v1/admin/auth/modules/

# Activate a module
POST /{locale}/api/v1/admin/auth/modules/active/{slug}

# Install a module from ZIP
POST /{locale}/api/v1/admin/auth/modules/install/{name}
```

## 📚 Available Commands

| Command | Description |
|---------|-------------|
| `php artisan module:make {name}` | Create a new module with full structure |
| `php artisan module:rename {old} {new}` | Rename an existing module |
| `php artisan module:table-migrate {module}` | Run migrations for a specific module |
| `php artisan module:table-drop {module}` | Rollback migrations for a module |

## 🏗️ Module Structure

Generated modules follow this structure:

```
modules/
└── YourModule/
    ├── src/
    │   ├── config/
    │   ├── Controllers/
    │   │   └── api/v1/
    │   │       ├── Admin/
    │   │       └── Client/
    │   ├── Repositories/
    │   │   ├── Admin/
    │   │   ├── Client/
    │   │   └── Eloquent/
    │   ├── Services/
    │   ├── Models/
    │   ├── database/
    │   │   ├── migrations/
    │   │   └── seeders/
    │   ├── routes/
    │   ├── resources/
    │   │   ├── lang/
    │   │   └── views/
    │   └── Providers/
    └── tests/
```

## 🔌 API Endpoints

All endpoints require admin authentication:

- `GET /{locale}/api/v1/admin/auth/modules/` - List all modules
- `GET /{locale}/api/v1/admin/auth/modules/single/{slug}` - Get module details
- `POST /{locale}/api/v1/admin/auth/modules/active/{slug}` - Activate module
- `POST /{locale}/api/v1/admin/auth/modules/inactive/{slug}` - Deactivate module
- `POST /{locale}/api/v1/admin/auth/modules/install/{name}` - Install module
- `POST /{locale}/api/v1/admin/auth/modules/uninstall/{slug}` - Uninstall module

The `{locale}` segment sets the application locale for the request (for example `fa`, `en`, `es`). Unknown modules return `404`, invalid module names or archives return `422`.

To install a module, place `<ModuleName>.zip` in `base_path('install')`. Every entry in the archive must be inside a top-level `<ModuleName>/` folder; archives with other paths are rejected.

## 🎯 Use Cases

- **Multi-Tenant Applications** - Manage feature modules per tenant
- **Plugin Systems** - Create a plugin marketplace
- **Feature Flags** - Enable/disable features dynamically
- **Modular Monolith** - Break large apps into manageable modules
- **SaaS Applications** - Module-based subscription management

## 📖 Documentation

- [Installation Guide](INSTALLATION.md) - Detailed setup instructions
- [Module Description](MODULE_DESCRIPTION.md) - Complete feature overview
- [API Documentation](#) - API endpoint details (coming soon)

## 🧪 Running Tests

The test suite uses Orchestra Testbench with an in-memory SQLite database:

```bash
composer install
composer test
```

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## 📝 License

This project is open-sourced software licensed under the [MIT license](LICENSE). See [CHANGELOG.md](CHANGELOG.md) for release notes.

## 🙏 Credits

Developed by [Majid Kashefy](https://github.com/majidkashefy1) with ❤️ for the Laravel community.
