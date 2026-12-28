<?php

namespace App\OrgUnits\Http\Controllers;

use App\Auth\Models\User;
use App\Http\Controllers\ApiController;
use App\OrgUnits\Http\Requests\ListRequest;
use App\OrgUnits\Http\Requests\SiteRequest;
use App\OrgUnits\Http\Resources\SiteResource;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\OrgUnits\Swagger\SiteEndpoints: update both together.
 */
class SiteController extends ApiController
{
    public function index(ListRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        $sites = SiteAccess::limitSites($user, Site::query())->orderBy('name')->orderBy('id')->paginate($request->perPage());

        return $this->paginated($sites->through(fn (Site $site): SiteResource => new SiteResource($site)));
    }

    #[Authorize('create', Site::class)]
    public function store(SiteRequest $request): JsonResponse
    {
        $site = $request->write(fn (): Site => Site::query()->create($request->validated()));

        return $this->created(new SiteResource($site));
    }

    #[Authorize('view', 'site')]
    public function show(Site $site): JsonResponse
    {
        return $this->success(new SiteResource($site));
    }

    #[Authorize('update', 'site')]
    public function update(SiteRequest $request, Site $site): JsonResponse
    {
        $request->write(fn (): bool => $site->update($request->validated()));

        return $this->success(new SiteResource($site));
    }

    #[Authorize('delete', 'site')]
    public function destroy(Site $site): JsonResponse
    {
        try {
            $site->deleteOrFail();
        } catch (QueryException $exception) {
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The site is in use and cannot be deleted.',
            );

            throw $exception;
        }

        return $this->noContent();
    }
}
