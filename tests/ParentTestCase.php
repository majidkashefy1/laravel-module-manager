<?php

namespace Kashefy\Modules\ModuleManagement\Tests;

use App\Http\Middleware\CheckClientProfileGeneralMiddleware;
use App\Http\Middleware\CheckClientProfileLocationMiddleware;
use App\Http\Middleware\CheckForActiveClientMiddleware;
use App\Models\Admin;
use App\Models\CountryUser;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentTestCase extends TestCase
{
    use RefreshDatabase;
    const HEADER = [
        'Content-type' => 'application/json',
        'Accept' => 'application/json',
    ];

    public function getRoute($class, $message, $language)
    {
        return $class->withHeaders(self::HEADER)->json('GET', route($message, ['locale' => $language]));
    }

    public function postRoute($class, $message, $language, $payloads)
    {
        return $class->withHeaders(self::HEADER)->json('POST', route($message, ['locale' => $language]), $payloads);
    }

    public function responseSuccess($response, $message, $status)
    {
        $response->assertJson(
            fn (AssertableJson $json) => $json
                ->whereAll(['message' => $message, 'status' => $status, 'error' => false])
                ->hasAll(self::commonResultForAllRoutes())
        );
    }

    public function commonResultForAllRoutes(): array
    {
        return ['citizenship', 'results', 'max_upload_size'];
    }

    public function DoLoginUser($user, $testClass)
    {
        Sanctum::actingAs($user, [], 'user');
        $testClass->withoutMiddleware(CheckClientProfileLocationMiddleware::class);
        $testClass->withoutMiddleware(CheckClientProfileGeneralMiddleware::class);
    }

    public function createUser($testClass): Model|Collection
    {
        $user = User::factory(['is_active' => 1])->create();
        self::DoLoginUser($user, $testClass);

        return $user;
    }

    public function updateUser($user, $testClass)
    {
        $user->update(['is_active' => 1]);
        self::DoLoginUser($user, $testClass);
    }

    public function callAssertJson($response, $errors)
    {
        $response->assertJson(
            fn (AssertableJson $json) => $json
                ->whereAll(['message' => 'Please input correct data!',
                    'status' => 422, 'error' => false,
                    'results.errors' => $errors, ])
        );
    }

    public function generatePassword(): string
    {
        $rules['uppercase'] = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $rules['lowercase'] = 'abcdefghijklmnopqrstuvwxyz';
        $rules['numbers'] = '0123456789';
        $rules['specialCharacters'] = '!$#%';
        $password = '';
        foreach ($rules as $rule) {
            $password .= substr(str_shuffle($rule), 0, 4);
        }

        return $password;
    }

    protected function loginAdmin()
    {
        return Sanctum::actingAs(Admin::factory()->create(), [], 'admin');
    }

    protected function loginUser()
    {
        return Sanctum::actingAs(User::factory()->create(), [], 'user');
    }

    // this is for test routes without some middleware
    protected function disableMiddlewares()
    {
        $this->withoutMiddleware(CheckClientProfileLocationMiddleware::class);
        $this->withoutMiddleware(CheckClientProfileGeneralMiddleware::class);
        $this->withoutMiddleware(CheckForActiveClientMiddleware::class);
    }

    public function insertClientStuffForMiddlewares($client)
    {
        CountryUser::factory(['user_id' => $client->id])->create();
        UserProfile::factory(['user_id' => $client->id])->create();
    }
}
