<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Schema;
use Kashefy\Modules\ModuleManagement\Models\Module;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;

class ConsoleCommandsTest extends TestCase
{
    private const CONFIRM = 'do you want continue?';

    public function test_module_make_scaffolds_a_module(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(0);

        $provider = $this->modulePath('Blog/src/Providers/BaseServiceProvider.php');
        $this->assertFileExists($provider);
        $this->assertStringContainsString('namespace Kashefy\\Modules\\Blog\\src\\Providers;', file_get_contents($provider));

        foreach (config('modulemanager.stubs.files') as $file) {
            $this->assertFileExists($this->modulePath('Blog/' . $file));
        }

        $config = require $this->modulePath('Blog/src/config/config.php');
        $this->assertSame('Blog', $config['directory']);
        $this->assertSame('blog module', $config['package_name']);
    }

    public function test_generated_files_have_no_placeholders_and_valid_syntax(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(0);

        foreach ($this->files->allFiles($this->modulePath('Blog')) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $contents = $file->getContents();
            $this->assertDoesNotMatchRegularExpression('/\$[A-Z_]+\$/', $contents, $file->getPathname());
            $this->assertDoesNotMatchRegularExpression('/^namespace [^;]*\//m', $contents, $file->getPathname());

            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $code);
            $this->assertSame(0, $code, implode("\n", $output));
        }
    }

    public function test_module_make_fails_when_module_exists(): void
    {
        $this->files->ensureDirectoryExists($this->modulePath('Blog'));

        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(1);
    }

    public function test_module_make_can_be_cancelled(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation(self::CONFIRM, 'no')
            ->assertExitCode(1);

        $this->assertDirectoryDoesNotExist($this->modulePath('Blog'));
    }

    public function test_module_rename(): void
    {
        $this->artisan('module:make', ['name' => ['Blog']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(0);

        $this->artisan('module:rename', ['name' => ['Blog', 'News']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(0);

        $this->assertDirectoryDoesNotExist($this->modulePath('Blog'));
        $provider = file_get_contents($this->modulePath('News/src/Providers/BaseServiceProvider.php'));
        $this->assertStringContainsString('namespace Kashefy\\Modules\\News\\src\\Providers;', $provider);
        $this->assertStringNotContainsString('Blog', $provider);
    }

    public function test_module_rename_replaces_whole_words_only(): void
    {
        $this->makeModule('Blog');
        $file = $this->modulePath('Blog/src/Models/Post.php');
        $this->files->ensureDirectoryExists(dirname($file));
        $this->files->put($file, '<?php namespace Kashefy\\Modules\\Blog\\src\\Models; class BlogPost {} // Blogger');

        $this->artisan('module:rename', ['name' => ['Blog', 'News']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(0);

        $this->assertSame(
            '<?php namespace Kashefy\\Modules\\News\\src\\Models; class BlogPost {} // Blogger',
            file_get_contents($this->modulePath('News/src/Models/Post.php'))
        );
    }

    public function test_module_rename_keeps_the_database_record_and_its_status(): void
    {
        $this->makeModule('Blog', ['package_name' => 'Blog module']);
        Module::query()->create(['name' => 'Blog module', 'slug' => 'blog-module', 'directory' => 'Blog', 'status' => '0']);

        $this->artisan('module:rename', ['name' => ['Blog', 'News']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(0);

        $record = Module::query()->sole();
        $this->assertSame(['News module', 'news-module', 'News', '0'], [$record->name, $record->slug, $record->directory, (string) $record->status]);
    }

    public function test_module_rename_changes_nothing_when_the_directory_cannot_be_moved(): void
    {
        $this->makeModule('Blog');
        $config = file_get_contents($this->modulePath('Blog/src/config/config.php'));
        $this->app->instance(Filesystem::class, \Mockery::mock(Filesystem::class)->makePartial()
            ->shouldReceive('moveDirectory')->once()->andReturnFalse()->getMock());

        $this->artisan('module:rename', ['name' => ['Blog', 'News']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(1);

        $this->assertSame($config, file_get_contents($this->modulePath('Blog/src/config/config.php')));
    }

    public function test_module_rename_fails_for_unknown_module(): void
    {
        $this->artisan('module:rename', ['name' => ['Blog', 'News']])
            ->expectsConfirmation(self::CONFIRM, 'yes')
            ->assertExitCode(1);
    }

    public function test_table_migrate_and_drop_run_the_module_migrations(): void
    {
        $dir = $this->modulePath('Blog/src/database/migrations');
        $this->files->ensureDirectoryExists($dir);
        $this->files->put($dir . '/2024_01_01_000000_create_blog_posts_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
PHP);

        $this->artisan('module:table-migrate', ['module' => 'Blog'])->assertExitCode(0);
        $this->assertTrue(Schema::hasTable('blog_posts'));

        $this->artisan('module:table-drop', ['module' => 'Blog'])->assertExitCode(0);
        $this->assertFalse(Schema::hasTable('blog_posts'));
    }

    public function test_table_commands_reject_invalid_module_names(): void
    {
        $this->artisan('module:table-migrate', ['module' => '../Blog'])->assertExitCode(1);
        $this->artisan('module:table-drop', ['module' => '../Blog'])->assertExitCode(1);
    }
}
