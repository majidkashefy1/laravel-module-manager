<?php

namespace Kashefy\Modules\ModuleManagement\Repositories;

use Illuminate\Database\Eloquent\Model;

interface EloquentRepositoryInterface
{
    public function setModel(Model $model);
}
