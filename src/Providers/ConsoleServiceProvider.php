<?php

namespace Kashefy\Modules\ModuleManagement\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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

    /**
     * Namespace of the console commands
     * @var string
     */
    protected $consoleNamespace;

    public function register(): void
    {
        $this->consoleNamespace= "Kashefy". '\\' ."Modules". '\\' ."ModuleManagement". '\\' ."Console". '\\' ."Commands";
        $this->commands($this->resolveCommands());
    }

    private function resolveCommands(): array
    {
        $commands = [];
        foreach ($this->commands as $command) {
            $commands[] = Str::contains($command, $this->consoleNamespace) ?
                $command :
                $this->consoleNamespace . DIRECTORY_SEPARATOR . $command;
        }

        return $commands;
    }

    public function provides(): array
    {
        return $this->commands;
    }
}
