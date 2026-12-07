<?php

namespace Kashefy\Modules\ModuleManagement\Traits;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

trait Responsible
{
    /**
     * Build a successful JSON response.
     */
    public function success(string $message, mixed $results = [], int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'status' => $status,
            'error' => false,
            'results' => $results,
        ], $status);
    }

    /**
     * Build an error JSON response.
     */
    public function error(string $message, int $status = Response::HTTP_BAD_REQUEST, bool $error = true, int $code = 0, mixed $results = []): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'status' => $status,
            'error' => $error,
            'code' => $code,
            'results' => $results,
        ], $status);
    }
}
