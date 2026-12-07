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
        try {
            $model = $this->findModule($slug);
            if (!$model) {
                return $this->moduleNotFound();
            }
            $model->update([
                'status' => '1'
            ]);
            PackageManagerProvider::flushModuleRecords();

            $modulesResponse = ModuleManagerResource::make($model);

            $this->onActivated($model->directory);
            return $this->success(__('modulemanagement::admin.activebyslug'), $modulesResponse, Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    public function inActiveModule(string $slug): JsonResponse
    {
        try {
            $model = $this->findModule($slug);
            if (!$model) {
                return $this->moduleNotFound();
            }

            $model->update([
                'status' => '0'
            ]);
            PackageManagerProvider::flushModuleRecords();

            $modulesResponse = ModuleManagerResource::make($model);

            $this->onInActivated($model->directory);

            return $this->success(__('modulemanagement::admin.inactivebyslug'), $modulesResponse, Response::HTTP_OK);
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

            // migration tables
            $this->migrateModuleTables($name);
            PackageManagerProvider::flushModuleRecords();
            $installed = $this->onInstalled($name);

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

            // drop tables
            $this->dropModuleTables($model->directory);
            // delete module directory
            $deletedDir = PackageManagerProvider::removeModuleDirectory($model->directory);

            if (!$deletedDir) {
                return $this->error(__('modulemanagement::admin.erroruninstalled'), Response::HTTP_INTERNAL_SERVER_ERROR);
            }
            // remove module form modules table.
            $model->delete();
            PackageManagerProvider::flushModuleRecords();

            $this->onUninstalled($model->directory);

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

    private function dropModuleTables($module_dir): void
    {
        Artisan::call('module:table-drop', ['module' => $module_dir]);
    }

    private function migrateModuleTables($module_dir): void
    {
        Artisan::call('module:table-migrate', ['module' => $module_dir]);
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

    private function onOccurredModule($name = null, $method = 'install')
    {
        $installModule = 'Kashefy\\Modules\\' . $name . '\\src\\';

        $installModuleService = $installModule . 'Services\\InstallModuleService';
        $installModuleFacade = $installModule . 'Facades\\InstallModuleFacade';

        if (class_exists($installModuleService) && method_exists(new $installModuleService, $method)) {
            return $installModuleFacade::$method($name);
        }
    }

    private function onInstalled($name = null)
    {
        return $this->onOccurredModule($name, 'install');
    }

    private function onInActivated($name = null)
    {
        return $this->onOccurredModule($name, 'inActive');
    }

    private function onActivated($name = null)
    {
        return $this->onOccurredModule($name, 'active');
    }

    private function onUninstalled($name = null)
    {
        return $this->onOccurredModule($name, 'uninstall');
    }

}
