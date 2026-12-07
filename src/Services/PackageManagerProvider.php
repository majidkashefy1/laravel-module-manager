<?php

namespace Kashefy\Modules\ModuleManagement\Services;

use Kashefy\Modules\ModuleManagement\Traits\ResponseExceptionError;
use Kashefy\Modules\ModuleManagement\Traits\Responsible;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\Models\Module;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;

class PackageManagerProvider
{
    use Responsible, ResponseExceptionError;

    private static $moduleNameSpace = "Kashefy\\Modules\\ModuleManagement\\Console\\Commands";

    /**
     * Rows of the modules table keyed by slug, loaded once per request.
     */
    private static ?Collection $moduleRecords = null;

    public static function getModuleNameSpace()
    {
        return self::$moduleNameSpace;
    }

    // ---------------------------------------------------------------------
    // Building blocks
    // ---------------------------------------------------------------------

    /**
     * Path inside modules/<module>/src. Without a module, false (the historic contract of the dir getters).
     */
    private static function srcPath(?string $module, string ...$segments): string|false
    {
        return $module == null ? false : self::modulePath($module, ...$segments);
    }

    /**
     * Path inside modules/<module>/src; without a module, inside modules/src (kept for compatibility).
     */
    private static function modulePath(?string $module, string ...$segments): string
    {
        return self::getModulesDir($module) . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, ['src', ...$segments]);
    }

    /**
     * Namespace of modules/<module>/src[/<segments>], without a trailing backslash.
     */
    private static function moduleNamespace(?string $module, string ...$segments): string
    {
        return self::getModuleManagerConfig()['psr-4'] . implode('\\', [$module, 'src', ...$segments]);
    }

    private static function providerClass(string $module): string
    {
        return self::getModuleProviderNameSpace($module) . 'BaseServiceProvider';
    }

    /**
     * Base names of the files in a directory, or "<namespace>\<filename>" when a namespace is given.
     * Empty when the directory does not exist.
     */
    private static function filesIn(string|false $dir, ?string $namespace = null): array
    {
        if ($dir === false || !File::isDirectory($dir)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($file) => $namespace === null ? $file->getFilename() : $namespace . '\\' . $file->getFilenameWithoutExtension(),
            File::allFiles($dir, true)
        )));
    }

    private static function configFile(?string $module): string|false
    {
        $dir = self::srcPath($module, 'config');

        return $dir === false ? false : $dir . DIRECTORY_SEPARATOR . 'config.php';
    }

    /**
     * Modules with files whose config has "enable" set; SettingServiceProvider copies it from the database.
     */
    private static function enabledModules(): array
    {
        return array_values(array_filter(
            self::detectModules(),
            fn ($module) => self::moduleHasFiles($module) && !empty(self::getModuleConfig($module)['enable'])
        ));
    }

    // ---------------------------------------------------------------------
    // Discovery
    // ---------------------------------------------------------------------

    public static function detectModules(): array
    {
        return array_values(array_diff(self::moduleDirectories(), ['ModuleManagement']));
    }

    /**
     * Names of the directories inside base_path('modules'); empty when it does not exist.
     */
    protected static function moduleDirectories(): array
    {
        $path = self::getModulesDir();
        if (!File::isDirectory($path)) {
            return [];
        }

        // skips directories that cannot be modules, such as ".uninstalling-<module>"
        $directories = array_values(array_filter(
            array_map('basename', File::directories($path)),
            [self::class, 'isValidModuleName']
        ));
        sort($directories);

        return $directories;
    }

    public static function isValidModuleName(?string $name): bool
    {
        return is_string($name) && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name) === 1;
    }

    /**
     * Whether the module directory exists and contains anything.
     */
    protected static function moduleHasFiles(string $module): bool
    {
        $path = self::getModulesDir($module);

        return File::isDirectory($path) && (new \FilesystemIterator($path))->valid();
    }

    public static function detectModulesName()
    {
        return array_map(fn ($module) => config(Str::lower($module) . '.package_name'), self::detectModules());
    }

    public static function detectModulesWithManager(): array
    {
        return self::moduleDirectories();
    }

    // ---------------------------------------------------------------------
    // Database records and activation
    // ---------------------------------------------------------------------

    /**
     * Rows of the modules table keyed by slug. The result is reused until flushModuleRecords() is called.
     */
    public static function moduleRecords(): Collection
    {
        if (self::$moduleRecords !== null) {
            return self::$moduleRecords;
        }
        if (!self::modulesTableExists()) {
            return new Collection();
        }

        return self::$moduleRecords = Module::query()->get()->keyBy('slug');
    }

    /**
     * Whether the modules table exists. False when the database cannot be reached,
     * e.g. while composer runs package:discover during a build.
     */
    public static function modulesTableExists(): bool
    {
        try {
            return Schema::hasTable('modules');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function flushModuleRecords(): void
    {
        self::$moduleRecords = null;
    }

    /**
     * The database row of a module, looked up by the package_name in its config.
     */
    protected static function moduleRecord(string $module): ?Module
    {
        $name = self::getModuleConfig($module)['package_name'] ?? null;

        return empty($name) ? null : self::moduleRecords()->get(Str::slug($name));
    }

    protected static function isModuleActivated(string $module): bool
    {
        $record = self::moduleRecord($module);

        return $record !== null && (string) $record->status === '1';
    }

    public static function detectActivatedModules(): array
    {
        return array_values(array_filter(
            self::detectModules(),
            fn ($module) => self::moduleHasFiles($module) && self::isModuleActivated($module)
        ));
    }

    public static function detectNotActivatedModules(): array
    {
        return array_values(array_filter(self::detectModules(), fn ($module) => !self::isModuleActivated($module)));
    }

    public static function getServiceProvidersModule($module): array
    {
        if (empty($module) || !self::moduleHasFiles($module)) {
            return [];
        }

        return self::isModuleActivated($module) ? [$module] : [];
    }

    public static function getActivatedModules(): array
    {
        return self::enabledModules();
    }

    /**
     * Sync the modules table with the module directories. Rows are only written
     * when a module was added, removed or its config changed.
     */
    public static function registerModules(): void
    {
        $records = self::moduleRecords();
        $seen = [];

        foreach (self::detectModules() as $module) {
            if (!File::exists(self::configFile($module))) {
                continue;
            }
            $config = config(Str::lower($module));
            $name = $config['package_name'] ?? null;
            if (empty($name)) {
                continue;
            }

            $slug = Str::slug($name);
            $seen[] = $slug;
            $attributes = [
                'directory' => $config['directory'] ?? $module,
                'description' => $config['description'] ?? null,
            ];

            $record = $records->get($slug);
            if ($record === null) {
                Module::query()->create([
                    'name' => $name,
                    'slug' => $slug,
                    'status' => config('modulemanager.auto_activate', true) ? '1' : '0',
                ] + $attributes);
                continue;
            }

            $changes = array_filter(
                $attributes,
                fn ($value, $key) => (string) $record->getAttribute($key) !== (string) $value,
                ARRAY_FILTER_USE_BOTH
            );
            if (!empty($changes)) {
                Module::query()->whereKey($slug)->update($changes);
            }
        }

        // remove rows of modules whose directory was deleted
        $removed = $records->keys()->diff($seen)->values();
        if ($removed->isNotEmpty()) {
            Module::query()->whereIn('slug', $removed->all())->delete();
        }

        self::flushModuleRecords();
    }

    // ---------------------------------------------------------------------
    // Paths
    // ---------------------------------------------------------------------

    public static function getModulesDir(?string $module_dir = null)
    {
        $base = base_path() . DIRECTORY_SEPARATOR . 'modules';

        return $module_dir != null ? $base . DIRECTORY_SEPARATOR . $module_dir : $base;
    }

    public static function getModuleResourceDir(?string $module_dir = null)
    {
        return self::srcPath($module_dir, 'resources');
    }

    public static function getModulePublicDir(?string $module_dir = null)
    {
        return self::srcPath($module_dir, 'public');
    }

    public static function getModuleMiddlewareDir(?string $module_dir = null)
    {
        return self::srcPath($module_dir, 'Http', 'Middleware');
    }

    public static function getModuleProviderFile(?string $module_dir = null)
    {
        return self::srcPath($module_dir, 'Providers', 'BaseServiceProvider.php');
    }

    public static function getModuleServiceProviderDir(?string $module_dir = null)
    {
        return self::srcPath($module_dir, 'Providers');
    }

    public static function getModuleTranslationDir($module_dir = null): string
    {
        return self::modulePath($module_dir, 'resources', 'lang');
    }

    public static function getModuleMigrationDir($module_dir)
    {
        return self::modulePath($module_dir, 'database', 'migrations');
    }

    public static function getModuleConfignDir($module_dir)
    {
        return self::modulePath($module_dir, 'config');
    }

    public static function getModuleRouteDir($module_dir)
    {
        return self::modulePath($module_dir, 'routes', config('modulemanager.api_version', 'v1'));
    }

    public static function getModuleSeederDir($module_dir)
    {
        return self::modulePath($module_dir, 'database', 'seeders');
    }

    public static function getInstallDirModule()
    {
        return base_path() . DIRECTORY_SEPARATOR . 'install';
    }

    // ---------------------------------------------------------------------
    // Files and class names
    // ---------------------------------------------------------------------

    public static function getModuleModels($module_dir = null)
    {
        return self::filesIn(self::modulePath($module_dir, 'Models'));
    }

    public static function getModuleMigrations($module_dir = null)
    {
        return self::filesIn(self::getModuleMigrationDir($module_dir));
    }

    public static function getModuleSeeders($module_dir = null)
    {
        return self::filesIn(self::getModuleSeederDir($module_dir));
    }

    public static function getModuleSeedersClass($module_dir = null)
    {
        return self::filesIn(self::getModuleSeederDir($module_dir), self::getModuleSeederNameSpace($module_dir));
    }

    public static function getModuleMiddlewaresClass($module_dir = null)
    {
        return self::filesIn(self::getModuleMiddlewareDir($module_dir), self::getModuleMiddlewareNameSpace($module_dir));
    }

    public static function getModuleMigrationsClass($module_dir = null)
    {
        return self::filesIn(self::getModuleMigrationDir($module_dir), self::getModuleMigrationNameSpace($module_dir));
    }

    public static function getModuleMiddlewaresNameSpace($module)
    {
        if (!self::moduleHasFiles($module)) {
            return [];
        }

        return self::getModuleMiddlewaresClass(self::getModuleConfig($module)['directory'] ?? $module);
    }

    public static function getActivatedModulesSeeder(): array
    {
        return Arr::flatten(array_map(
            fn ($module) => self::getModuleSeedersClass(self::getModuleConfig($module)['directory'] ?? $module),
            self::enabledModules()
        ));
    }

    // ---------------------------------------------------------------------
    // Namespaces and service providers
    // ---------------------------------------------------------------------

    public static function getModuleLowerName($module_dir = null): string
    {
        return Str::lower($module_dir);
    }

    public static function getModulesNameSpace($module = null)
    {
        return self::moduleNamespace($module) . '\\';
    }

    public static function getModuleProviderNameSpace($module = null)
    {
        return self::moduleNamespace($module, 'Providers') . '\\';
    }

    public static function getModuleModelNameSpace($module = null)
    {
        return self::moduleNamespace($module, 'Models') . '\\';
    }

    public static function getModuleServiceProviderNameSpace($module = null)
    {
        return self::moduleNamespace($module, 'Providers');
    }

    public static function getModuleSeederNameSpace($module = null)
    {
        return self::moduleNamespace($module, 'database', 'seeders');
    }

    public static function getModuleMiddlewareNameSpace($module = null)
    {
        return self::moduleNamespace($module, 'Http', 'Middleware');
    }

    public static function getModuleMigrationNameSpace($module = null)
    {
        return self::moduleNamespace($module, 'database', 'migrations');
    }

    public static function getModulesServiceProviderClass()
    {
        return array_values(array_map(
            [self::class, 'providerClass'],
            array_filter(self::detectModules(), fn ($module) => File::exists(self::getModuleProviderFile($module)))
        ));
    }

    public static function getModulesServiceProviderNameSpace(): array
    {
        return array_map([self::class, 'providerClass'], self::detectModules());
    }

    public static function getActivatedModulesServiceProvider(): array
    {
        return array_map([self::class, 'providerClass'], self::detectActivatedModules());
    }

    public static function getModulesServiceProviderWithManagerNameSpace(): array
    {
        return array_map(
            fn ($dir) => $dir === 'ModuleManagement' ? ModuleManagerServiceProvider::class : self::providerClass($dir),
            self::detectModulesWithManager()
        );
    }

    // ---------------------------------------------------------------------
    // Config
    // ---------------------------------------------------------------------

    public static function getModuleManagerConfig()
    {
        return config('modulemanager');
    }

    public static function getModuleConfig($module_dir_name = null)
    {
        if (app()->runningUnitTests()) {
            return config(Str::lower($module_dir_name));
        }

        return File::exists(self::configFile($module_dir_name)) ? config(Str::lower($module_dir_name)) : null;
    }

    public static function setModuleConfigByKey($module_dir_name, $keys = '', $value = '')
    {
        if (app()->runningUnitTests()) {
            return config(Str::lower($module_dir_name));
        }
        if (!File::exists(self::configFile($module_dir_name))) {
            return null;
        }

        return empty($keys) ? config(Str::lower($module_dir_name)) : config()->set(Str::lower($module_dir_name) . '.' . $keys, $value);
    }

    public static function removeModuleDirectory($directory)
    {
        if (!self::isValidModuleName($directory)) {
            return false;
        }

        return File::deleteDirectory(self::getModulesDir($directory));
    }
}
