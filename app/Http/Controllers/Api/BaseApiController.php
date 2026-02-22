<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class BaseApiController extends Controller
{
    protected function success(mixed $data, string $message = '', int $status = 200): JsonResponse
    {
        $response = ['success' => true, 'data' => $data];
        if ($message) $response['message'] = $message;
        return response()->json($response, $status);
    }

    protected function created(mixed $data, string $message = ''): JsonResponse
    {
        return $this->success($data, $message, 201);
    }

    protected function error(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        $response = ['success' => false, 'error' => $message];
        if ($errors) $response['errors'] = $errors;
        return response()->json($response, $status);
    }

    protected function notFound(string $resource = 'Resource'): JsonResponse
    {
        return $this->error("{$resource} not found.", 404);
    }

    protected function unauthorized(string $message = 'Authentication required.'): JsonResponse
    {
        return $this->error($message, 401);
    }

    protected function forbidden(string $message = 'Access denied.'): JsonResponse
    {
        return $this->error($message, 403);
    }

    protected function validationError(array $errors): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error'   => 'Validation failed.',
            'errors'  => $errors,
        ], 422);
    }

    protected function paginated($paginator, string $key = 'items'): JsonResponse
    {
        return response()->json([
            'success' => true,
            $key      => $paginator->items(),
            'total'   => $paginator->total(),
            'page'    => $paginator->currentPage(),
            'pages'   => $paginator->lastPage(),
            'per_page'=> $paginator->perPage(),
        ]);
    }
}
