<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Kashefy\Modules\ModuleManagement\Models\Module;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    public function test_modules_are_registered_from_their_config(): void
    {
        $this->makeModule('Blog');

        PackageManagerProvider::registerModules();

        $module = Module::query()->find('blog-module');
        $this->assertNotNull($module);
        $this->assertSame('Blog', $module->directory);
        $this->assertSame('blog module description', $module->description);
    }

    public function test_new_modules_are_activated_by_default(): void
    {
        $this->makeModule('Blog');

        PackageManagerProvider::registerModules();

        $this->assertSame('1', (string) Module::query()->find('blog-module')->status);
    }

    public function test_new_modules_stay_inactive_when_auto_activation_is_off(): void
    {
        config()->set('modulemanager.auto_activate', false);
        $this->makeModule('Blog');

        PackageManagerProvider::registerModules();

        $this->assertSame('0', (string) Module::query()->find('blog-module')->status);
        $this->assertSame([], PackageManagerProvider::detectActivatedModules());
    }

    public function test_auto_activation_does_not_change_existing_modules(): void
    {
        $this->makeModule('Blog');
        PackageManagerProvider::registerModules();

        config()->set('modulemanager.auto_activate', false);
        $this->makeModule('Blog', ['description' => 'changed']);
        PackageManagerProvider::registerModules();

        $this->assertSame('1', (string) Module::query()->find('blog-module')->status);
    }

    public function test_registering_unchanged_modules_does_not_write(): void
    {
        $this->makeModule('Blog');
        $this->makeModule('Shop');
        PackageManagerProvider::registerModules();
        PackageManagerProvider::flushModuleRecords();

        DB::enableQueryLog();
        PackageManagerProvider::registerModules();
        $writes = array_filter(
            DB::getQueryLog(),
            fn (array $query) => preg_match('/^\s*(insert|update|delete)/i', $query['query'])
        );

        $this->assertSame([], array_values($writes));
    }

    public function test_changed_description_is_updated(): void
    {
        $this->makeModule('Blog');
        PackageManagerProvider::registerModules();

        $this->makeModule('Blog', ['description' => 'new description']);
        PackageManagerProvider::registerModules();

        $this->assertSame('new description', Module::query()->find('blog-module')->description);
    }

    public function test_removed_modules_are_deleted(): void
    {
        $this->makeModule('Blog');
        $this->makeModule('Shop');
        PackageManagerProvider::registerModules();

        $this->files->deleteDirectory($this->modulePath('Shop'));
        PackageManagerProvider::registerModules();

        $this->assertSame(['blog-module'], Module::query()->pluck('slug')->all());
    }

    public function test_activation_state_comes_from_the_database(): void
    {
        $this->makeModule('Blog');
        $this->makeModule('Shop');
        $this->makeModule('Wiki');
        PackageManagerProvider::registerModules();
        Module::query()->whereKey('shop-module')->update(['status' => '0']);
        PackageManagerProvider::flushModuleRecords();

        $this->assertEqualsCanonicalizing(['Blog', 'Wiki'], PackageManagerProvider::detectActivatedModules());
        $this->assertSame(['Shop'], PackageManagerProvider::detectNotActivatedModules());
    }

    public function test_modules_without_a_database_record_are_not_active(): void
    {
        $this->makeModule('Blog');

        $this->assertSame([], PackageManagerProvider::detectActivatedModules());
        $this->assertSame(['Blog'], PackageManagerProvider::detectNotActivatedModules());
        $this->assertSame([], PackageManagerProvider::getServiceProvidersModule('Blog'));
    }

    public function test_activation_queries_the_database_once(): void
    {
        foreach (['Blog', 'Shop', 'Wiki', 'Docs'] as $module) {
            $this->makeModule($module);
        }
        PackageManagerProvider::registerModules();
        PackageManagerProvider::flushModuleRecords();

        DB::enableQueryLog();
        PackageManagerProvider::detectActivatedModules();
        PackageManagerProvider::detectNotActivatedModules();

        $reads = array_filter(
            DB::getQueryLog(),
            fn (array $query) => preg_match('/from\s+["`]?modules["`]?/i', $query['query'])
        );
        $this->assertCount(1, $reads);
    }

    public function test_service_provider_class_names_use_backslashes(): void
    {
        $this->makeModule('Blog');
        PackageManagerProvider::registerModules();
        PackageManagerProvider::flushModuleRecords();

        $this->assertSame(
            ['Kashefy\\Modules\\Blog\\src\\Providers\\BaseServiceProvider'],
            PackageManagerProvider::getActivatedModulesServiceProvider()
        );
        $this->assertSame(
            'Kashefy\\Modules\\Blog\\src\\database\\seeders',
            PackageManagerProvider::getModuleSeederNameSpace('Blog')
        );
    }
}
