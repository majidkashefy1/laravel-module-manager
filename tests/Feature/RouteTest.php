<?php

namespace Kashefy\Modules\ModuleManagement\tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\src\Models\Module;
use Kashefy\Modules\ModuleManagement\src\Services\PackageManagerProvider;
use Kashefy\Modules\ModuleManagement\tests\ParentTestCase;

class RouteTest extends ParentTestCase
{
    public function testGetAllModule()
    {
        $this->loginAdmin();
        Module::factory()->count(3)->create();

        $response = $this->withHeaders([
            'Content-type' => 'application/json',
            'Accept' => 'application/json',
        ])->json('GET', route('admin.modules.get.all', ['locale' => 'fa']), []);
        $response->assertStatus(200);
    }
//
//    public function testGetSingleModule()
//    {
//        $this->loginAdmin();
//        $module = Module::factory()->create();
//
//        $response = $this->withHeaders([
//            'Content-type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->json('GET', route('admin.modules.get.single', ['locale' => 'fa', 'slug' => $module->slug]));
//        $response->assertStatus(200);
//    }
//
//    public function testActiveSingleModule()
//    {
//        $this->loginAdmin();
//        $module = Module::factory(['status' => '0'])->create();
//
//        $response = $this->withHeaders([
//            'Content-type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->json('POST', route('admin.modules.active.single', ['locale' => 'fa', 'slug' => $module->slug]));
//        $response->assertStatus(200);
//        $this->assertTrue($response['results']['status'] == 1);
//    }
//
//    public function testDeActiveSingleModule()
//    {
//        $this->loginAdmin();
//        $module = Module::factory(['status' => '1'])->create();
//
//        $response = $this->withHeaders([
//            'Content-type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->json('POST', route('admin.modules.inactive.single', ['locale' => 'fa', 'slug' => $module->slug]));
//        $response->assertStatus(200);
//        $this->assertTrue($response['results']['status'] == 0);
//    }
//
//    public function testCanNotUninstallSingleModuleWhenHaveDependency()
//    {
//        $this->loginAdmin();
//        $module = Module::factory(['status' => '1'])->create();
//
//        Config::set(
//            Str::lower($module->directory),
//            [
//                'package_name' => 'x module',
//                'description' => 'x module description',
//                'directory' => $module->directory,
//                'dependencies' => [
//                    'XyzModule'
//                ],
//            ]
//        );
//
//        $response = $this->withHeaders([
//            'Content-type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->json('POST', route('admin.modules.uninstall.single', ['locale' => 'en', 'slug' => $module->slug]));
//        $response->assertStatus(400);
//    }
//
//    public function testCanUninstallSingleModule()
//    {
//        $this->loginAdmin();
//        $module = Module::factory(['status' => '1'])->create();
//
//        Config::set(
//            Str::lower($module->directory),
//            [
//                'package_name' => 'x module',
//                'description' => 'x module description',
//                'directory' => $module->directory,
//                'dependencies' => [
//                ],
//            ]
//        );
//        File::shouldReceive('deleteDirectory')
//            ->once()
//            ->with(PackageManagerProvider::getModulesDir($module->directory))
//            ->andReturn(true);
//
//        $response = $this->withHeaders([
//            'Content-type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->json('POST', route('admin.modules.uninstall.single', ['locale' => 'en', 'slug' => $module->slug]));
//        $response->assertStatus(200);
//    }
//
//    public function testCanInstallSingleModule()
//    {
//        $this->loginAdmin();
//        $module = Module::factory(['status' => '1'])->create();
//
//        File::shouldReceive('isDirectory')
//            ->once()
//            ->with(PackageManagerProvider::getModulesDir($module->directory))
//            ->andReturn(false);
//
//        File::shouldReceive('isFile')
//            ->once()
//            ->with(PackageManagerProvider::getInstallDirModule() . DIRECTORY_SEPARATOR . $module->directory . '.zip')
//            ->andReturn(true);
//
//        $response = $this->withHeaders([
//            'Content-type' => 'application/json',
//            'Accept' => 'application/json',
//        ])->json('POST', route('admin.modules.install.single', ['locale' => 'en', 'name' => $module->directory]));
//        $response->assertStatus(200);
//    }
}
