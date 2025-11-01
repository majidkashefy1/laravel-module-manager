<?php

namespace Kashefy\Modules\ModuleManagement\src\Repositories;

use Illuminate\Http\JsonResponse;


interface PackageManagerRepositoryInterface
{

    /**
     * for get all module.
     *
     * @method  getAll()
     * @return JsonResponse
     * @copyright 2021
     * @filesource modules/routes/api.php
     * @access  public
     * @api
     * @author Majid Kashefy <kashefymajid1992@gmail.com>
     * @package ModuleManager
     *
     * @OA\Get  (
     *     path="/fa/api/v1/admin/auth/modules/all",
     *     summary="get module",
     *     tags={"Cabin:ModuleManager: getAll"},
     *     security={{"apiAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="successfully",
     *      @OA\JsonContent()
     *     ),
     *      @OA\Response(
     *          response=401,
     *          description="authentication failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=403,
     *          description="authorization failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=422,
     *          description="validation error!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=429,
     *          description="too many attempts!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=419 ,
     *          description="token mismatch!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=500 ,
     *          description="internal error",
     *      @OA\JsonContent()
     *     )
     * )
     */
    public function getAll(): JsonResponse;

    /**
     * for get specific module.
     *
     * @method  getSingle(string $slug)
     * @param string $slug
     * @return JsonResponse
     * @copyright 2021
     * @filesource modules/routes/api.php
     * @access  public
     * @api
     * @author Majid Kashefy <kashefymajid1992@gmail.com>
     * @package ModuleManager
     *
     * @OA\Get  (
     *     path="/fa/api/v1/admin/auth/modules/single/{slug}",
     *     summary="get module",
     *     tags={"Cabin:ModuleManager: getSingle"},
     *     security={{"apiAuth":{}}},
     *     @OA\Parameter(
     *          name="slug",
     *          description="Module slug",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="successfully",
     *      @OA\JsonContent()
     *     ),
     *      @OA\Response(
     *          response=401,
     *          description="authentication failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=403,
     *          description="authorization failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=422,
     *          description="validation error!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=429,
     *          description="too many attempts!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=419 ,
     *          description="token mismatch!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=500 ,
     *          description="internal error",
     *      @OA\JsonContent()
     *     )
     * )
     */
    public function getSingle(string $slug): JsonResponse;

    /**
     * for active specific module.
     *
     * @method  activeModule(string $slug)
     * @param string $slug
     * @return JsonResponse
     * @copyright 2021
     * @filesource modules/routes/api.php
     * @access  public
     * @api
     * @author Majid Kashefy <kashefymajid1992@gmail.com>
     * @package ModuleManager
     *
     * @OA\Post  (
     *     path="/fa/api/v1/admin/auth/modules/active/{slug}",
     *     summary="active module",
     *     tags={"Cabin:ModuleManager: activeModule"},
     *     security={{"apiAuth":{}}},
     *     @OA\Parameter(
     *          name="slug",
     *          description="Module slug",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="successfully",
     *      @OA\JsonContent()
     *     ),
     *      @OA\Response(
     *          response=401,
     *          description="authentication failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=403,
     *          description="authorization failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=422,
     *          description="validation error!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=429,
     *          description="too many attempts!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=419 ,
     *          description="token mismatch!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=500 ,
     *          description="internal error",
     *      @OA\JsonContent()
     *     )
     * )
     */
    public function activeModule(string $slug): JsonResponse;

    /**
     * for inActive specific module.
     *
     * @method  inActiveModule(string $slug)
     * @param string $slug
     * @return JsonResponse
     * @copyright 2021
     * @filesource modules/routes/api.php
     * @access  public
     * @api
     * @author Majid Kashefy <kashefymajid1992@gmail.com>
     * @package ModuleManager
     *
     * @OA\Post  (
     *     path="/fa/api/v1/admin/auth/modules/inactive/{slug}",
     *     summary="uninstall module",
     *     tags={"Cabin:ModuleManager: inActiveModule"},
     *     security={{"apiAuth":{}}},
     *     @OA\Parameter(
     *          name="slug",
     *          description="Module slug",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="successfully",
     *      @OA\JsonContent()
     *     ),
     *      @OA\Response(
     *          response=401,
     *          description="authentication failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=403,
     *          description="authorization failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=422,
     *          description="validation error!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=429,
     *          description="too many attempts!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=419 ,
     *          description="token mismatch!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=500 ,
     *          description="internal error",
     *      @OA\JsonContent()
     *     )
     * )
     */
    public function inActiveModule(string $slug): JsonResponse;

    /**
     * for uninstall specific module and remove dir.
     *
     * @method  uninstallModule(string $slug)
     * @param string $slug
     * @return JsonResponse
     * @copyright 2021
     * @filesource modules/routes/api.php
     * @access  public
     * @api
     * @author Majid Kashefy <kashefymajid1992@gmail.com>
     * @package ModuleManager
     *
     * @OA\Post  (
     *     path="/fa/api/v1/admin/auth/modules/uninstall/{slug}",
     *     summary="uninstall module",
     *     tags={"Cabin:ModuleManager uninstallModule"},
     *     security={{"apiAuth":{}}},
     *     @OA\Parameter(
     *          name="slug",
     *          description="Module slug",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="successfully",
     *      @OA\JsonContent()
     *     ),
     *      @OA\Response(
     *          response=401,
     *          description="authentication failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=403,
     *          description="authorization failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=422,
     *          description="validation error!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=429,
     *          description="too many attempts!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=419 ,
     *          description="token mismatch!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=500 ,
     *          description="internal error",
     *      @OA\JsonContent()
     *     )
     * )
     */
    public function uninstallModule(string $slug): JsonResponse;

    /**
     * for install specific module from install directory.
     *
     * @method  installModule(string $name)
     * @param string $name
     * @return JsonResponse
     * @copyright 2021
     * @filesource modules/routes/api.php
     * @access  public
     * @api
     * @author Majid Kashefy <kashefymajid1992@gmail.com>
     * @package ModuleManager
     *
     * @OA\Post  (
     *     path="/fa/api/v1/admin/auth/modules/install/{name}",
     *     summary="unzip and install module",
     *     tags={"Cabin:ModuleManager installModule"},
     *     security={{"apiAuth":{}}},
     *     @OA\Parameter(
     *          name="name",
     *          description="Module name",
     *          required=true,
     *          in="path",
     *          @OA\Schema(
     *              type="string"
     *          )
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description="successfully",
     *      @OA\JsonContent()
     *     ),
     *      @OA\Response(
     *          response=401,
     *          description="authentication failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=403,
     *          description="authorization failed!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=422,
     *          description="validation error!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=429,
     *          description="too many attempts!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=419 ,
     *          description="token mismatch!",
     *      @OA\JsonContent()
     *      ),
     *     @OA\Response(
     *          response=500 ,
     *          description="internal error",
     *      @OA\JsonContent()
     *     )
     * )
     */
    public function installModule(string $name): JsonResponse;

}
