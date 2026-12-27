<?php

namespace App\OrgUnits\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\OrgUnits\Http\Requests\ListRequest;
use App\OrgUnits\Http\Requests\SiteRequest;
use App\OrgUnits\Http\Resources\SiteResource;
use App\OrgUnits\Models\Site;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\OrgUnits\Swagger\SiteEndpoints: update both together.
 */
class SiteController extends ApiController
{
    public function index(ListRequest $request): JsonResponse
    {
        $sites = Site::query()->orderBy('name')->orderBy('id')->paginate($request->perPage());

        return $this->paginated($sites->through(fn (Site $site): SiteResource => new SiteResource($site)));
    }

    public function store(SiteRequest $request): JsonResponse
    {
        return $this->created(new SiteResource(Site::query()->create($request->validated())));
    }

    public function show(Site $site): JsonResponse
    {
        return $this->success(new SiteResource($site));
    }

    public function update(SiteRequest $request, Site $site): JsonResponse
    {
        $site->update($request->validated());

        return $this->success(new SiteResource($site));
    }

    public function destroy(Site $site): JsonResponse
    {
        abort_if($site->departments()->exists(), Response::HTTP_CONFLICT, 'The site has departments and cannot be deleted.');

        $site->delete();

        return $this->noContent();
    }
}
