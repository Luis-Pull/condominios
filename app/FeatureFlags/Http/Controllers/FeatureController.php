<?php

namespace App\FeatureFlags\Http\Controllers;

use App\FeatureFlags\Http\Requests\ListFeaturesRequest;
use App\Http\Controllers\ApiController;
use App\Tenancy\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Laravel\Pennant\Feature;
use Stancl\Tenancy\Tenancy;

/**
 * The OpenAPI contract of this route is in App\FeatureFlags\Swagger\FeatureEndpoints: update both together.
 */
class FeatureController extends ApiController
{
    /**
     * List the features of a level, by name. Pennant leaves out the ones that take another type of scope.
     */
    public function __invoke(ListFeaturesRequest $request, Tenancy $tenancy): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $tenancy->tenant;
        $values = Feature::for($request->scope($tenant))->all();
        ksort($values);

        return $this->success(array_map(
            // Like Pennant, any value but false is active.
            fn (string $name, mixed $value): array => ['name' => $name, 'active' => $value !== false, 'value' => $value],
            array_keys($values),
            $values,
        ));
    }
}
