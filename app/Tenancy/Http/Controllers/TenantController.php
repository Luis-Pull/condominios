<?php

namespace App\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Tenancy\Http\Resources\TenantResource;
use Illuminate\Http\JsonResponse;
use Stancl\Tenancy\Tenancy;

/**
 * The OpenAPI contract of this route is in App\Tenancy\Swagger\TenantEndpoints: update both together.
 */
class TenantController extends Controller
{
    /**
     * Show the tenant of the path.
     */
    public function __invoke(Tenancy $tenancy): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => null,
            'data'    => new TenantResource($tenancy->tenant),
            'errors'  => null,
        ]);
    }
}
