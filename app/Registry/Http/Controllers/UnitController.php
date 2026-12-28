<?php

namespace App\Registry\Http\Controllers;

use App\Auth\Models\User;
use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;
use App\Registry\Http\Requests\ListUnitsRequest;
use App\Registry\Http\Requests\UnitRequest;
use App\Registry\Http\Resources\UnitResource;
use App\Registry\Models\Unit;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Registry\Swagger\UnitEndpoints: update both together.
 */
class UnitController extends ApiController
{
    public function index(ListUnitsRequest $request, Site $site, #[CurrentUser] User $user): JsonResponse
    {
        $units = SiteAccess::for($user, $site)->limit(Unit::query())
            ->with('building')
            ->where($request->safe(['building_id', 'type', 'status', 'code']))
            ->orderBy('code')
            ->paginate($request->perPage());

        return $this->paginated($units->through(fn (Unit $unit): UnitResource => new UnitResource($unit)));
    }

    public function store(UnitRequest $request, Site $site): JsonResponse
    {
        $unit = new Unit;
        $unit->site()->associate($site);
        $request->write($unit, $site);

        return $this->created(new UnitResource($unit));
    }

    public function show(Site $site, Unit $unit): JsonResponse
    {
        return $this->success(new UnitResource($unit));
    }

    public function update(UnitRequest $request, Site $site, Unit $unit): JsonResponse
    {
        $request->write($unit, $site);

        return $this->success(new UnitResource($unit));
    }

    public function destroy(Site $site, Unit $unit): JsonResponse
    {
        $unit->getConnection()->transaction(function () use ($site, $unit): void {
            // As in UnitRequest::write(): meanwhile, no other request deletes it or makes it the main unit of a new one.
            Site::query()->lockForUpdate()->findOrFail($site->id);
            $unit = Unit::query()->findOrFail($unit->id);

            abort_if(
                $unit->isInUse(),
                Response::HTTP_CONFLICT,
                'The unit is in use and cannot be deleted. Make it inactive instead.',
            );

            $unit->delete();
        });

        return $this->noContent();
    }
}
