<?php

namespace Kashefy\Modules\ModuleManagement\src\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Kashefy\Modules\ModuleManagement\src\Models\Module;
use Kashefy\Modules\ModuleManagement\src\Services\PackageManagerProvider;

class SettingServiceProvider extends ServiceProvider
{
    public function boot()
    {
        if (Schema::hasTable('modules')) {
            $this->setToConfigFromDB();
        }
    }

    public function setToConfigFromDB(): void
    {
        $settings = Module::query()->get()->toArray();
        if (!$settings) {
            return;
        }

        // get config by module name
        foreach ($settings as $module) {
            PackageManagerProvider::setModuleConfigByKey($module['directory'], 'enable', (bool)$module['status']);
            PackageManagerProvider::setModuleConfigByKey($module['directory'], 'description', $module['description']);
            PackageManagerProvider::setModuleConfigByKey($module['directory'], 'package_name', $module['name']);
        }
    }
}
