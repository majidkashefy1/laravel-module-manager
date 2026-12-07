<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Kashefy\Modules\ModuleManagement\Http\Middleware\SetLocaleFromRoute;
use Kashefy\Modules\ModuleManagement\Models\Module;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;
use ZipArchive;

class ModuleApiTest extends TestCase
{
    private function createModule(string $directory, string $status = '1'): Module
    {
        $config = $this->makeModule($directory);

        return Module::query()->create([
            'name' => $config['package_name'],
            'slug' => str($config['package_name'])->slug()->toString(),
            'directory' => $directory,
            'description' => $config['description'],
            'status' => $status,
        ]);
    }

    private function url(string $name, array $parameters = []): string
    {
        return route($name, array_merge(['locale' => 'en'], $parameters));
    }

    public function test_routes_use_the_configured_prefix_and_middleware(): void
    {
        $route = Route::getRoutes()->getByName('admin.modules.get.all');

        $this->assertNotNull($route);
        $this->assertSame('{locale}/api/v1/admin/auth/modules', $route->uri());
        $this->assertContains(self::TEST_MIDDLEWARE, $route->gatherMiddleware());
        $this->assertContains(SetLocaleFromRoute::class, $route->gatherMiddleware());
        $this->assertNotContains('auth:admin', $route->gatherMiddleware());

        foreach (['get.single', 'active.single', 'inactive.single', 'uninstall.single', 'install.single'] as $name) {
            $this->assertNotNull(Route::getRoutes()->getByName('admin.modules.' . $name), $name);
        }
    }

    public function test_list_modules(): void
    {
        $this->createModule('Blog');
        $this->createModule('Shop', '0');

        $this->getJson($this->url('admin.modules.get.all'))
            ->assertOk()
            ->assertJson([
                'message' => 'All modules have been displayed.',
                'status' => 200,
                'error' => false,
            ])
            ->assertJsonCount(2, 'results');
    }

    public function test_show_single_module(): void
    {
        $module = $this->createModule('Blog');

        $this->getJson($this->url('admin.modules.get.single', ['slug' => $module->slug]))
            ->assertOk()
            ->assertJsonPath('results.slug', 'blog-module')
            ->assertJsonPath('results.name', 'blog module');
    }

