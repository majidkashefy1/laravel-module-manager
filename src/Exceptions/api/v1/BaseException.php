<?php

namespace Kashefy\Modules\ModuleManagement\src\Exceptions\api\v1;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class BaseException extends Exception
{
    public function report()
    {
        Log::error($this->getMessage(), ['package_name'=>config('modules-manager.package_name'), 'file'=> $this->getFile(),'line'=> $this->getLine(),'created_at' => Carbon::now()->timestamp, 'user_id' => auth()->id() ?: 'Unauthenticated', $this->getTrace()]);
    }

}
