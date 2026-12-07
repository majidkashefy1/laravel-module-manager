<?php

namespace Kashefy\Modules\ModuleManagement\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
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
    protected string $stubsDirectory;
    protected array $files;
    protected array $moduleDirNames = [];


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
        if (empty($names)) {
            $this->warn('<<< you forget to set name for module or modules >>>');
            $names = [$this->ask('What is your module name?')];
        }

        $this->initParams($names);
        $this->output->progressStart(count($this->moduleDirNames) * (count($this->files) + 2));

        foreach ($this->moduleDirNames as $moduleDirName) {
            if (!PackageManagerProvider::isValidModuleName($moduleDirName)) {
                $this->output->progressFinish();
                $this->error('Invalid module name: ' . $moduleDirName);
                return self::FAILURE;
            }
            if ($this->checkForExistModule($moduleDirName)) {
                $this->output->progressFinish();
                $this->alert('the module is exists');
                return self::FAILURE;
            }
            // make directories, file, and put contents into them
            $this->injectionModule($moduleDirName, $this->files);
        }

        $this->output->progressFinish();
        $this->info('<<< completed >>>');

        return self::SUCCESS;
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


    // replacement functions part
    public function getModuleNameReplacement($moduleDirName)
    {
        return Str::lower($moduleDirName);
    }

    public function getNamespaceServiceProviderReplacement($moduleName)
    {
        return $this->moduleNamespace($moduleName, 'src\\Providers');
    }

    public function getNamespaceReplacement()
    {
        return config('modulemanager.psr-4');
    }

    public function getNamespaceRepositoriesReplacement($moduleName)
    {
        return $this->moduleNamespace($moduleName, 'src\\Repositories');
    }

    public function getNamespaceExceptionsReplacement($moduleName)
    {
        return $this->moduleNamespace($moduleName, 'src\\Exceptions');
    }

    public function getNamespaceSeedersReplacement($moduleName)
    {
        return $this->moduleNamespace($moduleName, 'src\\database\\seeders');
    }

    public function getModuleDirNameReplacement($moduleDirName)
    {
        return $moduleDirName;
    }

    public function getNamespaceServicesReplacement($moduleName)
    {
        return $this->moduleNamespace($moduleName, 'src\\Services');
    }

    public function getNamespaceTestsReplacement($moduleName)
    {
        return $this->moduleNamespace($moduleName, 'tests');
    }

    /**
     * Build a PHP namespace for the module. Namespaces always use backslashes,
     * whatever the operating system's directory separator is.
     */
    protected function moduleNamespace(string $moduleName, string $suffix): string
    {
        return rtrim($this->getNamespaceReplacement(), '\\') . '\\' . $moduleName . '\\' . $suffix;
    }

    public function makeRecursiveDir($directories, $base_dir)
    {
        foreach ($directories as $key => $value) {
            $dir = $base_dir . DIRECTORY_SEPARATOR . $key;
            $this->filesystem->ensureDirectoryExists($dir);
            if (is_array($value)) {
                $this->makeRecursiveDir($value, $dir);
            }
        }
    }

    protected function getArguments()
    {
        return [
            ['name', InputArgument::IS_ARRAY, 'The names of modules will be created.'],
        ];
    }

    protected function makeFileFromStub(int|string $key, $moduleDirName, $file): void
    {
        $stub = $this->stubsDirectory . DIRECTORY_SEPARATOR . self::normalizePath($key) . '.stub';
        $target = $this->moduleDirectory . DIRECTORY_SEPARATOR . $moduleDirName . DIRECTORY_SEPARATOR . self::normalizePath($file);

        $content = $this->changeContent($this->getReplacement($key, $moduleDirName), $this->filesystem->get($stub));

        if (!$this->filesystem->exists($target)) {
            $this->filesystem->ensureDirectoryExists(dirname($target));
            $this->filesystem->put($target, $content);
        }
        $this->output->progressAdvance();
    }

    protected function injectionModule(mixed $moduleDirName, array $files): void
    {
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
        $this->moduleDirNames = array_map(
            fn ($moduleName) => Str::ucfirst(str_replace('-', '', (string) $moduleName)),
            $names
        );

        $this->files = config('modulemanager.stubs.files');
        $this->structures = config('modulemanager.stubs.structures');
        $this->replacements = config('modulemanager.stubs.replacements');
        $this->moduleDirectory = PackageManagerProvider::getModulesDir();
        $this->stubsDirectory = config('modulemanager.stubs.path');
    }

    /**
     * Stub keys and file paths may be written with / or \ in the config.
     */
    protected static function normalizePath(string $path): string
    {
        return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    }
}
