<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\Providers\ModuleManagerServiceProvider;
use Symfony\Component\Console\Input\InputArgument;

class ModuleMakeCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'module:make';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new module.';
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
        $names = [];
        $success = true;
        $message = '<<< completed >>>';

        if (!$this->confirm('do you want continue?', true)) {
            $this->error('bye');
            return false;
        }
        if (empty($this->argument('name'))) {
            $this->warn('<<< you forget to set name for module or modules >>>');
            $names[] = $this->ask('What is your module name?');
        } else {
            $names = $this->argument('name');
        }


        $this->initParams($names);
        foreach ($this->moduleDirNames as $moduleDirName) {
            if ($this->checkForExistModule($moduleDirName)) {
                $this->alert('the module is exists');
                return false;
            }
//            make directories, file, and put contents into them
            $this->injectionModule($moduleDirName, $this->files);
        }


        $this->output->progressFinish();
        $success ? $this->info($message) : $this->error($message);
        return $success;
    }

    protected function makeFilesFromStubs($files, $moduleDirName)
    {
        foreach ($files as $key => $file) {
            $this->makeFileFromStub($key, $moduleDirName, $file);
        }
    }

    public function changeContent($replaces, $content)
    {
        foreach ($replaces as $search => $replace) {
            $content = str_replace('$' . $search . '$', $replace, $content);
        }
        return $content;
    }

    protected function getReplacement($stub, $moduleDirName)
    {
        if (!isset($this->replacements[$stub])) {
            return [];
        }

        $keys = $this->replacements[$stub];
        $replaces = [];
        foreach ($keys as $key) {
            if (method_exists($this, $method = 'get' . ucfirst(Str::studly(strtolower($key))) . 'Replacement')) {
                $replaces[$key] = $this->$method($moduleDirName);
            } else {
                $replaces[$key] = null;
            }
        }
        return $replaces;
    }


//    replacement functions part
    public function getModuleNameReplacement($moduleDirName)
    {

        return Str::lower($moduleDirName);
    }

    public function getNamespaceServiceProviderReplacement($moduleName)
    {
        return $this->getNamespaceReplacement() . $moduleName . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Providers';
    }

    public function getNamespaceReplacement()
    {
        return config('modulemanager.psr-4');
    }

    public function getNamespaceRepositoriesReplacement($moduleName)
    {
        return $this->getNamespaceReplacement() . $moduleName . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Repositories';
    }

    public function getNamespaceExceptionsReplacement($moduleName)
    {
        return $this->getNamespaceReplacement() . $moduleName . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Exceptions';
    }

    public function getNamespaceSeedersReplacement($moduleName)
    {
        return $this->getNamespaceReplacement() . $moduleName . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seeders';
    }

    public function getModuleDirNameReplacement($moduleDirName)
    {
        return $moduleDirName;
    }

    public function getNamespaceServicesReplacement($moduleName)
    {
        return $this->getNamespaceReplacement() . $moduleName . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Services';
    }

    public function getNamespaceTestSReplacement($moduleName)
    {
        return $this->getNamespaceReplacement() . $moduleName . DIRECTORY_SEPARATOR . 'tests';
    }


    public function makeRecursiveDir($directories, $base_dir)
    {
        foreach ($directories as $key => $value) {
            $newDir = $base_dir . DIRECTORY_SEPARATOR . $key . DIRECTORY_SEPARATOR;
            if (!$this->filesystem->exists($base_dir . DIRECTORY_SEPARATOR . $key)) {
                $this->filesystem->makeDirectory($base_dir . DIRECTORY_SEPARATOR . $key, recursive: true);
            }
            if (is_array($value)) {
                $this->makeRecursiveDir($value, $newDir);
            }
        }
    }

    protected function getArguments()
    {
        return [
            ['name', InputArgument::IS_ARRAY, 'The names of modules will be created.'],
        ];
    }

    public function generateFiles()
    {
        foreach ($this->getFiles() as $stub => $file) {
            $path = $this->module->getModulePath($this->getName()) . $file;

            if (!$this->filesystem->isDirectory($dir = dirname($path))) {
                $this->filesystem->makeDirectory($dir, 0775, true);
            }

            $this->filesystem->put($path, $this->getStubContents($stub));

            $this->console->info("Created : {$path}");
        }
    }

    protected function makeFileFromStub(int|string $key, $moduleDirName, $file): void
    {
        $this->output->progressAdvance();
        $content = $this->filesystem->get($this->baseModuleDirectory . DIRECTORY_SEPARATOR . 'Console' . DIRECTORY_SEPARATOR . 'Commands' . DIRECTORY_SEPARATOR . 'stubs' . DIRECTORY_SEPARATOR . $key . '.stub');
        $replaces = $this->getReplacement($key, $moduleDirName);
        $newContent = $this->changeContent($replaces, $content, count($replaces));

        if (!$this->filesystem->exists($this->moduleDirectory . DIRECTORY_SEPARATOR . $moduleDirName . DIRECTORY_SEPARATOR . $file)) {
            $this->filesystem->put($this->moduleDirectory . DIRECTORY_SEPARATOR . $moduleDirName . DIRECTORY_SEPARATOR . $file, $newContent);
        }
        $this->output->progressAdvance();
    }

    protected function injectionModule(mixed $moduleDirName, array $files): void
    {
        $this->output->progressAdvance();
        $this->makeRecursiveDir($this->structures, $this->moduleDirectory . DIRECTORY_SEPARATOR . $moduleDirName);
        $this->output->progressAdvance();
        $this->makeFilesFromStubs($files, $moduleDirName);
        $this->output->progressAdvance();
    }

    protected function checkForExistModule(mixed $moduleName): bool
    {
        return $this->filesystem->isDirectory($this->moduleDirectory . DIRECTORY_SEPARATOR . $moduleName);
    }

    protected function initParams($names): void
    {
        array_map(function ($moduleName) {
            $this->moduleDirNames[] = Str::ucfirst(str_replace('-', '', $moduleName));
        }, $names);

        $this->files = config('modulemanager.stubs.files');
        $this->structures = config('modulemanager.stubs.structures');
        $this->replacements = config('modulemanager.stubs.replacements');
        $this->moduleDirectory = base_path('modules');
        $this->baseModuleDirectory = ModuleManagerServiceProvider::packagePath();
    }
}
