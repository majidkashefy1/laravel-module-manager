<?php

namespace Kashefy\Modules\ModuleManagement\src\Services;

use App\Traits\Api\v1\ResponseExceptionError;
use App\Traits\Api\v1\Responsible;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\src\Models\Module;

class PackageManagerProvider
{
    use Responsible, ResponseExceptionError;

    private static $moduleNameSpace = "Kashefy\\Modules\\ModuleManagement\\src\\Console\\Commands";

    public static function getModuleNameSpace()
    {
        return self::$moduleNameSpace;
    }

    public static function detectModules()
    {
        return array_values(array_diff(scandir(base_path() . DIRECTORY_SEPARATOR . 'modules'), array('..', '.', 'ModuleManagement')));// like BaseModule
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
        $modules = self::detectModules();
        if (empty($modules)) {
            return $activeModules;
        }
        foreach ($modules as $module) {
            if (empty(File::allFiles(self::getModulesDir($module)))) {
                continue;
            }
            $config = self::getModuleConfig($module);
            if ($config["enable"]) {
                $activeModules[] = $module;
            }
        }
        return Arr::flatten($activeModules);
    }

    public static function getModuleMiddlewaresNameSpace($module)
    {
        $middlewares = [];

        if (empty(File::allFiles(self::getModulesDir($module)))) {
            return $middlewares;
        }
        $config = self::getModuleConfig($module);
        $middlewares[] = self::getModuleMiddlewaresClass($config["directory"]);
        return Arr::flatten($middlewares);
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
//        base_path('modules' . DIRECTORY_SEPARATOR . 'ModuleManagement' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'manager.php')
        try {
            return self::getModulesDir($module_dir) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'config';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleRouteDir($module_dir)
    {
        try {
            return self::getModulesDir($module_dir) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . config('globals.api_version');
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
                $seeders[] = str_replace('/', config('globals.NAMESPACE_SEPARATOR'), self::getModuleSeederNameSpace($module_dir) . DIRECTORY_SEPARATOR . $f['filename']);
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
                $middlewares[] = self::getModuleMiddlewareNameSpace($module_dir) . config('globals.NAMESPACE_SEPARATOR') . $f['filename'];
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
                $seeders[] = self::getModuleSeederNameSpace($module_dir) . DIRECTORY_SEPARATOR . $f['filename'];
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
        $modules = self::detectModules();
        if (empty($modules)) {
            return $seeders;
        }
        foreach ($modules as $module) {
            if (empty(File::allFiles(self::getModulesDir($module)))) {
                continue;
            }
            $config = self::getModuleConfig($module);

            if ($config["enable"]) {
                $seeders[] = self::getModuleSeedersClass($config["directory"]);
            }
        }
        return Arr::flatten($seeders);
    }

    public static function getModulesNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR');
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleProviderNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR') . 'Providers' . config('globals.NAMESPACE_SEPARATOR');
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleModelNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR') . 'Models' . config('globals.NAMESPACE_SEPARATOR');
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleServiceProviderNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR') . 'Providers';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleSeederNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR') . 'database' . config('globals.NAMESPACE_SEPARATOR') . 'seeders';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMiddlewareNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR') . 'Http' . config('globals.NAMESPACE_SEPARATOR') . 'Middleware';
        } catch (\Exception $e) {
            return self::handleError($e);
        }
    }

