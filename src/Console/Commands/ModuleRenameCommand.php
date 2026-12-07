<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
use Symfony\Component\Console\Input\InputArgument;

class ModuleRenameCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'module:rename';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rename module.';
    protected string $baseName = '';
    protected string $targetName = '';
    protected Filesystem $filesystem;


    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
        parent::__construct();
    }

    public function handle(): int
    {
        if (!$this->confirm('do you want continue?', true)) {
            $this->error('bye');
            return self::FAILURE;
        }

        $names = $this->argument('name');
        if (empty($names[1])) { // base name and target name
            $this->warn('<<< plz use correct structure >>>');
            $this->baseName = (string) $this->ask('What is your base module name? ');
            $this->targetName = (string) $this->ask('what you want do you change the name? ');
        } else {
            $this->baseName = (string) $names[0];
            $this->targetName = (string) $names[1];
        }

        foreach ([$this->baseName, $this->targetName] as $name) {
            if (!PackageManagerProvider::isValidModuleName($name)) {
                $this->error('Invalid module name: ' . $name);
                return self::FAILURE;
            }
        }

        $source = PackageManagerProvider::getModulesDir($this->baseName);
        $target = PackageManagerProvider::getModulesDir($this->targetName);

        if (!$this->filesystem->isDirectory($source)) {
            $this->error('module has not found!');
            return self::FAILURE;
        }
        if ($this->filesystem->exists($target)) {
            $this->error('a module with the target name already exists!');
            return self::FAILURE;
        }

        $files = $this->filesystem->allFiles($source, true);
        $this->output->progressStart(count($files));
        foreach ($files as $file) {
            $contents = str_replace($this->baseName, $this->targetName, $file->getContents());
            $this->filesystem->put($file->getPathname(), $contents);
            $this->output->progressAdvance();
        }
        $this->filesystem->moveDirectory($source, $target);

        $this->output->progressFinish();
        $this->info('<<< completed >>>');

        return self::SUCCESS;
    }


    protected function getArguments()
    {
        return [
            ['name', InputArgument::IS_ARRAY, 'The current module name followed by the new name.'],
        ];
    }
}
