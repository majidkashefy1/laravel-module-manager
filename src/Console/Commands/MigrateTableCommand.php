<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;

class MigrateTableCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'module:table-migrate {module}';

    protected $description = 'Run the migrations of a module.';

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

        $exitCode = $this->call('migrate', ['--path' => $path, '--realpath' => true, '--force' => true]);

        return $exitCode === 0 ? self::SUCCESS : self::FAILURE;
    }
}