    public static function getModuleMigrationNameSpace($module = null)
    {
        try {
            $managerConfig = self::getModuleManagerConfig();
            return $managerConfig['psr-4'] . $module . config('globals.NAMESPACE_SEPARATOR') . 'src' . config('globals.NAMESPACE_SEPARATOR') . 'database' . config('globals.NAMESPACE_SEPARATOR') . 'migrations';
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

    public static function detectModulesWithManager()
    {
        return array_values(array_diff(scandir(base_path() . DIRECTORY_SEPARATOR . 'modules'), array('..', '.')));// like BaseModule
    }

    public static function getModulesServiceProviderNameSpace(): array
    {
        $modules = self::detectModules();
        $serviceProviders = [];
        foreach ($modules as $dir) {
            $serviceProviders[] = "Kashefy" . config('globals.NAMESPACE_SEPARATOR') . "Modules" . config('globals.NAMESPACE_SEPARATOR') . $dir . config('globals.NAMESPACE_SEPARATOR') . "src" . config('globals.NAMESPACE_SEPARATOR') . "Providers" . config('globals.NAMESPACE_SEPARATOR') . "BaseServiceProvider";
        }
        return $serviceProviders;
    }

    public static function getActivatedModulesServiceProvider(): array
    {
        $modules = self::detectActivatedModules();
        $serviceProviders = [];
        foreach ($modules as $dir) {
            $serviceProviders[] = "Kashefy" . config('globals.NAMESPACE_SEPARATOR') . "Modules" . config('globals.NAMESPACE_SEPARATOR') . $dir . config('globals.NAMESPACE_SEPARATOR') . "src" . config('globals.NAMESPACE_SEPARATOR') . "Providers" . config('globals.NAMESPACE_SEPARATOR') . "BaseServiceProvider";
        }
        return $serviceProviders;
    }


    public static function getModulesServiceProviderWithManagerNameSpace(): array
    {
        $modules = self::detectModulesWithManager();
        $serviceProviders = [];
        foreach ($modules as $dir) {
            if ($dir == 'ModuleManagement') {
                $serviceProviders[] = "Kashefy" . config('globals.NAMESPACE_SEPARATOR') . "Modules" . config('globals.NAMESPACE_SEPARATOR') . $dir . config('globals.NAMESPACE_SEPARATOR') . "src" . config('globals.NAMESPACE_SEPARATOR') . "Providers" . config('globals.NAMESPACE_SEPARATOR') . "ModuleManagerServiceProvider";
                continue;
            }
            $serviceProviders[] = "Kashefy" . config('globals.NAMESPACE_SEPARATOR') . "Modules" . config('globals.NAMESPACE_SEPARATOR') . $dir . config('globals.NAMESPACE_SEPARATOR') . "src" . config('globals.NAMESPACE_SEPARATOR') . "Providers" . config('globals.NAMESPACE_SEPARATOR') . "BaseServiceProvider";
        }
        return $serviceProviders;
    }

    public static function getModuleManagerConfig()
    {
        return config('modulemanager');
    }

    public static function registerModules()
    {
        self::destroyRemovedModules();
        foreach (self::detectModules() as $module) {
            if (!File::exists(base_path('modules' . DIRECTORY_SEPARATOR . $module . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php'))) {
                continue;
            }
            $name = config(Str::lower($module) . '.package_name');
            $slug = Str::slug($name);
            $directory = config(Str::lower($module) . '.directory');
            $desc = config(Str::lower($module) . '.description');
            if (!is_null(Module::query()->find($slug))) {
                Module::query()->where('slug', $slug)->update([
                    'directory' => $directory,
                    'description' => $desc,
                ]);
            } else {
                Module::query()->create([
                    'name' => $name,
                    'directory' => $directory,
                    'description' => $desc,
                    'slug' => $slug,
                ]);
            }
        }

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
        $modules = self::detectModules();

        if (empty($modules)) {
            return $activated;
        }

        foreach ($modules as $module) {
            if (empty(File::allFiles(self::getModulesDir($module)))) {
                continue;
            }
            $config = self::getModuleConfig($module);
            $slug = Str::slug($config["package_name"]);
            $moduleTable = Module::find($slug);
            !is_null($moduleTable) && $moduleTable->status == 1 ? $activated[] = $module : false;

        }
        return $activated;
    }

    public static function getServiceProvidersModule($module): array
    {
        $activated = [];

        if (empty($module) || empty(File::allFiles(self::getModulesDir($module)))) {
            return $activated;
        }

        $config = self::getModuleConfig($module);
        $slug = Str::slug($config["package_name"]);
        $moduleTable = Module::find($slug);
        !is_null($moduleTable) && $moduleTable->status == 1 ? $activated[] = $module : false;


        return $activated;
    }

    public static function detectNotActivatedModules(): array
    {
        $notActivated = [];
        $modules = self::detectModules();
        foreach ($modules as $module) {
            $config = self::getModuleConfig($module);
            $slug = Str::slug($config["package_name"]);
            $moduleTable = Module::find($slug);
            $moduleTable->status == 0 ? $notActivated[] = $module : false;
        }
        return $notActivated;
    }

    protected static function destroyRemovedModules(): void
    {
        $modulesName = self::detectModulesName();
        // remove deleted module from database
        Module::query()->whereNotIn('name', $modulesName)->delete();
    }

    public static function removeModuleDirectory($directory)
    {
        return File::deleteDirectory(self::getModulesDir($directory));
    }
}
