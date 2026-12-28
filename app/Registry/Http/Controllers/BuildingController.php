<?php

namespace App\Registry\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use App\Registry\Http\Requests\BuildingRequest;
use App\Registry\Http\Requests\ListBuildingsRequest;
use App\Registry\Http\Resources\BuildingResource;
use App\Registry\Models\Building;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Registry\Swagger\BuildingEndpoints: update both together.
 */
class BuildingController extends ApiController
{
    public function index(ListBuildingsRequest $request, Site $site): JsonResponse
    {
        $buildings = Building::query()
            ->whereBelongsTo($site)
            ->where($request->safe(['status']))
            ->orderBy('name')
            ->paginate($request->perPage());

        return $this->paginated($buildings->through(
            fn (Building $building): BuildingResource => new BuildingResource($building),
        ));
    }

    public function store(BuildingRequest $request, Site $site): JsonResponse
    {
        $building = new Building($request->validated());
        $building->site()->associate($site);

        try {
            $request->write(fn (): bool => $building->save());
        } catch (QueryException $exception) {
            abort_if(in_array($exception->getCode(), ['23000', '23503'], true), Response::HTTP_NOT_FOUND);

            throw $exception;
        }

        return $this->created(new BuildingResource($building));
    }

    public function show(Site $site, Building $building): JsonResponse
    {
        return $this->success(new BuildingResource($building));
    }

    public function update(BuildingRequest $request, Site $site, Building $building): JsonResponse
    {
        $request->write(fn (): bool => $building->update($request->validated()));

        return $this->success(new BuildingResource($building));
    }

    public function destroy(Site $site, Building $building): JsonResponse
    {
        try {
            $building->deleteOrFail();
        } catch (QueryException $exception) {
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The building is in use and cannot be deleted. Make it inactive instead.',
            );

            throw $exception;
        }

        return $this->noContent();
    }
}
