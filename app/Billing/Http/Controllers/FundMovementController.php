<?php

namespace App\Billing\Http\Controllers;

use App\Billing\Http\Resources\FundMovementResource;
use App\Billing\Models\Fund;
use App\Billing\Models\FundMovement;
use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use App\Support\Api\ListRequest;
use Illuminate\Http\JsonResponse;

/**
 * The OpenAPI contract of this route is in App\Billing\Swagger\FundEndpoints: update both together.
 */
class FundMovementController extends ApiController
{
    public function index(ListRequest $request, Site $site, Fund $fund): JsonResponse
    {
        $movements = $fund->movements()->orderBy('movement_no')->paginate($request->perPage());

        return $this->paginated($movements->through(
            fn (FundMovement $movement): FundMovementResource => new FundMovementResource($movement),
        ));
    }
}
