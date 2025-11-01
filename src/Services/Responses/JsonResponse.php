<?php
namespace Kashefy\Modules\ModuleManagement\src\Services\Responses;

class JsonResponse
{

    public static function response($data)
    {
        return json_decode($data);
    }
}
