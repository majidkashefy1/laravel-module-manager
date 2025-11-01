<?php

namespace Kashefy\Modules\ModuleManagement\src\Http\Facades;

use Illuminate\Support\Facades\Facade;

class ProviderFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'management.settings';
    }

    public static function proxyOn($class)
    {
        self::$app->bind(self::getFacadeAccessor(), $class);
    }
}