    public function test_unknown_module_returns_404(): void
    {
        $this->getJson($this->url('admin.modules.get.single', ['slug' => 'missing']))
            ->assertNotFound()
            ->assertJson(['status' => 404, 'error' => true, 'message' => 'This module does not exist.']);

        $this->postJson($this->url('admin.modules.active.single', ['slug' => 'missing']))->assertNotFound();
        $this->postJson($this->url('admin.modules.inactive.single', ['slug' => 'missing']))->assertNotFound();
        $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => 'missing']))->assertNotFound();
    }

    public function test_activate_and_deactivate_module(): void
    {
        $module = $this->createModule('Blog', '0');

        $this->postJson($this->url('admin.modules.active.single', ['slug' => $module->slug]))
            ->assertOk()
            ->assertJsonPath('results.status', '1');
        $this->assertSame('1', (string) $module->fresh()->status);

        $this->postJson($this->url('admin.modules.inactive.single', ['slug' => $module->slug]))
            ->assertOk()
            ->assertJsonPath('results.status', '0');
        $this->assertSame('0', (string) $module->fresh()->status);
    }

    public function test_module_with_dependencies_cannot_be_uninstalled(): void
    {
        $module = $this->createModule('Blog');
        config()->set('blog.dependencies', ['Shop']);

        $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => $module->slug]))
            ->assertStatus(400)
            ->assertJsonPath('results.dependencies', ['Shop']);

        $this->assertDirectoryExists($this->modulePath('Blog'));
        $this->assertNotNull($module->fresh());
    }

    public function test_uninstall_removes_directory_and_record(): void
    {
        $module = $this->createModule('Blog');

        $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => $module->slug]))
            ->assertOk()
            ->assertJsonPath('message', 'The module was uninstalled.');

        $this->assertDirectoryDoesNotExist($this->modulePath('Blog'));
        $this->assertNull($module->fresh());
    }

    private function addMigration(string $module, string $table, string $down): void
    {
        $dir = $this->modulePath($module . '/src/database/migrations');
        $this->files->ensureDirectoryExists($dir);
        $this->files->put($dir . '/2024_01_01_000000_create_' . $table . '_table.php', <<<PHP
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('{$table}', fn (Blueprint \$table) => \$table->id()); }
    public function down(): void { {$down} }
};
PHP);
        $this->artisan('module:table-migrate', ['module' => $module])->assertSuccessful();
        $this->assertTrue(Schema::hasTable($table));
    }

    public function test_uninstall_drops_the_module_tables(): void
    {
        $module = $this->createModule('Blog');
        $this->addMigration('Blog', 'blog_posts', "Schema::dropIfExists('blog_posts');");

        $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => $module->slug]))->assertOk();

        $this->assertFalse(Schema::hasTable('blog_posts'));
        $this->assertSame([], $this->files->directories($this->modulePath()));
    }

    public function test_failed_table_drop_leaves_the_module_installed(): void
    {
        // own module name: the migrator caches migration files by path for the whole test process
        $module = $this->createModule('Shop');
        $this->addMigration('Shop', 'shop_orders', "throw new RuntimeException('drop failed');");

        $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => $module->slug]))->assertStatus(500);

        $this->assertDirectoryExists($this->modulePath('Shop/src/database/migrations'));
        $this->assertDirectoryDoesNotExist($this->modulePath('.uninstalling-Shop'));
        $this->assertNotNull($module->fresh());
        $this->assertTrue(Schema::hasTable('shop_orders'));
    }

    public function test_tables_are_kept_when_the_module_directory_cannot_be_removed(): void
    {
        $module = $this->createModule('Wiki');
        $this->addMigration('Wiki', 'wiki_pages', "Schema::dropIfExists('wiki_pages');");
        // e.g. a file in the module is locked
        File::partialMock()->shouldReceive('moveDirectory')->once()->andReturnFalse();

        $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => $module->slug]))->assertStatus(500);

        $this->assertTrue(Schema::hasTable('wiki_pages'));
        $this->assertDirectoryExists($this->modulePath('Wiki/src'));
        $this->assertNotNull($module->fresh());
    }

    public function test_uninstall_hook_runs_before_the_module_directory_is_deleted(): void
    {
        $module = $this->createModule('Hooked');
        $src = $this->modulePath('Hooked/src');
        $namespace = 'Kashefy\\Modules\\Hooked\\src';
        $this->files->ensureDirectoryExists($src . '/Services');
        $this->files->ensureDirectoryExists($src . '/Facades');
        $this->files->put($src . '/Services/InstallModuleService.php', "<?php namespace {$namespace}\\Services; class InstallModuleService { public function uninstall() {} }");
        $this->files->put($src . '/Facades/InstallModuleFacade.php', "<?php namespace {$namespace}\\Facades; class InstallModuleFacade { public static function uninstall(\$name) { \$GLOBALS['uninstalled'] = \$name; } }");

        // the module's classes load from its directory, as the host's composer autoloader would
        $autoload = function (string $class) use ($namespace, $src) {
            if (str_starts_with($class, $namespace . '\\')) {
                $file = $src . '/' . str_replace('\\', '/', substr($class, strlen($namespace) + 1)) . '.php';
                if (is_file($file)) {
                    require $file;
                }
            }
        };
        spl_autoload_register($autoload);

        try {
            $this->postJson($this->url('admin.modules.uninstall.single', ['slug' => $module->slug]))->assertOk();
        } finally {
            spl_autoload_unregister($autoload);
        }

        $this->assertSame('Hooked', $GLOBALS['uninstalled'] ?? null);
        $this->assertDirectoryDoesNotExist($this->modulePath('Hooked'));
    }

    public function test_locale_prefix_sets_the_application_locale(): void
    {
        $module = $this->createModule('Blog');

        $this->getJson(route('admin.modules.get.single', ['locale' => 'fa', 'slug' => $module->slug]))
            ->assertOk()
            ->assertJsonPath('message', 'نمایش ماژول انجام شد.');
    }

    public function test_install_rejects_invalid_names(): void
    {
        $this->postJson($this->url('admin.modules.install.single', ['name' => 'bad.name']))
            ->assertStatus(422);
    }

    public function test_install_reports_missing_archive(): void
    {
        $this->postJson($this->url('admin.modules.install.single', ['name' => 'Shop']))
            ->assertNotFound();
    }

    public function test_install_extracts_archive(): void
    {
        $this->files->ensureDirectoryExists($this->app->basePath('install'));
        $zip = new ZipArchive();
        $zip->open($this->app->basePath('install/Shop.zip'), ZipArchive::CREATE);
        $zip->addFromString('Shop/src/config/config.php', "<?php return ['package_name' => 'shop module', 'directory' => 'Shop'];");
        $zip->close();

        $this->postJson($this->url('admin.modules.install.single', ['name' => 'Shop']))
            ->assertOk()
            ->assertJsonPath('message', 'Module installed.');

        $this->assertFileExists($this->modulePath('Shop/src/config/config.php'));
    }

    public function test_install_rejects_archives_that_escape_the_modules_directory(): void
    {
        $this->files->ensureDirectoryExists($this->app->basePath('install'));
        $zip = new ZipArchive();
        $zip->open($this->app->basePath('install/Evil.zip'), ZipArchive::CREATE);
        $zip->addFromString('Evil/src/config/config.php', '<?php return [];');
        $zip->addFromString('../escaped.php', '<?php');
        $zip->close();

        $this->postJson($this->url('admin.modules.install.single', ['name' => 'Evil']))
            ->assertStatus(422);

        $this->assertDirectoryDoesNotExist($this->modulePath('Evil'));
        $this->assertFileDoesNotExist($this->app->basePath('escaped.php'));
    }
}
