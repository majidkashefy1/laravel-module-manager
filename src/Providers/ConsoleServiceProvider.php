<?php

namespace Kashefy\Modules\ModuleManagement\Providers;

use Illuminate\Support\ServiceProvider;
use Kashefy\Modules\ModuleManagement\Console\Commands\DropTableCommand;
use Kashefy\Modules\ModuleManagement\Console\Commands\MigrateTableCommand;
use Kashefy\Modules\ModuleManagement\Console\Commands\ModuleMakeCommand;
use Kashefy\Modules\ModuleManagement\Console\Commands\ModuleRenameCommand;

class ConsoleServiceProvider extends ServiceProvider
{
    /**
     * The available commands
     * @var array
     */
    protected $commands = [
        ModuleMakeCommand::class,
        DropTableCommand::class,
        MigrateTableCommand::class,
        ModuleRenameCommand::class,
    ];

    public function register(): void
    {
        $this->commands($this->commands);
    }
}
