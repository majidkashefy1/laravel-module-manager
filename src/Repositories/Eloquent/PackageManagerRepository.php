<?php

namespace Kashefy\Modules\ModuleManagement\Repositories\Eloquent;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Kashefy\Modules\ModuleManagement\Http\Resources\ModuleManagerCollection;
use Kashefy\Modules\ModuleManagement\Http\Resources\ModuleManagerResource;
use Kashefy\Modules\ModuleManagement\Models\Module;
use Kashefy\Modules\ModuleManagement\Repositories\PackageManagerRepositoryInterface;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

class PackageManagerRepository extends BaseRepository implements PackageManagerRepositoryInterface
{

    /**
     * PackageManagerRepository constructor.
     *
     * @param Module $model
     */
    public function __construct(Module $model)
    {
        parent::__construct($model);
    }

    public function getAll(): JsonResponse
    {
        try {
            $model = $this->model->query()->get();
            $modulesResponse = ModuleManagerCollection::make($model);
            return $this->success(__('modulemanagement::admin.getAll'), $modulesResponse, Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    public function getSingle(string $slug): JsonResponse
    {
        try {
            $model = $this->findModule($slug);
            if (!$model) {
                return $this->moduleNotFound();
            }
            $modulesResponse = ModuleManagerResource::make($model);
            return $this->success(__('modulemanagement::admin.getSingle'), $modulesResponse, Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    public function activeModule(string $slug): JsonResponse
    {
        return $this->setStatus($slug, '1', 'active', 'modulemanagement::admin.activebyslug');
    }

    public function inActiveModule(string $slug): JsonResponse
    {
        return $this->setStatus($slug, '0', 'inActive', 'modulemanagement::admin.inactivebyslug');
    }

    private function setStatus(string $slug, string $status, string $hook, string $message): JsonResponse
    {
        try {
            $model = $this->findModule($slug);
            if (!$model) {
                return $this->moduleNotFound();
            }

            $model->update(['status' => $status]);
            PackageManagerProvider::flushModuleRecords();

            $this->onOccurredModule($model->directory, $hook);

            return $this->success(__($message), ModuleManagerResource::make($model), Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    public function installModule(string $name): JsonResponse
    {
        try {
            if (!PackageManagerProvider::isValidModuleName($name)) {
                return $this->error(__('modulemanagement::admin.invalidmodulename'), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if (File::isDirectory(PackageManagerProvider::getModulesDir($name))) {
                return $this->success(__('modulemanagement::admin.modulealreadyinstalled'), [], Response::HTTP_OK);
            }

            $file = PackageManagerProvider::getInstallDirModule() . DIRECTORY_SEPARATOR . $name . '.zip';

            if (!File::isFile($file)) {
                return $this->error(__('modulemanagement::admin.modulenotfound'), Response::HTTP_NOT_FOUND);
            }

            if (!$this->archiveIsSafe($file, $name)) {
                return $this->error(__('modulemanagement::admin.invalidarchive'), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            File::ensureDirectoryExists(PackageManagerProvider::getModulesDir());
            if (!$this->extractModule($file, PackageManagerProvider::getModulesDir())) {
                return $this->error(__('modulemanagement::admin.invalidarchive'), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            Artisan::call('module:table-migrate', ['module' => $name]);
            PackageManagerProvider::flushModuleRecords();
            $installed = $this->onOccurredModule($name, 'install');

            if (is_array($installed)) {
                $errors = $installed;
                if (isset($errors['error']) && is_array($errors['error'])) {
                    $error = $errors['error'];
                    return $this->error($error['message'], $error['code']);
                }
            }

            return $this->success(__('modulemanagement::admin.installmodule'), [], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    public function uninstallModule(string $slug): JsonResponse
    {
        try {
            $model = $this->findModule($slug);

            if (is_null($model)) {
                return $this->moduleNotFound();
            }

            if (!PackageManagerProvider::isValidModuleName($model->directory)) {
                return $this->error(__('modulemanagement::admin.invalidmodulename'), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $config = PackageManagerProvider::getModuleConfig($model->directory);

            if (!empty($config['dependencies'])) {
                return $this->error(__('modulemanagement::admin.cannotuninstall'), Response::HTTP_BAD_REQUEST, false, 0, ['dependencies' => $config['dependencies']]);
            }

            // the hook runs first: once the directory is moved its class can no longer be loaded
            $this->onOccurredModule($model->directory, 'uninstall');

            // Move the directory aside before dropping anything: the move is the step that can fail
            // (e.g. locked files), and it leaves the module intact when it does.
            $directory = PackageManagerProvider::getModulesDir($model->directory);
            $trash = PackageManagerProvider::getModulesDir('.uninstalling-' . $model->directory);
            File::deleteDirectory($trash); // leftover of an earlier uninstall whose final delete failed
            if (!File::moveDirectory($directory, $trash)) {
                return $this->error(__('modulemanagement::admin.erroruninstalled'), Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            $dropped = false;
            try {
                $dropped = $this->dropModuleTables($trash);
            } finally {
                if (!$dropped) {
                    File::moveDirectory($trash, $directory);
                }
            }
            if (!$dropped) {
                return $this->error(__('modulemanagement::admin.erroruninstalled'), Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            $model->delete();
            PackageManagerProvider::flushModuleRecords();
            // the module is uninstalled now; a leftover is hidden and removed by the next uninstall
            File::deleteDirectory($trash);

            return $this->success(__('modulemanagement::admin.moduleuninstalledbyname'), [], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    private function findModule(string $slug): ?Module
    {
        return $this->model->newQuery()->where('slug', $slug)->first();
    }

    private function moduleNotFound(): JsonResponse
    {
        return $this->error(__('modulemanagement::admin.notExistModule'), Response::HTTP_NOT_FOUND);
    }

    /**
     * Roll back every migration of the module in $moduleDir (see module:table-drop). True on success.
     */
    private function dropModuleTables(string $moduleDir): bool
    {
        $path = $moduleDir . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, ['src', 'database', 'migrations']);
        if (!File::isDirectory($path)) {
            return true;
        }

        return Artisan::call('migrate:reset', ['--path' => $path, '--realpath' => true, '--force' => true]) === 0;
    }

    /**
     * Every entry must sit inside the "<module>/" folder: no absolute paths and no ".." segments.
     */
    protected function archiveIsSafe(string $file, string $module): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($file) !== true) {
            return false;
        }

        try {
            if ($zip->numFiles === 0) {
                return false;
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                $segments = explode('/', $entry);

                if (!str_starts_with($entry, $module . '/') || in_array('..', $segments, true)) {
                    return false;
                }
            }
        } finally {
            $zip->close();
        }

        return true;
    }

    protected function extractModule(string $file, string $module_dir): bool
    {
        $zipper = new ZipArchive();
        if ($zipper->open($file) !== true) {
            return false;
        }

        $extracted = $zipper->extractTo($module_dir);
        $zipper->close();

        return $extracted;
    }

    /**
     * Calls <method> on the module's InstallModuleFacade when its InstallModuleService defines it.
     */
    private function onOccurredModule(string $name, string $method)
    {
        $namespace = PackageManagerProvider::getModulesNameSpace($name);
        $service = $namespace . 'Services\InstallModuleService';
        $facade = $namespace . 'Facades\InstallModuleFacade';

        if (class_exists($service) && method_exists($service, $method)) {
            return $facade::$method($name);
        }

        return null;
    }
}
