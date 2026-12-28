<?php

namespace App\Billing\Http\Controllers;

use App\Billing\Http\Requests\SupplierListRequest;
use App\Billing\Http\Requests\SupplierRequest;
use App\Billing\Http\Resources\SupplierResource;
use App\Billing\Models\Supplier;
use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Billing\Swagger\SupplierEndpoints: update both together.
 */
class SupplierController extends ApiController
{
    public function index(SupplierListRequest $request): JsonResponse
    {
        $suppliers = $request->filter(Supplier::query())->orderBy('name')->orderBy('id')->paginate($request->perPage());

        return $this->paginated($suppliers->through(
            fn (Supplier $supplier): SupplierResource => new SupplierResource($supplier),
        ));
    }

    public function store(SupplierRequest $request): JsonResponse
    {
        $supplier = $request->write(
            fn (): Supplier => Supplier::query()->create(['is_active' => true, ...$request->validated()]),
        );

        return $this->created(new SupplierResource($supplier));
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return $this->success(new SupplierResource($supplier));
    }

    public function update(SupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $request->write(fn (): bool => $supplier->update($request->validated()));

        return $this->success(new SupplierResource($supplier));
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        DB::transaction(function () use ($supplier): void {
            // A soft delete does not check the foreign keys. With the lock, an expense that is being created for
            // the supplier is either seen here or waits.
            $locked = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);

            abort_if(
                $locked->expenses()->exists(),
                Response::HTTP_CONFLICT,
                'The supplier has expenses and cannot be deleted. Deactivate it instead.',
            );

            $locked->deleteOrFail();
        });

        return $this->noContent();
    }
}
