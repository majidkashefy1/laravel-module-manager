<?php

namespace Kashefy\Modules\ModuleManagement\src\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Kashefy\Modules\ModuleManagement\src\Services\PackageManagerProvider;

class DropTableCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'module:table-drop {module} {--force}';

    protected $description = 'Drop module tables.';
    protected string $module;
    private string $force;
    protected Filesystem $filesystem;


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

        $this->dropTables();

        $this->output->progressFinish();
        return $success;
    }

    private function dropTables(): void
    {
        $migrations = PackageManagerProvider::getModuleMigrations($this->module);
        if (app()->runningUnitTests()) {
            return;
        }
        foreach ($migrations as $migration) {
            Artisan::call('migrate:rollback --path=' . DIRECTORY_SEPARATOR . 'modules/' . $this->module . '/src/database/migrations/' . $migration);
        }
    }

}
