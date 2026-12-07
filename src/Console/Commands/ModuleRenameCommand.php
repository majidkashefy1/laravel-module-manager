<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\Models\Module;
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

        // move first: if it fails, nothing has been changed yet
        if (!$this->filesystem->moveDirectory($source, $target)) {
            $this->error('the module directory could not be moved!');
            return self::FAILURE;
        }

        // whole words only, so "Blog" -> "News" leaves "Blogger" and "BlogPost" alone
        $pattern = '/\b' . preg_quote($this->baseName, '/') . '\b/';
        $files = $this->filesystem->allFiles($target, true);
        $this->output->progressStart(count($files));
        foreach ($files as $file) {
            $contents = $file->getContents();
            $renamed = preg_replace($pattern, $this->targetName, $contents);
            if ($renamed !== null && $renamed !== $contents) {
                $this->filesystem->put($file->getPathname(), $renamed);
            }
            $this->output->progressAdvance();
        }
        $this->output->progressFinish();

        $this->renameRecord();
        $this->info('<<< completed >>>');

        return self::SUCCESS;
    }


    /**
     * Point the module's row at the new directory, keeping its activation status.
     * Without this the next boot would delete the row and register the module as new.
     */
    protected function renameRecord(): void
    {
        if (!PackageManagerProvider::modulesTableExists()) {
            return;
        }
        $record = Module::query()->where('directory', $this->baseName)->first();
        if ($record === null) {
            return;
        }

        $attributes = ['directory' => $this->targetName];
        $configFile = PackageManagerProvider::getModuleConfignDir($this->targetName) . DIRECTORY_SEPARATOR . 'config.php';
        $name = $this->filesystem->exists($configFile) ? ($this->filesystem->getRequire($configFile)['package_name'] ?? null) : null;
        if (!empty($name)) {
            $attributes += ['name' => $name, 'slug' => Str::slug($name)];
        }

        Module::query()->whereKey($record->getKey())->update($attributes);
        PackageManagerProvider::flushModuleRecords();
    }

    protected function getArguments()
    {
        return [
            ['name', InputArgument::IS_ARRAY, 'The current module name followed by the new name.'],
        ];
    }
}
