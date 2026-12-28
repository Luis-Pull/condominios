<?php

namespace App\Billing\Http\Controllers;

use App\Billing\Http\Requests\PeriodListRequest;
use App\Billing\Http\Requests\PeriodRequest;
use App\Billing\Http\Resources\PeriodResource;
use App\Billing\Models\Period;
use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Billing\Swagger\PeriodEndpoints: update both together.
 */
class PeriodController extends ApiController
{
    public function index(PeriodListRequest $request, Site $site): JsonResponse
    {
        $periods = $request->filter(Period::query()->whereBelongsTo($site))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate($request->perPage());

        return $this->paginated($periods->through(fn (Period $period): PeriodResource => new PeriodResource($period)));
    }

    public function store(PeriodRequest $request, Site $site): JsonResponse
    {
        return $this->created(new PeriodResource($request->open($site)));
    }

    public function show(Site $site, Period $period): JsonResponse
    {
        return $this->success(new PeriodResource($period));
    }

    public function update(PeriodRequest $request, Site $site, Period $period): JsonResponse
    {
        return $this->success(new PeriodResource($request->change($period)));
    }

    public function destroy(Site $site, Period $period): JsonResponse
    {
        try {
            DB::transaction(function () use ($site, $period): void {
                // The lock of PeriodRequest::open(): no other period of the condominium is opened or deleted meanwhile.
                Site::query()->lockForUpdate()->findOrFail($site->id);
                $current = Period::query()->findOrFail($period->id);

                abort_unless(
                    $current->status === Period::STATUS_OPEN,
                    Response::HTTP_CONFLICT,
                    'The period is not open and cannot be deleted.',
                );
                abort_if(
                    $current->isBetweenOthers(),
                    Response::HTTP_CONFLICT,
                    'The period is between two others and cannot be deleted: the months of a condominium have no gaps.',
                );

                $current->deleteOrFail();
            });
        } catch (QueryException $exception) {
            // The foreign keys also find a deleted expense, which keeps its row and its period.
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The period has expenses or is in use, and cannot be deleted.',
            );

            throw $exception;
        }

        return $this->noContent();
    }
}
