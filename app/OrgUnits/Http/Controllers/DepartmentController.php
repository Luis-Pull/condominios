<?php

namespace App\OrgUnits\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\OrgUnits\Http\Requests\DepartmentRequest;
use App\OrgUnits\Http\Requests\ListRequest;
use App\OrgUnits\Http\Resources\DepartmentResource;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use Illuminate\Http\JsonResponse;

/**
 * The OpenAPI contract of these routes is in App\OrgUnits\Swagger\DepartmentEndpoints: update both together.
 */
class DepartmentController extends ApiController
{
    public function index(ListRequest $request, Site $site): JsonResponse
    {
        $departments = $site->departments()->orderBy('name')->orderBy('id')->paginate($request->perPage());

        return $this->paginated($departments->through(
            fn (Department $department): DepartmentResource => new DepartmentResource($department),
        ));
    }

    public function store(DepartmentRequest $request, Site $site): JsonResponse
    {
        return $this->created(new DepartmentResource($site->departments()->create($request->validated())));
    }

    public function show(Site $site, Department $department): JsonResponse
    {
        return $this->success(new DepartmentResource($department));
    }

    public function update(DepartmentRequest $request, Site $site, Department $department): JsonResponse
    {
        $department->update($request->validated());

        return $this->success(new DepartmentResource($department));
    }

    public function destroy(Site $site, Department $department): JsonResponse
    {
        $department->delete();

        return $this->noContent();
    }
}
