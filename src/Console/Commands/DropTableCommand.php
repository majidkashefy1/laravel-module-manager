<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;

class DropTableCommand extends Command
{
    /**
     * The console command name.
     * --force is accepted for backwards compatibility; the rollback always runs non-interactively.
     *
     * @var string
     */
    protected $signature = 'module:table-drop {module} {--force}';

    protected $description = 'Roll back every migration of a module.';

    public function handle(): int
    {
        $module = (string) $this->argument('module');

        if (!PackageManagerProvider::isValidModuleName($module)) {
            $this->error('Invalid module name: ' . $module);
            return self::FAILURE;
        }

        $path = PackageManagerProvider::getModuleMigrationDir($module);
        if (!File::isDirectory($path)) {
            $this->info('The module has no migrations.');
            return self::SUCCESS;
        }

        // migrate:reset rolls back every batch that ran migrations from this path,
        // migrate:rollback would only undo the latest batch.
        $exitCode = $this->call('migrate:reset', ['--path' => $path, '--realpath' => true, '--force' => true]);

        return $exitCode === 0 ? self::SUCCESS : self::FAILURE;
    }
}
