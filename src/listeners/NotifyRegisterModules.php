<?php

namespace Kashefy\Modules\ModuleManagement\listeners;

use Kashefy\Modules\ModuleManagement\Traits\ResponseExceptionError;
use Kashefy\Modules\ModuleManagement\Traits\Responsible;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Kashefy\Modules\ModuleManagement\events\ModuleRegistered;

class NotifyRegisterModules
{
    use Responsible, ResponseExceptionError;

    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param ModuleRegistered $event
     * @return \Illuminate\Http\JsonResponse
     */
    public function handle(ModuleRegistered $event)
    {
        try {

            Log::info('Module was registered successfully', ['file' => 'this service provider was registered: ' . $event->provider, 'created_at' => Carbon::now()->timestamp]);
        } catch (\Exception $e) {
            return $this::handleError($e);
        }

    }

}
