<?php

namespace Kashefy\Modules\ModuleManagement\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\Http\Middleware\SetLocaleFromRoute;
use Kashefy\Modules\ModuleManagement\Repositories\Eloquent\BaseRepository;
use Kashefy\Modules\ModuleManagement\Repositories\Eloquent\PackageManagerRepository;
use Kashefy\Modules\ModuleManagement\Repositories\EloquentRepositoryInterface;
use Kashefy\Modules\ModuleManagement\Repositories\PackageManagerRepositoryInterface;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;

class ModuleManagerServiceProvider extends ServiceProvider
{
    private static array $repositoryBinds = [
        [PackageManagerRepositoryInterface::class => PackageManagerRepository::class],
    ];

    /**
     * Absolute path inside the package's src directory.
     */
    public static function packagePath(string $path = ''): string
    {
        $base = dirname(__DIR__);

        return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($path, '\\/');
    }

    public function register()
    {
        $this->mergeConfigFrom(self::packagePath('config/manager.php'), 'modulemanager');

//        if ($this->app->runningInConsole()) {
        $this->app->register(ConsoleServiceProvider::class);
//        }

        $this->app->register(SettingServiceProvider::class);
        $this->app->register(EventServiceProvider::class);

        if ($this->app->runningUnitTests()) {
            $this->app->register(UnitTestServiceProvider::class);
        }

//        client repository
        $this->repositoryBind();
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                self::packagePath('config/manager.php') => config_path('modulemanager.php'),
            ], 'config');
        }

        $this->defineAbility();

        if (!$this->app->routesAreCached()) {
            $this->getRoutes();
        }

        $this->loadMigrationsFrom(self::packagePath('database/migrations'));
        //register another modules config
        $this->mergeModulesConfig();
        $this->registerMiddlewares();
        $this->registerTranslationFiles(config('modulemanager')['directory']);

        $this->registerViews(config('modulemanager')['directory'], self::packagePath('resources/views'));

        // register all modules from modules directory
        if (PackageManagerProvider::modulesTableExists()) {
            PackageManagerProvider::registerModules();
            // add modules service provider
            $this->registerModulesServiceProvider();
        }

    }

    /**
     * Registers every module's provider, active or not. No longer called during boot,
     * because it made deactivating a module ineffective.
     *
     * @deprecated
     */
    public function registerModulesProvider()
    {
        $providers = PackageManagerProvider::getModulesServiceProviderClass();
        foreach ($providers as $provider) {
            $this->app->register($provider);
        }
    }

    public function registerViews($module_dir, $view_dir)
    {
        $this->loadViewsFrom($view_dir, PackageManagerProvider::getModuleLowerName($module_dir));
    }


    private function getRoutes(): void
    {
//            for users routes
        Route::prefix(config('modulemanager.routes.prefix'))
            ->middleware(self::routeMiddleware())
            ->group(self::packagePath('routes/v1/api.php'));
    }

    /**
     * Middleware of the module manager API: the configured middleware, then the
     * ability check, then the locale handling.
     */
    public static function routeMiddleware(): array
    {
        $middleware = config('modulemanager.routes.middleware', []);

        $ability = config('modulemanager.routes.ability');
        if (!empty($ability)) {
            $middleware[] = 'can:' . $ability;
        }

        $middleware[] = SetLocaleFromRoute::class;

        return $middleware;
    }

    /**
     * Deny the management ability unless the application defines it.
     * Application providers boot after package providers and may redefine it.
     */
    private function defineAbility(): void
    {
        $ability = config('modulemanager.routes.ability');

        if (!empty($ability) && !Gate::has($ability)) {
            Gate::define($ability, fn ($user = null) => false);
        }
    }

    // bind repositories
    private function repositoryBind(): void
    {
        $this->app->bind(EloquentRepositoryInterface::class, BaseRepository::class);
        foreach (self::$repositoryBinds as $clientBind) {
            $this->app->bind(array_key_first($clientBind), array_values($clientBind)[0]);
        }
    }

    private function registerModulesServiceProvider(): void
    {
        foreach (PackageManagerProvider::getActivatedModulesServiceProvider() as $provider) {
            /*
             * TODO: activate it for more actions
             ModuleRegistered::dispatch($provider);
            */
            $this->app->register($provider);
        }
    }

    private function mergeModulesConfig()
    {
        $modules = PackageManagerProvider::detectModules();
        foreach ($modules as $module) {
            if (File::exists(PackageManagerProvider::getModuleConfignDir($module) . DIRECTORY_SEPARATOR . 'config.php')) {
                $this->mergeConfigFrom(PackageManagerProvider::getModuleConfignDir($module) . DIRECTORY_SEPARATOR . 'config.php', Str::lower($module));
            }
        }
    }

    private function registerTranslationFiles($module_dir)
    {
        $this->loadTranslationsFrom(self::packagePath('resources/lang'), PackageManagerProvider::getModuleLowerName($module_dir));
    }

    private function registerMiddlewares()
    {
        $router = $this->app->make(Router::class);
        //register activated module middlewares
        $modules = PackageManagerProvider::getActivatedModules();
        foreach ($modules as $module) {
            $middlewares = PackageManagerProvider::getModuleMiddlewaresNameSpace($module);
            foreach ($middlewares as $middleware) {
                $name = (new $middleware)->getName();
                $router->aliasMiddleware($name, $middleware);
            }
        }

    }

}
