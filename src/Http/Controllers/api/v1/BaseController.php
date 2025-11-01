<?php

namespace Kashefy\Modules\ModuleManagement\src\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Kashefy\Modules\ModuleManagement\src\Repositories\PackageManagerRepositoryInterface;

class BaseController extends Controller
{
    /**
     * @var PackageManagerRepositoryInterface
     *
     *
     */
    private PackageManagerRepositoryInterface $managerRepository;

    public function __construct(PackageManagerRepositoryInterface $managerRepository)
    {
        $this->middleware('auth:admin');

        $this->managerRepository = $managerRepository;
    }

    public function getAll()
    {
        return $this->managerRepository->getAll();
    }

    public function getSingle(string $slug)
    {
        return $this->managerRepository->getSingle($slug);
    }

    public function activeModule(string $slug)
    {
        return $this->managerRepository->activeModule($slug);
    }

    public function inActiveModule(string $slug)
    {
        return $this->managerRepository->inActiveModule($slug);
    }

    public function uninstallModule(string $slug)
    {
        return $this->managerRepository->uninstallModule($slug);
    }

    public function installModule(string $name)
    {
        return $this->managerRepository->installModule($name);
    }

    public function getPermissions()
    {
        return $this->managerRepository->getPermissions();
    }
}
