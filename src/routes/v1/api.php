<?php

use Illuminate\Support\Facades\Route;
use Kashefy\Modules\ModuleManagement\src\Http\Controllers\api\v1\BaseController;


Route::group(['middleware' => ['api', 'admin']], function () {

    Route::group(['prefix' => 'admin/auth/', 'as' => 'admin.'], function () {

        Route::group(['prefix' => 'modules/', 'as' => 'modules.'], function () {


            Route::get('/', [BaseController::class, 'getAll'])->name('get.all');
            Route::get('single/{slug}', [BaseController::class, 'getSingle'])->name('get.single');
            Route::post('active/{slug}', [BaseController::class, 'activeModule'])->name('active.single');
            Route::post('inactive/{slug}', [BaseController::class, 'inactiveModule'])->name('inactive.single');
            Route::post('uninstall/{slug}', [BaseController::class, 'uninstallModule'])->name('uninstall.single');
            Route::post('install/{name}', [BaseController::class, 'installModule'])->name('install.single');
            //module permissions
//            Route::get('permissions', [BaseController::class, 'getPermissions'])->name('get.permissions');

        });
    });
});
