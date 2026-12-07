<?php

namespace Kashefy\Modules\ModuleManagement\Tests\Unit;

use Illuminate\Support\Facades\Log;
use Kashefy\Modules\ModuleManagement\Tests\TestCase;
use Kashefy\Modules\ModuleManagement\Traits\ResponseExceptionError;
use Kashefy\Modules\ModuleManagement\Traits\Responsible;
use RuntimeException;

class ResponseTraitsTest extends TestCase
{
    private function responder(): object
    {
        return new class {
            use Responsible, ResponseExceptionError;
        };
    }

    public function test_success_response_shape(): void
    {
        $response = $this->responder()->success('done', ['id' => 1], 201);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame(
            ['message' => 'done', 'status' => 201, 'error' => false, 'results' => ['id' => 1]],
            $response->getData(true)
        );
    }

    public function test_error_response_shape(): void
    {
        $response = $this->responder()->error('nope', 400, true, 7, ['field' => 'x']);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame(
            ['message' => 'nope', 'status' => 400, 'error' => true, 'code' => 7, 'results' => ['field' => 'x']],
            $response->getData(true)
        );
    }

    public function test_handle_error_hides_the_message_outside_debug_mode(): void
    {
        config()->set('app.debug', false);
        Log::shouldReceive('error')->once();

        $response = $this->responder()::handleError(new RuntimeException('secret detail'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('Something went wrong. Please try again later.', $response->getData(true)['message']);
        $this->assertTrue($response->getData(true)['error']);
    }

    public function test_handle_error_shows_the_message_in_debug_mode(): void
    {
        config()->set('app.debug', true);
        Log::shouldReceive('error')->once();

        $response = $this->responder()::handleError(new RuntimeException('secret detail'));

        $this->assertSame('secret detail', $response->getData(true)['message']);
    }
}
