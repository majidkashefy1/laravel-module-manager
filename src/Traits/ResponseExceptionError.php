<?php

namespace Kashefy\Modules\ModuleManagement\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

trait ResponseExceptionError
{
    /**
     * Log an exception and convert it into a JSON error response.
     * The exception message is only exposed when app.debug is enabled.
     */
    public static function handleError(Throwable $e): JsonResponse
    {
        Log::error($e->getMessage(), [
            'package' => 'module-manager',
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        $status = Response::HTTP_INTERNAL_SERVER_ERROR;

        return response()->json([
            'message' => config('app.debug') ? $e->getMessage() : __('modulemanagement::admin.servererror'),
            'status' => $status,
            'error' => true,
            'code' => $e->getCode(),
            'results' => [],
        ], $status);
    }
}
