<?php

namespace App\Billing\Http\Controllers;

use App\Billing\Http\Requests\FundRequest;
use App\Billing\Http\Resources\FundResource;
use App\Billing\Models\Fund;
use App\Http\Controllers\ApiController;
use App\OrgUnits\Models\Site;
use App\Support\Api\ListRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Billing\Swagger\FundEndpoints: update both together.
 */
class FundController extends ApiController
{
    public function index(ListRequest $request, Site $site): JsonResponse
    {
        $funds = Fund::query()
            ->whereBelongsTo($site)
            ->withSum('movements as balance', 'amount')
            ->orderBy('name')
            ->paginate($request->perPage());

        return $this->paginated($funds->through(fn (Fund $fund): FundResource => new FundResource($fund)));
    }

    public function store(FundRequest $request, Site $site): JsonResponse
    {
        $fund = new Fund(['is_active' => true]);
        $fund->site()->associate($site);

        return $this->created($this->withBalance($request->write($fund)));
    }

    public function show(Site $site, Fund $fund): JsonResponse
    {
        return $this->success($this->withBalance($fund));
    }

    public function update(FundRequest $request, Site $site, Fund $fund): JsonResponse
    {
        return $this->success($this->withBalance($request->write($fund)));
    }

    public function destroy(Site $site, Fund $fund): JsonResponse
    {
        try {
            DB::transaction(function () use ($site, $fund): void {
                // The lock of FundRequest::write(): the fund does not become the operating one meanwhile.
                Site::query()->lockForUpdate()->findOrFail($site->id);
                $current = Fund::query()->findOrFail($fund->id);

                abort_if(
                    $current->type === Fund::TYPE_OPERATING,
                    Response::HTTP_CONFLICT,
                    'The operating fund of the condominium cannot be deleted.',
                );

                $current->deleteOrFail();
            });
        } catch (QueryException $exception) {
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The fund has movements or is in use, and cannot be deleted. Deactivate it instead.',
            );

            throw $exception;
        }

        return $this->noContent();
    }

    private function withBalance(Fund $fund): FundResource
    {
        return new FundResource($fund->loadSum('movements as balance', 'amount'));
    }
}
