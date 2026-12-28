<?php

namespace App\Registry;

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;
use App\Registry\Models\Building;
use App\Registry\Models\CommonArea;
use App\Registry\Models\Unit;
use App\Registry\Policies\DepartmentPolicy;
use App\Registry\Policies\SitePolicy;
use App\Registry\Policies\UnitPolicy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * The registry of a condominium: its buildings, units, common areas, people and roles, and what each user may
 * do in it.
 *
 * It does not register its migrations: tenants:migrate reads them from the paths of config/tenancy.php.
 */
class RegistryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Site::class, SitePolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Unit::class, UnitPolicy::class);

        Gate::define('registry.manage', fn (User $user, Site $site): bool => SiteAccess::for($user, $site)->administersSite());

        // The scoped routes look for these records through their site, whose module does not know the registry.
        Site::resolveRelationUsing('buildings', fn (Site $site): HasMany => $site->hasMany(Building::class));
        Site::resolveRelationUsing('commonAreas', fn (Site $site): HasMany => $site->hasMany(CommonArea::class));
        Site::resolveRelationUsing('units', fn (Site $site): HasMany => $site->hasMany(Unit::class));

        if (! $this->app->routesAreCached()) {
            Route::middleware('tenant.api')
                ->prefix('api/tenants/{tenant}/registry')
                ->name('tenants.registry.')
                ->group(__DIR__ . '/routes/api.php');
        }
    }
}
