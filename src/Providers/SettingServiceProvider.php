<?php

namespace Kashefy\Modules\ModuleManagement\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Kashefy\Modules\ModuleManagement\Services\PackageManagerProvider;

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
        // get config by module name
        foreach (PackageManagerProvider::moduleRecords()->toArray() as $module) {
            PackageManagerProvider::setModuleConfigByKey($module['directory'], 'enable', (bool)$module['status']);
            PackageManagerProvider::setModuleConfigByKey($module['directory'], 'description', $module['description']);
            PackageManagerProvider::setModuleConfigByKey($module['directory'], 'package_name', $module['name']);
        }
    }
}
