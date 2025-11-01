<?php

namespace Kashefy\Modules\ModuleManagement\src\Repositories\Eloquent;

use FontLib\Table\Type\name;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Kashefy\Modules\BtcNodeCommunicationModule\src\Models\CryptoCurrency;
use Kashefy\Modules\BtcNodeCommunicationModule\src\Models\CryptoNetwork;
use Kashefy\Modules\ModuleManagement\src\Http\Resources\ModuleManagerCollection;
use Kashefy\Modules\ModuleManagement\src\Http\Resources\ModuleManagerResource;
use Kashefy\Modules\ModuleManagement\src\Models\Module;
use Kashefy\Modules\ModuleManagement\src\Repositories\PackageManagerRepositoryInterface;
use Kashefy\Modules\ModuleManagement\src\Services\PackageManagerProvider;
use Symfony\Component\HttpFoundation\Response;

class PackageManagerRepository extends BaseRepository implements PackageManagerRepositoryInterface
{

    /**
     * UserRepository constructor.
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
            $model = $this->model->where('slug', $slug)->first();
            if (!$model) {
                return $this->error(__('modulemanagement::admin.notExistModule'), Response::HTTP_OK);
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
            $model = $this->model->where('slug', $slug)->first();
            if (!$model) {
                return $this->error(__('modulemanagement::admin.notExistModule'), Response::HTTP_OK);
            }
            $model->update([
                'status' => '1'
            ]);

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
            $model = $this->model->where('slug', $slug)->first();

            if (!$model) {
                return $this->error(__('modulemanagement::admin.notExistModule'), Response::HTTP_OK);
            }

            $model->update([
                'status' => '0'
            ]);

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
            if (File::isDirectory(PackageManagerProvider::getModulesDir($name))) {
                return $this->success(__('modulemanagement::admin.modulealreadyinstalled'), [], Response::HTTP_OK);
            }

            $file = PackageManagerProvider::getInstallDirModule() . DIRECTORY_SEPARATOR . $name . '.zip';
            $modules_dir = PackageManagerProvider::getModulesDir();

            if (!File::isFile($file)) {
                return $this->error(__('modulemanagement::admin.modulenotfound'), Response::HTTP_NOT_FOUND);
            }

            $this->extractModule($file, $modules_dir);
//                      migration tables
            $this->migrateModuleTables($name);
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
            $model = $this->model->find($slug);

            if (is_null($model)) {
                return $this->success(__('modulemanagement::admin.modulenotfound'), [], Response::HTTP_OK);
            }
            $config = PackageManagerProvider::getModuleConfig($model->directory);

            if (!empty($config['dependencies'])) {
                return $this->error(__('modulemanagement::admin.cannotuninstall'), Response::HTTP_BAD_REQUEST,false,0,['dependencies' => $config['dependencies']]);
            }

            //          drop tables
            $this->dropModuleTables($model->directory);
            //            delete module directory
            $deletedDir = PackageManagerProvider::removeModuleDirectory($model->directory);

            if (!$deletedDir) {
                return $this->error(__('modulemanagement::admin.erroruninstalled'), Response::HTTP_INTERNAL_SERVER_ERROR);
            }
            //remove module form modules table.
            $model->delete();

            $this->onUninstalled($model->directory);

            return $this->success(__('modulemanagement::admin.moduleuninstalledbyname'), [], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }
    }

    private function dropModuleTables($module_dir): void
    {
        Artisan::call('module:table-drop ' . $module_dir);
    }

    private function migrateModuleTables($module_dir): void
    {
        Artisan::call('module:table-migrate ' . $module_dir);
    }

    protected function extractModule(string $file, $module_dir): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $zipper = new \ZipArchive;
        if ($zipper->open($file) === true) {
            $zipper->extractTo($module_dir);
            $zipper->close();
        }
    }

    private function onOccurredModule($name = null, $method = 'install')
    {

        $installModule = "Kashefy" . config('globals.NAMESPACE_SEPARATOR') . "Modules" . config('globals.NAMESPACE_SEPARATOR') . $name .
            config('globals.NAMESPACE_SEPARATOR') . "src" . config('globals.NAMESPACE_SEPARATOR');

        $installModuleService = $installModule . "Services" . config('globals.NAMESPACE_SEPARATOR') . "InstallModuleService";
        $installModuleFacade = $installModule . "Facades" . config('globals.NAMESPACE_SEPARATOR') . "InstallModuleFacade";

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
