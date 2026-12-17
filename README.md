# Laravel Module Manager

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![tests](https://github.com/majidkashefy1/laravel-module-manager/actions/workflows/tests.yml/badge.svg)](https://github.com/majidkashefy1/laravel-module-manager/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.2-blue.svg)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/laravel-12%20%7C%2013-red.svg)](https://laravel.com/)

Laravel Module Manager is a Laravel package that gives your app a complete module system. Create a module with one Artisan command, install it from a ZIP file, turn it on or off at run time, and manage all of it from a secured REST API. Each module has its own controllers, services, repositories, routes, migrations, translations, and tests, so a large app stays easy to split and maintain.

**Jump to:** [Requirements](#-requirements) · [Installation](#-installation) · [Setup](#-setup) · [Quick Start](#-quick-start) · [Commands](#-available-commands) · [API Endpoints](#-api-endpoints) · [Running Tests](#-running-tests)

## ✨ Features

- 🚀 **Module Scaffolding** - Generate a complete module structure with one Artisan command
- 📦 **Module Lifecycle** - Install, activate, deactivate, and uninstall modules
- 🔄 **Auto-Discovery** - Modules are found and registered automatically
- 🗄️ **Database Management** - Track modules and run their migrations
- 🌍 **Multi-Language** - Built-in translation support for module files
- 🔐 **Admin API** - RESTful API for module management, behind a Gate ability
- 🏗️ **Repository Pattern** - Clean structure with Admin and Client layers
- 🧪 **Testing Ready** - Each module gets a test folder, and the package runs on Orchestra Testbench
- 🎯 **Event System** - Hooks for module lifecycle events

## 📋 Requirements

- PHP 8.2+ (Laravel 13 needs PHP 8.3+)
- Laravel 12 or 13 (tested in CI). Laravel 11 and older are end-of-life and every release has unpatched security advisories, so Composer refuses to install them by default.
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
2. Copy it into your Laravel project
3. Add it to `composer.json` autoload:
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

### 1. Register the Service Provider

Add it to `config/app.php`:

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

Run `composer dump-autoload` again after you create or install a module.

### 4. Configure Route Middleware

Publish the config file and make sure every middleware alias it lists exists in your application:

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

By default the module manager API needs an authenticated user (`auth:sanctum`, run `php artisan install:api` if Sanctum is not installed) **and** the `manage-modules` Gate ability. The package defines that ability to deny everyone, so nobody can manage modules until you grant it, for example in `AppServiceProvider::boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('manage-modules', fn ($user) => $user->is_admin);
```

Guests get `401`. Authenticated users without the ability get `403`.

New module folders become active as soon as they are discovered. In production, set `MODULES_AUTO_ACTIVATE=false` in `.env` so new modules stay inactive until an administrator activates them through the API. Modules that are already registered keep their state.

To use your own authentication, change `routes.middleware`, and set `routes.ability` to `null` if that middleware already checks permissions. For example, an application with an `admin` guard and `pcm`/`admin` middleware:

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

This creates a complete module in `modules/BlogModule/` with:

- Controllers (Admin & Client)
- Repositories
- Services
- Routes
- Migrations
- Tests
- Translations
- And more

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
| `php artisan module:table-drop {module}` | Roll back migrations for a module |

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

All endpoints need admin authentication:

- `GET /{locale}/api/v1/admin/auth/modules/` - List all modules
- `GET /{locale}/api/v1/admin/auth/modules/single/{slug}` - Get module details
- `POST /{locale}/api/v1/admin/auth/modules/active/{slug}` - Activate a module
- `POST /{locale}/api/v1/admin/auth/modules/inactive/{slug}` - Deactivate a module
- `POST /{locale}/api/v1/admin/auth/modules/install/{name}` - Install a module
- `POST /{locale}/api/v1/admin/auth/modules/uninstall/{slug}` - Uninstall a module

The `{locale}` segment sets the application locale for the request (for example `fa`, `en`, `es`). Unknown modules return `404`. Invalid module names or archives return `422`.

To install a module, place `<ModuleName>.zip` in `base_path('install')`. Every entry in the archive must be inside a top-level `<ModuleName>/` folder. Archives with other paths are rejected.

## 🎯 Use Cases

- **Multi-Tenant Applications** - Manage feature modules for each tenant
- **Plugin Systems** - Build a plugin marketplace
- **Feature Flags** - Turn features on and off without a deploy
- **Modular Monolith** - Split a large app into modules
- **SaaS Applications** - Manage plans and features as modules

## 📖 Documentation

- [Installation Guide](INSTALLATION.md) - Step-by-step setup
- [Module Description](MODULE_DESCRIPTION.md) - Full feature overview
- [Changelog](CHANGELOG.md) - Release notes

## 🧪 Running Tests

The test suite uses Orchestra Testbench with an in-memory SQLite database:

```bash
composer install
composer test
```

## 🤝 Contributing

Contributions are welcome. Open a pull request or an issue.

## 📝 License

This project is open-source software under the [MIT license](LICENSE).

## 🙏 Credits

Built by [Majid Kashefi](https://github.com/majidkashefy1) with ❤️ for the Laravel community.
