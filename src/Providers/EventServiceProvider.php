<?php

namespace Kashefy\Modules\ModuleManagement\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Kashefy\Modules\ModuleManagement\events\ModuleRegistered;
use Kashefy\Modules\ModuleManagement\listeners\NotifyRegisterModules;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the package.
     *
     * @var array
     */
    protected $listen = [
        ModuleRegistered::class => [
            NotifyRegisterModules::class,
        ],
    ];

    /**
     * Discovery would scan the host application's listeners a second time.
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
