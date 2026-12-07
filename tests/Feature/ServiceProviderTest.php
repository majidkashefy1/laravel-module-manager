<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Kashefy\Modules\ModuleManagement\events\ModuleRegistered;
use Kashefy\Modules\ModuleManagement\Providers\EventServiceProvider;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_package_path_points_at_the_src_directory(): void
    {
        $this->assertFileExists(ModuleManagerServiceProvider::packagePath('config/manager.php'));
        $this->assertFileExists(ModuleManagerServiceProvider::packagePath('Providers/ModuleManagerServiceProvider.php'));
        $this->assertSame(
            ModuleManagerServiceProvider::packagePath() . DIRECTORY_SEPARATOR . 'routes',
            ModuleManagerServiceProvider::packagePath('/routes')
        );
    }

    public function test_package_config_is_merged(): void
    {
        $this->assertSame('ModuleManagement', config('modulemanager.directory'));
        $this->assertSame('v1', config('modulemanager.api_version'));
        $this->assertSame('Kashefy\\Modules\\', config('modulemanager.psr-4'));
        $this->assertDirectoryExists(config('modulemanager.stubs.path'));
    }

    public function test_config_can_be_published(): void
    {
        $paths = ServiceProvider::pathsToPublish(ModuleManagerServiceProvider::class, 'config');

        $this->assertSame(
            [ModuleManagerServiceProvider::packagePath('config/manager.php') => config_path('modulemanager.php')],
            $paths
        );
    }

    public function test_migrations_are_loaded(): void
    {
        $this->assertTrue(Schema::hasTable('modules'));
    }

    public function test_translations_are_loaded(): void
    {
        $this->assertSame('All modules have been displayed.', __('modulemanagement::admin.getAll'));
        $this->assertSame('Something went wrong. Please try again later.', __('modulemanagement::admin.servererror'));
    }

    public function test_console_commands_are_registered(): void
    {
        $commands = array_keys(Artisan::all());

        foreach (['module:make', 'module:rename', 'module:table-migrate', 'module:table-drop'] as $command) {
            $this->assertContains($command, $commands);
        }
    }

    public function test_only_the_package_listener_is_registered(): void
    {
        $this->assertTrue(Event::hasListeners(ModuleRegistered::class));
        $this->assertFalse((new EventServiceProvider($this->app))->shouldDiscoverEvents());
    }

    public function test_an_unreachable_database_is_treated_as_no_modules_table(): void
    {
        config()->set('database.connections.broken', [
            'driver' => 'sqlite',
            'database' => '/nonexistent/directory/database.sqlite',
            'prefix' => '',
        ]);
        config()->set('database.default', 'broken');
        PackageManagerProvider::flushModuleRecords();

        $this->assertFalse(PackageManagerProvider::modulesTableExists());
        $this->assertTrue(PackageManagerProvider::moduleRecords()->isEmpty());

        config()->set('database.default', 'testing');
    }

    public function test_application_boots_without_a_modules_directory(): void
    {
        $this->files->deleteDirectory($this->modulePath());
        $this->assertDirectoryDoesNotExist($this->modulePath());

        $this->assertSame([], PackageManagerProvider::detectModules());
        $this->assertSame([], PackageManagerProvider::getActivatedModules());
        $this->assertSame([], PackageManagerProvider::getModulesServiceProviderClass());
    }
}
