<?php

namespace Kashefy\Modules\ModuleManagement\src\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Kashefy\Modules\ModuleManagement\src\Services\PackageManagerProvider;

class MigrateTableCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'module:table-migrate {module}';

    protected $description = 'Migration module tables.';
    private string $module;
    private string $force;


    public function __construct(Filesystem $filesystem)
    {
        parent::__construct();
        $this->filesystem = $filesystem;
    }

    public function handle(): int
    {
        $this->output->progressStart(10);
        $success = true;
        $this->module = $this->argument('module');

        $this->migrateTables();

        $this->output->progressFinish();
        return $success;
    }

    private function migrateTables(): void
    {
        $migrations = PackageManagerProvider::getModuleMigrations($this->module);
        if (app()->runningUnitTests()) {
            return;
        }
        foreach ($migrations as $migration) {
            Artisan::call('migrate --path=' . DIRECTORY_SEPARATOR . 'modules/' . $this->module . '/src/database/migrations/' . $migration);
        }
    }

}
