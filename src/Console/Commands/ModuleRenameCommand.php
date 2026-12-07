<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Console\Input\InputArgument;

class ModuleRenameCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'module:rename';
//    protected $signature = 'module:rename {--order=}'
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rename module.';
    protected string $baseName = '';
    protected string $targetName = '';
    protected Filesystem $filesystem;
    protected array $structures;
    protected array $replacements;
    protected string $moduleDirectory;
    protected string $baseModuleDirectory;
    protected array $files;
    protected array $moduleDirNames;


    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
        parent::__construct();
    }

    public function handle(): int
    {
        $this->output->progressStart(10);
        $success = true;
        $message = '<<< completed >>>';

        if (!$this->confirm('do you want continue?', true)) {
            $this->error('bye');
            return false;
        }
        if (empty($this->argument('name')[1])) { // target name and rename name
            $this->warn('<<< plz use correct structure >>>');
            $this->baseName = $this->ask('What is your base module name? ');
            $this->targetName = $this->ask('what you want do you change the name? ');
        } else {
            $this->baseName = $this->argument('name')[0];
            $this->targetName = $this->argument('name')[1];
        }

        $this->initParams();
        // find replacements
        if (!$this->filesystem->isDirectory($this->moduleDirectory . DIRECTORY_SEPARATOR . $this->baseName)) {
            $this->error('module has not found!');
            return false;
        }

        $it = new RecursiveDirectoryIterator($this->moduleDirectory . DIRECTORY_SEPARATOR . $this->baseName);
        foreach (new RecursiveIteratorIterator($it) as $file) {
            if ($file->isFile()) {
                $path=explode($this->baseName, $file->getPathname())[1];
                $path_to_file=$this->moduleDirectory . DIRECTORY_SEPARATOR . $this->baseName.$path;
                $file_contents = file_get_contents($path_to_file);
                $file_contents = str_replace($this->baseName, $this->targetName, $file_contents);
                file_put_contents($path_to_file, $file_contents);
            }
        }
        rename($this->moduleDirectory . DIRECTORY_SEPARATOR .$this->baseName, $this->moduleDirectory . DIRECTORY_SEPARATOR .$this->targetName);

        $this->output->progressFinish();
        $success ? $this->info($message) : $this->error($message);
        return $success;
    }


    protected function getArguments()
    {
        return [
            ['name', InputArgument::IS_ARRAY, 'The names of modules will be created.'],
        ];
    }

    protected function initParams(): void
    {
        $this->files = config('modulemanager.stubs.files');
        $this->structures = config('modulemanager.stubs.structures');
        $this->replacements = config('modulemanager.stubs.replacements');
        $this->moduleDirectory = base_path('modules');
        $this->baseModuleDirectory = ModuleManagerServiceProvider::packagePath();
    }
}
