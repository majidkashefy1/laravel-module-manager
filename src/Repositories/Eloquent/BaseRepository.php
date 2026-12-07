<?php
namespace Kashefy\Modules\ModuleManagement\Repositories\Eloquent;

use Kashefy\Modules\ModuleManagement\Traits\ResponseExceptionError;
use Kashefy\Modules\ModuleManagement\Traits\Responsible;
use Illuminate\Database\Eloquent\Model;
use Kashefy\Modules\ModuleManagement\Repositories\EloquentRepositoryInterface;

class BaseRepository implements EloquentRepositoryInterface
{
    use Responsible, ResponseExceptionError;
    /**
     * @var Model
     */
    protected $model;

    /**
     * BaseRepository constructor.
     *
     * @param Model $model
     */
    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function setModel(Model $model)
    {
        $this->model = $model;
    }
}
