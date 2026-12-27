<?php

namespace App\FeatureFlags\Listeners;

use App\FeatureFlags\FeatureScope;
use App\FeatureFlags\FeatureWriter;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Events\TenantDeleted;

/**
 * Forgets the features of a tenant, a site or a department that is deleted. They are in the central
 * database, which no foreign key reaches, and a new tenant with the same id would get them.
 */
class ForgetFeatures
{
    public function __construct(private FeatureWriter $features) {}

    public function handle(TenantDeleted|Site|Department $deleted): void
    {
        $scope = $this->scope($deleted);

        // A deletion that is rolled back must keep the features: they are not in its transaction.
        DB::afterCommit(fn () => $this->features->forget($scope));
    }

    private function scope(TenantDeleted|Site|Department $deleted): FeatureScope
    {
        // The row is in the database of the current tenant. The model has no tenant_id if it was just created.
        /** @var Tenant $tenant */
        $tenant = $deleted instanceof TenantDeleted ? $deleted->tenant : tenant();

        return match (true) {
            $deleted instanceof Site       => new FeatureScope($tenant->id, $deleted->id),
            $deleted instanceof Department => new FeatureScope($tenant->id, $deleted->site_id, $deleted->id),
            default                        => new FeatureScope($tenant->id),
        };
    }
}
