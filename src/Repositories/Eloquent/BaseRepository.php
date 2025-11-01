<?php
namespace Kashefy\Modules\ModuleManagement\src\Repositories\Eloquent;

use App\Traits\Api\v1\ResponseExceptionError;
use App\Traits\Api\v1\Responsible;
use Illuminate\Database\Eloquent\Model;
use Kashefy\Modules\ModuleManagement\src\Repositories\EloquentRepositoryInterface;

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

    public function search(int $id): Model
    {
        // TODO: Implement search() method.
    }

    public function setCreate($data)
    {
        // TODO: Implement setCreate() method.
    }
}
