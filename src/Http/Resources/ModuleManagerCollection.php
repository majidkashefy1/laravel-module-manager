<?php

namespace Kashefy\Modules\ModuleManagement\src\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ModuleManagerCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return parent::toArray($request);
    }
}
