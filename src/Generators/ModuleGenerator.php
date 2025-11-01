<?php
namespace Kashefy\Modules\ModuleManagement\src\Generators;

class ModuleGenerator
{

    public function __construct($name)
    {

    }

    public function generate()
    {

    }

    public function getFiles()
    {
        return $this->module->config('stubs.files');
    }

}
