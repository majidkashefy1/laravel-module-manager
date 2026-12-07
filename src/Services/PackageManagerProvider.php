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

        $directories = array_map('basename', File::directories($path));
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

    public static function getModulesDir(string $module_dir = null)
    {
        if ($module_dir != null) {
            return base_path() . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module_dir;
        }
        return base_path() . DIRECTORY_SEPARATOR . 'modules';
    }

    public static function getModuleResourceDir(string $module_dir = null)
    {
        if ($module_dir != null) {
            return base_path() . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module_dir . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'resources';
        }
        return false;
    }

    public static function getModulePublicDir(string $module_dir = null)
    {
        if ($module_dir != null) {
            return base_path() . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module_dir . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'public';
        }
        return false;
    }

    public static function getModuleMiddlewareDir(string $module_dir = null)
    {
        if ($module_dir != null) {
            return base_path() . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module_dir . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Http' . DIRECTORY_SEPARATOR . 'Middleware';
        }
        return false;
    }

    public static function getModuleProviderFile(string $module_dir = null)
    {
        if ($module_dir != null) {
            return base_path() . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module_dir . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Providers' . DIRECTORY_SEPARATOR . 'BaseServiceProvider.php';
        }
        return false;
    }

    public static function getModuleServiceProviderDir(string $module_dir = null)
    {
        if ($module_dir != null) {
            return base_path() . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module_dir . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Http' . DIRECTORY_SEPARATOR . 'Middleware';
        }
        return false;
    }

    public static function getModuleModels($module_dir = null)
    {
        try {
            $path = self::getModulesDir($module_dir);
            $models = [];
            $files = File::allFiles($path . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Models');// get models file

            foreach ($files as $file) {
                $f = pathinfo($file);
                $models[] = $f['basename'];
            }

            return array_filter($models);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getActivatedModules(): array
    {
        $activeModules = [];
        foreach (self::detectModules() as $module) {
            if (!self::moduleHasFiles($module)) {
                continue;
            }
            $config = self::getModuleConfig($module);
            if (!empty($config['enable'])) {
                $activeModules[] = $module;
            }
        }
        return $activeModules;
    }

    public static function getModuleMiddlewaresNameSpace($module)
    {
        if (!self::moduleHasFiles($module)) {
            return [];
        }
        $config = self::getModuleConfig($module);
        return Arr::flatten([self::getModuleMiddlewaresClass($config['directory'] ?? $module)]);
    }

    public static function getModuleLowerName($module_dir = null): string
    {
        return Str::lower($module_dir);
    }

    public static function getModuleTranslationDir($module_dir = null): \Illuminate\Http\JsonResponse|string
    {
        try {
            $path = self::getModulesDir($module_dir);
            return $path . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'lang';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMigrationDir($module_dir)
    {
        try {
            return self::getModulesDir($module_dir) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleConfignDir($module_dir)
    {
        try {
            return self::getModulesDir($module_dir) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'config';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleRouteDir($module_dir)
    {
        try {
            return self::getModulesDir($module_dir) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . config('modulemanager.api_version', 'v1');
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleSeederDir($module_dir)
    {
        try {
            return self::getModulesDir($module_dir) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMigrations($module_dir = null)
    {
        try {
            $migrations = [];
            if (!File::exists(self::getModuleMigrationDir($module_dir))) {
                return $migrations;
            }
            $files = File::allFiles(self::getModuleMigrationDir($module_dir), true);// get migration models file
            foreach ($files as $file) {
                $f = pathinfo($file);
                $migrations[] = $f['basename'];
            }
            return array_filter($migrations);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleSeeders($module_dir = null)
    {
        try {
            $seeders = [];
            if (!File::exists(self::getModuleSeederDir($module_dir))) {
                return $seeders;
            }
            $files = File::allFiles(self::getModuleSeederDir($module_dir), true);// get seeders models file
            foreach ($files as $file) {
                $f = pathinfo($file);
                $seeders[] = $f['basename'];
            }
            return array_filter($seeders);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleSeedersClass($module_dir = null)
    {
        try {
            $seeders = [];
            if (!File::exists(self::getModuleSeederDir($module_dir))) {
                return $seeders;
            }
            $files = File::allFiles(self::getModuleSeederDir($module_dir), true);// get seeders models file
            foreach ($files as $file) {
                $f = pathinfo($file);
                $seeders[] = self::getModuleSeederNameSpace($module_dir) . '\\' . $f['filename'];
            }

            return array_filter($seeders);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMiddlewaresClass($module_dir = null)
    {
        try {
            $middlewares = [];
            if (!File::exists(self::getModuleMiddlewareDir($module_dir))) {
                return $middlewares;
            }
            $files = File::allFiles(self::getModuleMiddlewareDir($module_dir), true);
            foreach ($files as $file) {
                $f = pathinfo($file);
                $middlewares[] = self::getModuleMiddlewareNameSpace($module_dir) . '\\' . $f['filename'];
            }
            return array_filter($middlewares);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModulesServiceProviderClass()
    {
        try {
            $providers = [];
            foreach (self::detectModules() as $module) {
                if (!File::exists(self::getModuleProviderFile($module))) {
                    continue;
                }
                $providers[] = self::getModuleProviderNameSpace($module) . 'BaseServiceProvider';
            }
            return array_filter($providers);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMigrationsClass($module_dir = null)
    {
        try {
            $seeders = [];
            if (!File::exists(self::getModuleSeederDir($module_dir))) {
                return $seeders;
            }
            $files = File::allFiles(self::getModuleSeederDir($module_dir), true);// get seeders models file
            foreach ($files as $file) {
                $f = pathinfo($file);
                $seeders[] = self::getModuleSeederNameSpace($module_dir) . '\\' . $f['filename'];
            }

            return array_filter($seeders);
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getInstallDirModule()
    {
        try {
            return base_path() . DIRECTORY_SEPARATOR . 'install';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getActivatedModulesSeeder(): array
    {
        $seeders = [];
        foreach (self::detectModules() as $module) {
            if (!self::moduleHasFiles($module)) {
                continue;
            }
            $config = self::getModuleConfig($module);
            if (!empty($config['enable'])) {
                $seeders[] = self::getModuleSeedersClass($config['directory'] ?? $module);
            }
        }
        return Arr::flatten($seeders);
    }

    public static function getModulesNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleProviderNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\' . 'Providers' . '\\';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleModelNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\' . 'Models' . '\\';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleServiceProviderNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\' . 'Providers';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleSeederNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\' . 'database' . '\\' . 'seeders';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMiddlewareNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\' . 'Http' . '\\' . 'Middleware';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMigrationNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . '\\' . 'src' . '\\' . 'database' . '\\' . 'migrations';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function detectModulesName()
    {
        $modules = self::detectModules();
        $names = [];

        foreach ($modules as $module) {
            $names[] = config(Str::lower($module) . '.package_name');
        }
        return $names;// like BaseModule
    }

    public static function detectModulesWithManager(): array
    {
        return self::moduleDirectories();
    }

    public static function getModulesServiceProviderNameSpace(): array
    {
        $modules = self::detectModules();
        $serviceProviders = [];
        foreach ($modules as $dir) {
            $serviceProviders[] = "Kashefy" . '\\' . "Modules" . '\\' . $dir . '\\' . "src" . '\\' . "Providers" . '\\' . "BaseServiceProvider";
        }
        return $serviceProviders;
    }

    public static function getActivatedModulesServiceProvider(): array
    {
        $modules = self::detectActivatedModules();
        $serviceProviders = [];
        foreach ($modules as $dir) {
            $serviceProviders[] = "Kashefy" . '\\' . "Modules" . '\\' . $dir . '\\' . "src" . '\\' . "Providers" . '\\' . "BaseServiceProvider";
        }
        return $serviceProviders;
    }

    public static function getModulesServiceProviderWithManagerNameSpace(): array
    {
        $modules = self::detectModulesWithManager();
        $serviceProviders = [];
        foreach ($modules as $dir) {
            if ($dir == 'ModuleManagement') {
                $serviceProviders[] = ModuleManagerServiceProvider::class;
                continue;
            }
            $serviceProviders[] = "Kashefy" . '\\' . "Modules" . '\\' . $dir . '\\' . "src" . '\\' . "Providers" . '\\' . "BaseServiceProvider";
        }
        return $serviceProviders;
    }

    public static function getModuleManagerConfig()
    {
        return config('modulemanager');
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
            if (!File::exists(self::getModuleConfignDir($module) . DIRECTORY_SEPARATOR . 'config.php')) {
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

    public static function getModuleConfig($module_dir_name = null)
    {
        if (app()->runningUnitTests()) {
            return config(Str::lower($module_dir_name));
        }

        $configExists = File::exists(base_path('modules' . DIRECTORY_SEPARATOR . $module_dir_name . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php'));
        return (is_null($module_dir_name) || !$configExists) ? null : config(Str::lower($module_dir_name));
    }

    public static function setModuleConfigByKey($module_dir_name, $keys = '', $value = '')
    {
        if (app()->runningUnitTests()) {
            return config(Str::lower($module_dir_name));
        }
        if ($module_dir_name == null || !File::exists(base_path('modules' . DIRECTORY_SEPARATOR . $module_dir_name . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php'))) {
            return null;
        }
        return empty($keys) ? config(Str::lower($module_dir_name)) : config()->set(Str::lower($module_dir_name) . '.' . $keys, $value);
    }

    public static function detectActivatedModules(): array
    {
        $activated = [];
        foreach (self::detectModules() as $module) {
            if (self::moduleHasFiles($module) && self::isModuleActivated($module)) {
                $activated[] = $module;
            }
        }
        return $activated;
    }

    public static function getServiceProvidersModule($module): array
    {
        if (empty($module) || !self::moduleHasFiles($module)) {
            return [];
        }

        return self::isModuleActivated($module) ? [$module] : [];
    }

    public static function detectNotActivatedModules(): array
    {
        $notActivated = [];
        foreach (self::detectModules() as $module) {
            if (!self::isModuleActivated($module)) {
                $notActivated[] = $module;
            }
        }
        return $notActivated;
    }

    public static function removeModuleDirectory($directory)
    {
        if (!self::isValidModuleName($directory)) {
            return false;
        }

        return File::deleteDirectory(self::getModulesDir($directory));
    }
}
