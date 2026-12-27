<?php

namespace App\FeatureFlags;

use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * The scope of a feature that is checked without one: the most specific level that the route of the
 * request names. Without a route, like in a job, it is the current tenant, and outside a tenant, none.
 */
class DefaultFeatureScope
{
    public function __invoke(): ?FeatureScope
    {
        $tenant = tenant();

        if (! $tenant instanceof Tenant) {
            return null;
        }

        $department = $this->fromRoute('department', Department::class);

        if ($department?->tenant_id === $tenant->id) {
            return new FeatureScope($tenant->id, $department->site_id, $department->id);
        }

        $site = $this->fromRoute('site', Site::class);

        // Code that runs in another tenant during the request must not get the site of the route.
        return new FeatureScope($tenant->id, $site?->tenant_id === $tenant->id ? $site->id : null);
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @return TModel|null
     */
    private function fromRoute(string $parameter, string $model): ?Model
    {
        $value = request()->route($parameter);

        if ($value === null || $value instanceof $model) {
            return $value;
        }

        // An id that was not read from the database could store features of a site that does not exist.
        throw new LogicException("The route parameter [{$parameter}] must be bound to its model before a feature is checked.");
    }
}
