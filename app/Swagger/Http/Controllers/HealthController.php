<?php

namespace App\Swagger\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * The OpenAPI contract of this route is in App\Swagger\Swagger\HealthEndpoints: update both together.
 */
class HealthController extends Controller
{
    /**
     * Say that the application answers requests. It reads no dependency, like the database.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }
}
