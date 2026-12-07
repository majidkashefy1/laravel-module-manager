<?php

namespace Kashefy\Modules\ModuleManagement\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Gate;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    public const TEST_MIDDLEWARE = 'module-manager-test';

    /**
     * Grant the module management ability to everyone, so feature tests can call the API.
     */
    protected bool $allowModuleManagement = true;

    protected Filesystem $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->app['router']->aliasMiddleware(self::TEST_MIDDLEWARE, SubstituteBindings::class);
        if ($this->allowModuleManagement) {
            Gate::define('manage-modules', fn ($user = null) => true);
        }

        $this->beforeApplicationDestroyed(function () {
            $this->files->deleteDirectory($this->app->basePath('modules'));
            $this->files->deleteDirectory($this->app->basePath('install'));
            PackageManagerProvider::flushModuleRecords();
        });
    }

    protected function getPackageProviders($app): array
    {
        return [ModuleManagerServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // no authentication in feature tests; AuthorizationTest covers it
        $app['config']->set('modulemanager.routes', [
            'prefix' => '{locale}/api/v1',
            'middleware' => [self::TEST_MIDDLEWARE],
            'ability' => 'manage-modules',
        ]);

        (new Filesystem())->ensureDirectoryExists($app->basePath('modules'));
    }

    /**
     * Create a module directory with a config file, as module:make would.
     */
    protected function makeModule(string $directory, array $config = []): array
    {
        $config = array_merge([
            'enable' => true,
            'package_name' => strtolower($directory) . ' module',
            'description' => strtolower($directory) . ' module description',
            'directory' => $directory,
            'dependencies' => [],
        ], $config);

        $path = $this->app->basePath('modules/' . $directory . '/src/config');
        $this->files->ensureDirectoryExists($path);
        $this->files->put($path . '/config.php', '<?php return ' . var_export($config, true) . ';');

        config()->set(strtolower($directory), $config);

        return $config;
    }

    protected function modulePath(string $path = ''): string
    {
        return $this->app->basePath('modules' . ($path === '' ? '' : '/' . $path));
    }
}
