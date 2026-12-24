<?php

namespace App\Swagger\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

/**
 * The OpenAPI contract of this route is in App\Swagger\Swagger\HealthEndpoints: update both together.
 */
class HealthController extends ApiController
{
    /**
     * Say that the application answers requests. It reads no dependency, like the database.
     */
    public function __invoke(): JsonResponse
    {
        return $this->success(['status' => 'ok'], 'OK');
    }
}
