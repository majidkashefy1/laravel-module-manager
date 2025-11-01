<?php

namespace Kashefy\Modules\ModuleManagement\src\database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Kashefy\Modules\ModuleManagement\src\Models\Module;

class ModuleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Module::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        $name = $this->faker->firstName;
        return [
            'name' => Str::lower($name),
            'slug' => Str::slug($name),
            'directory' => Str::ucfirst($name),
            'description' => $this->faker->text,
        ];
    }

}
