<?php

namespace App\OrgUnits\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\OrgUnits\Http\Requests\DepartmentRequest;
use App\OrgUnits\Http\Requests\ListRequest;
use App\OrgUnits\Http\Resources\DepartmentResource;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Symfony\Component\HttpFoundation\Response;

/**
 * The OpenAPI contract of these routes is in App\OrgUnits\Swagger\DepartmentEndpoints: update both together.
 */
class DepartmentController extends ApiController
{
    #[Authorize('viewAny', [Department::class, 'site'])]
    public function index(ListRequest $request, Site $site): JsonResponse
    {
        $departments = $site->departments()->orderBy('name')->orderBy('id')->paginate($request->perPage());

        return $this->paginated($departments->through(
            fn (Department $department): DepartmentResource => new DepartmentResource($department),
        ));
    }

    #[Authorize('create', [Department::class, 'site'])]
    public function store(DepartmentRequest $request, Site $site): JsonResponse
    {
        try {
            $department = $request->write(fn (): Department => $site->departments()->create($request->validated()));
        } catch (QueryException $exception) {
            abort_if(in_array($exception->getCode(), ['23000', '23503'], true), Response::HTTP_NOT_FOUND);

            throw $exception;
        }

        return $this->created(new DepartmentResource($department));
    }

    #[Authorize('view', 'department')]
    public function show(Site $site, Department $department): JsonResponse
    {
        return $this->success(new DepartmentResource($department));
    }

    #[Authorize('update', 'department')]
    public function update(DepartmentRequest $request, Site $site, Department $department): JsonResponse
    {
        $request->write(fn (): bool => $department->update($request->validated()));

        return $this->success(new DepartmentResource($department));
    }

    #[Authorize('delete', 'department')]
    public function destroy(Site $site, Department $department): JsonResponse
    {
        try {
            $department->deleteOrFail();
        } catch (QueryException $exception) {
            abort_if(
                in_array($exception->getCode(), ['23000', '23001', '23503'], true),
                Response::HTTP_CONFLICT,
                'The department is in use and cannot be deleted.',
            );

            throw $exception;
        }

        return $this->noContent();
    }
}
