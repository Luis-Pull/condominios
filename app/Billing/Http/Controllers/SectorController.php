<?php

namespace App\Billing\Http\Controllers;

use App\Billing\Http\Requests\SectorRequest;
use App\Billing\Http\Resources\SectorResource;
use App\Billing\Models\Sector;
use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use App\Support\Api\ListRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Billing\Swagger\SectorEndpoints: update both together.
 */
class SectorController extends ApiController
{
    public function index(ListRequest $request, Site $site): JsonResponse
    {
        $sectors = Sector::query()->whereBelongsTo($site)->orderBy('name')->paginate($request->perPage());

        return $this->paginated($sectors->through(fn (Sector $sector): SectorResource => new SectorResource($sector)));
    }

    public function store(SectorRequest $request, Site $site): JsonResponse
    {
        $sector = new Sector;
        $sector->site()->associate($site);

        return $this->created(new SectorResource($request->write($sector)));
    }

    public function show(Site $site, Sector $sector): JsonResponse
    {
        return $this->success(new SectorResource($sector));
    }

    public function update(SectorRequest $request, Site $site, Sector $sector): JsonResponse
    {
        return $this->success(new SectorResource($request->write($sector)));
    }

    public function destroy(Site $site, Sector $sector): JsonResponse
    {
        try {
            DB::transaction(function () use ($site, $sector): void {
                // The lock of SectorRequest::write(): the sector does not become the general one meanwhile.
                Site::query()->lockForUpdate()->findOrFail($site->id);
                $current = Sector::query()->findOrFail($sector->id);

                abort_if(
                    $current->is_general,
                    Response::HTTP_CONFLICT,
                    'The general sector of the condominium cannot be deleted.',
                );

                $current->deleteOrFail();
            });
        } catch (QueryException $exception) {
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The sector has coefficients or expenses and cannot be deleted.',
            );

            throw $exception;
        }

        return $this->noContent();
    }
}
