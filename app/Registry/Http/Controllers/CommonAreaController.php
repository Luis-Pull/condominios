<?php

namespace App\Registry\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use App\Registry\Http\Requests\CommonAreaRequest;
use App\Registry\Http\Requests\ListCommonAreasRequest;
use App\Registry\Http\Resources\CommonAreaResource;
use App\Registry\Models\CommonArea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * The OpenAPI contract of these routes is in App\Registry\Swagger\CommonAreaEndpoints: update both together.
 */
class CommonAreaController extends ApiController
{
    public function index(ListCommonAreasRequest $request, Site $site): JsonResponse
    {
        $scope = $request->validated('scope');

        $commonAreas = CommonArea::query()
            ->whereBelongsTo($site)
            ->where($request->safe(['building_id', 'status']))
            ->when($scope === ListCommonAreasRequest::SCOPE_SITE, fn (Builder $query) => $query->whereNull('building_id'))
            ->when($scope === ListCommonAreasRequest::SCOPE_BUILDING, fn (Builder $query) => $query->whereNotNull('building_id'))
            ->orderBy('name')
            // Two buildings can have an area with the same name.
            ->orderBy('id')
            ->paginate($request->perPage());

        return $this->paginated($commonAreas->through(
            fn (CommonArea $commonArea): CommonAreaResource => new CommonAreaResource($commonArea),
        ));
    }

    public function store(CommonAreaRequest $request, Site $site): JsonResponse
    {
        $commonArea = new CommonArea($request->validated());
        $commonArea->site()->associate($site);
        $request->write(fn (): bool => $commonArea->save());

        return $this->created(new CommonAreaResource($commonArea));
    }

    public function show(Site $site, CommonArea $commonArea): JsonResponse
    {
        return $this->success(new CommonAreaResource($commonArea));
    }

    public function update(CommonAreaRequest $request, Site $site, CommonArea $commonArea): JsonResponse
    {
        $request->write(fn (): bool => $commonArea->update($request->validated()));

        return $this->success(new CommonAreaResource($commonArea));
    }

    public function destroy(Site $site, CommonArea $commonArea): JsonResponse
    {
        $commonArea->deleteOrFail();

        return $this->noContent();
    }
}
