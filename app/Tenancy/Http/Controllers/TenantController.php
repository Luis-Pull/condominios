<?php

namespace App\Tenancy\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\Tenancy\Http\Resources\TenantResource;
use Illuminate\Http\JsonResponse;
use Stancl\Tenancy\Tenancy;

/**
 * The OpenAPI contract of this route is in App\Tenancy\Swagger\TenantEndpoints: update both together.
 */
class TenantController extends ApiController
{
    /**
     * Show the tenant of the path.
     */
    public function __invoke(Tenancy $tenancy): JsonResponse
    {
        return $this->success(new TenantResource($tenancy->tenant));
    }
}
