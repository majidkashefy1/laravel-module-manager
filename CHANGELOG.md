# Changelog

All notable changes to this package are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Fixed

- A module's `uninstall` hook now runs before its directory is deleted; before, its class could no longer be loaded and the hook was skipped.
- Uninstalling no longer drops a module's tables when its directory cannot be removed. The directory is first moved to `modules/.uninstalling-<module>`; tables are dropped only after that succeeds, and a failed drop moves it back.
- `module:rename` replaces the module name as a whole word only, so `Blog` -> `News` no longer turns `BlogPost` into `NewsPost`.
- `module:rename` moves the directory before rewriting any file, so a failed move changes nothing, and it updates the module's database row so the module keeps its activation status.
- Module discovery skips directories whose names are not valid module names (such as `.uninstalling-<module>`).
- `getModuleServiceProviderDir()` returns the `Providers` directory instead of `Http/Middleware`.
- `getModuleMigrationsClass()` lists migrations instead of seeders.
- `getModuleModels()` returns an empty array when a module has no `Models` directory, instead of a JSON error response.

### Changed

- `composer.json` requires PHP 8.2+ and Laravel 12 or 13, the versions the test suite runs on. It used to accept PHP 8.0 and Laravel 8 to 11, which were never tested.
- Module service provider and install hook class names use the configured `psr-4` namespace instead of a hard-coded `Kashefy\Modules\`.
- `PackageManagerProvider` path, namespace and file-listing helpers share one implementation; their public signatures are unchanged.

### Removed

- `BaseController::getPermissions()`, which called a repository method that did not exist and had no route.

## [1.0.0] - 2026-12-07

First release as a standalone Composer package.

### Added

- Support for Laravel 12 and 13 (PHP 8.2+; Laravel 13 needs PHP 8.3). Laravel 11 and older are end-of-life and no longer tested.
- Response traits `Kashefy\Modules\ModuleManagement\Traits\Responsible` and `ResponseExceptionError`, replacing the ones the host application had to provide.
- Configuration for the API: `routes.prefix`, `routes.middleware`, `routes.ability`, and for generated modules: `module_routes.middleware`, `admin_middleware`, `client_middleware`.
- `manage-modules` Gate ability, checked on every module manager route and denied unless the application grants it.
- `auto_activate` option (`MODULES_AUTO_ACTIVATE`) to keep newly discovered modules inactive.
- `SetLocaleFromRoute` middleware that applies the `{locale}` route prefix.
- Publishable config: `php artisan vendor:publish --tag=config`.
- Test suite on Orchestra Testbench and a GitHub Actions matrix for PHP 8.2 to 8.4 and Laravel 12 and 13.

### Changed

- Namespaces follow PSR-4: `Kashefy\Modules\ModuleManagement\...` without `src`.
- The package resolves its own config, migrations, routes, translations and stubs, so it can be installed from `vendor/`.
- `config/globals.php` is no longer needed.
- The API requires `auth:sanctum` and the `manage-modules` ability by default.
- Unknown modules return `404` instead of `200`. Invalid module names and archives return `422`.
- Module ZIP archives must contain a single top-level `<ModuleName>/` folder.
- Event discovery is disabled for the package's event service provider.

### Fixed

- Console commands returned exit code 1 on success and 0 on failure.
- `module:make` and `module:rename` only worked on Windows.
- `module:table-migrate` skipped migrations in production; `module:table-drop` only rolled back the latest batch.
- Deactivated modules were still loaded.
- The modules table was updated on every request.
- Booting failed without a `modules` directory or a reachable database, which broke `composer install`.
- Crash in `detectNotActivatedModules()` for modules without a database row.
- Controller actions received the locale instead of the slug.
- Generated modules used the host application's `admin` and `client` middleware and ignored the locale.

### Removed

- Listeners and imports belonging to other modules (deposit, ticket, BTC node).
- The unused `ModuleGenerator` class.

### Upgrading

Applications that already publish `config/modulemanager.php` keep their own `routes` block. To keep the previous middleware without a published config, publish it and set:

```php
'routes' => [
    'prefix' => '{locale}/api/v1',
    'middleware' => ['pcm', 'api', 'admin', 'auth:admin'],
    'ability' => null,
],
```

Add `"Kashefy\\Modules\\": "modules/"` to the `psr-4` autoload section of the application's `composer.json` so generated modules load.

[1.0.0]: https://github.com/majidkashefy1/laravel-module-manager/releases/tag/v1.0.0
