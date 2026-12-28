<?php

namespace App\Billing\Http\Controllers;

use App\Billing\Http\Requests\ExpenseCategoryRequest;
use App\Billing\Http\Resources\ExpenseCategoryResource;
use App\Billing\Models\ExpenseCategory;
use App\Http\Controllers\ApiController;
use App\Support\Api\ListRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\Billing\Swagger\ExpenseCategoryEndpoints: update both together.
 */
class ExpenseCategoryController extends ApiController
{
    public function index(ListRequest $request): JsonResponse
    {
        $expenseCategories = ExpenseCategory::query()->orderBy('name')->paginate($request->perPage());

        return $this->paginated($expenseCategories->through(
            fn (ExpenseCategory $expenseCategory): ExpenseCategoryResource => new ExpenseCategoryResource($expenseCategory),
        ));
    }

    public function store(ExpenseCategoryRequest $request): JsonResponse
    {
        $expenseCategory = $request->write(
            fn (): ExpenseCategory => ExpenseCategory::query()->create(['is_active' => true, ...$request->validated()]),
        );

        return $this->created(new ExpenseCategoryResource($expenseCategory));
    }

    public function show(ExpenseCategory $expenseCategory): JsonResponse
    {
        return $this->success(new ExpenseCategoryResource($expenseCategory));
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): JsonResponse
    {
        $request->write(fn (): bool => $expenseCategory->update($request->validated()));

        return $this->success(new ExpenseCategoryResource($expenseCategory));
    }

    /**
     * The foreign keys of the expenses, the budgets and the statements say whether the category is in use.
     */
    public function destroy(ExpenseCategory $expenseCategory): JsonResponse
    {
        try {
            $expenseCategory->deleteOrFail();
        } catch (QueryException $exception) {
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The expense category is in use and cannot be deleted. Deactivate it instead.',
            );

            throw $exception;
        }

        return $this->noContent();
    }
}
