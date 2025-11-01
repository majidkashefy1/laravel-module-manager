<?php

namespace Kashefy\Modules\ModuleManagement\src\Providers;

use App\Events\AcceptDeposit;
use App\Events\LoggedIn;
use App\Events\LoggedOut;
use App\Events\RejectDeposit;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Kashefy\Modules\DepositWire\src\listeners\RemoveUserBankSession;
use Kashefy\Modules\InitialDepositModule\src\listeners\InitialDepositInsert;
use Kashefy\Modules\ModuleManagement\src\events\ModuleRegistered;
use Kashefy\Modules\ModuleManagement\src\listeners\NotifyRegisterModules;
use Kashefy\Modules\TicketModule\src\listeners\TestListener;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        ModuleRegistered::class => [
            NotifyRegisterModules::class
        ],
        LoggedIn::class=>[
//            TestListener::class
        ],
        LoggedOut::class=>[
            RemoveUserBankSession::class,
        ],
        AcceptDeposit::class=>[
           InitialDepositInsert::class
        ],
        RejectDeposit::class=>[
           //
        ],
    ];

    /**
     * Register any Events for your application.
     *
     * @return void
     */
    public function boot()
    {

    }

    public function shouldDiscoverEvents()
    {
        return true;
    }
}
