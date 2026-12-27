<?php

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Standard JSON envelope shared by every module:
 *
 *   { "success": bool, "message": string|null, "data": mixed, "errors": array|null }
 *
 * Paginated responses add a "meta" key. Included by App\Http\Controllers\ApiController, and by
 * ApiExceptionRenderer for the exceptions. The OpenAPI schemas of this envelope are in
 * App\Swagger\Swagger\Schemas: update both together.
 */
trait ApiResponseTrait
{
    protected function success(mixed $data = null, ?string $message = null, int $code = Response::HTTP_OK): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
        ], $code);
    }

    protected function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return $this->success($data, $message, Response::HTTP_CREATED);
    }

    /**
     * Map the items to an API Resource first (`$paginator->through(...)`), otherwise the
     * raw models are serialized with every attribute.
     *
     * @param  LengthAwarePaginator<int, covariant mixed>  $paginator
     */
    protected function paginated(LengthAwarePaginator $paginator, ?string $message = null): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $paginator->items(),
            'errors'  => null,
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * @param  array<array-key, mixed>|null  $errors  Field-level or extra error details.
     */
    protected function error(string $message, int $code = Response::HTTP_BAD_REQUEST, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ], $code);
    }

    /**
     * A 204 cannot carry the envelope: the body is empty by definition.
     */
    protected function noContent(): JsonResponse
    {
        return response()->json(status: Response::HTTP_NO_CONTENT);
    }
}
