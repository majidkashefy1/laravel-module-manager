<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Feature;

use Kashefy\Modules\ModuleManagement\Models\Module;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;

/**
 * Generates a real module with module:make and boots it the way a host application would.
 */
class GeneratedModuleTest extends TestCase
{
    private const PROVIDER = 'Kashefy\\Modules\\Blog\\src\\Providers\\BaseServiceProvider';

    private \Closure $autoloader;

    protected function setUp(): void
    {
        parent::setUp();

        // a host application maps "Kashefy\\Modules\\" to modules/ in its composer.json
        $modules = $this->modulePath();
        $this->autoloader = function (string $class) use ($modules) {
            $prefix = 'Kashefy\\Modules\\';
            if (!str_starts_with($class, $prefix) || str_starts_with($class, $prefix . 'ModuleManagement\\')) {
                return;
            }
            $file = $modules . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
        };
        spl_autoload_register($this->autoloader);
        $this->beforeApplicationDestroyed(fn () => spl_autoload_unregister($this->autoloader));
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('modulemanager.module_routes', [
            'middleware' => [],
            'admin_middleware' => [],
            'client_middleware' => [],
        ]);
    }

    private function generateBlogModule(string $status): void
    {
        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation('do you want continue?', 'yes')
            ->assertExitCode(0);

        $routes = $this->modulePath('Blog/src/routes/api/v1/user-api.php');
        $this->files->put($routes, str_replace(
            "Route::group(['prefix' => 'blog/', 'as' => 'blog.'], function () {",
            "Route::group(['prefix' => 'blog/', 'as' => 'blog.'], function () {\n"
            . "            Route::get('hello', fn () => ['locale' => app()->getLocale()])->name('hello');",
            $this->files->get($routes)
        ));

        Module::query()->create([
            'name' => 'blog module',
            'slug' => 'blog-module',
            'directory' => 'Blog',
            'description' => 'blog module description',
            'status' => $status,
        ]);

        // boot the module manager again, as on the next request after the module was created
        (new ModuleManagerServiceProvider($this->app))->boot();
    }

    public function test_active_module_is_loaded_and_serves_its_routes(): void
    {
        $this->generateBlogModule('1');

        $this->assertNotEmpty($this->app->getProviders(self::PROVIDER));
        $this->getJson('/fa/api/v1/user/auth/blog/hello')
            ->assertOk()
            ->assertExactJson(['locale' => 'fa']);
    }

    public function test_inactive_module_is_not_loaded(): void
    {
        $this->generateBlogModule('0');

        $this->assertEmpty($this->app->getProviders(self::PROVIDER));
        $this->getJson('/fa/api/v1/user/auth/blog/hello')->assertNotFound();
    }

    public function test_generated_routes_read_their_middleware_from_config(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation('do you want continue?', 'yes')
            ->assertExitCode(0);

        $this->assertStringContainsString(
            "config('modulemanager.module_routes.admin_middleware', [])",
            $this->files->get($this->modulePath('Blog/src/routes/api/v1/admin-api.php'))
        );
        $this->assertStringContainsString(
            "config('modulemanager.module_routes.client_middleware', [])",
            $this->files->get($this->modulePath('Blog/src/routes/api/v1/user-api.php'))
        );
    }
}
