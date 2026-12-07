<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Kashefy\Modules\ModuleManagement\Http\Middleware\SetLocaleFromRoute;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;

class AuthorizationTest extends TestCase
{
    protected bool $allowModuleManagement = false;

    private const URL = '/en/api/v1/admin/auth/modules';

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // session authentication stands in for sanctum, which is not installed here
        $app['config']->set('modulemanager.routes.middleware', ['api', 'auth']);
    }

    private function actingAsUser(): void
    {
        $this->actingAs(new GenericUser(['id' => 1, 'name' => 'admin']));
    }

    public function test_package_defaults_require_authentication_and_the_ability(): void
    {
        $config = require ModuleManagerServiceProvider::packagePath('config/manager.php');

        $this->assertSame(['api', 'auth:sanctum'], $config['routes']['middleware']);
        $this->assertSame('manage-modules', $config['routes']['ability']);
    }

    public function test_routes_check_the_ability_after_the_middleware(): void
    {
        $middleware = Route::getRoutes()->getByName('admin.modules.get.all')->gatherMiddleware();

        $this->assertSame(['api', 'auth', 'can:manage-modules', SetLocaleFromRoute::class], $middleware);
    }

    public function test_the_ability_check_can_be_disabled(): void
    {
        config()->set('modulemanager.routes.ability', null);

        $this->assertSame(['api', 'auth', SetLocaleFromRoute::class], ModuleManagerServiceProvider::routeMiddleware());
    }

    public function test_guests_are_rejected(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_the_package_denies_the_ability_by_default(): void
    {
        $this->actingAsUser();

        $this->assertTrue(Gate::has('manage-modules'));
        $this->getJson(self::URL)->assertForbidden();
    }

    public function test_the_application_can_grant_the_ability(): void
    {
        Gate::define('manage-modules', fn ($user) => $user->name === 'admin');
        $this->actingAsUser();

        $this->getJson(self::URL)->assertOk();
    }
}
