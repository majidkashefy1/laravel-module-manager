<?php

namespace Kashefy\Modules\ModuleManagement\src\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\src\Console\Commands\DropTableCommand;
use Kashefy\Modules\ModuleManagement\src\Console\Commands\MigrateTableCommand;
use Kashefy\Modules\ModuleManagement\src\Console\Commands\ModuleMakeCommand;
use Kashefy\Modules\ModuleManagement\src\Console\Commands\ModuleRenameCommand;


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
        $this->consoleNamespace= "Kashefy". config('globals.NAMESPACE_SEPARATOR') ."Modules". config('globals.NAMESPACE_SEPARATOR') ."ModuleManagement". config('globals.NAMESPACE_SEPARATOR') ."src". config('globals.NAMESPACE_SEPARATOR') ."Console". config('globals.NAMESPACE_SEPARATOR') ."Commands";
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
