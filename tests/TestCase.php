<?php

namespace Kashefy\Modules\ModuleManagement\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    public const TEST_MIDDLEWARE = 'module-manager-test';

    protected Filesystem $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->app['router']->aliasMiddleware(self::TEST_MIDDLEWARE, SubstituteBindings::class);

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

        // the host application's middleware aliases (pcm, admin, auth:admin) do not exist here
        $app['config']->set('modulemanager.routes', [
            'prefix' => '{locale}/api/v1',
            'middleware' => [self::TEST_MIDDLEWARE],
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
