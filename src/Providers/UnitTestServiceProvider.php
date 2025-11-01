<?php

namespace Kashefy\Modules\ModuleManagement\src\Providers;

use Illuminate\Support\ServiceProvider;
use Kashefy\Modules\ModuleManagement\src\Services\PackageManagerProvider;

class UnitTestServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerModulesServiceProviderTestMode();
    }

    // detect all modules + module manager
    private function registerModulesServiceProviderTestMode(): void
    {
        foreach (PackageManagerProvider::getModulesServiceProviderWithManagerNameSpace() as $provider) {
            $this->app->register($provider);
        }
    }
}
