<?php

namespace App\Registry;

use App\OrgUnits\Models\Site;
use App\Registry\Models\Unit;
use App\Registry\Policies\SitePolicy;
use App\Registry\Policies\UnitPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * The registry of a condominium: its buildings, units, common areas, people and roles, and what each user may
 * read of it.
 *
 * It does not register its migrations: tenants:migrate reads them from the paths of config/tenancy.php.
 */
class RegistryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Site::class, SitePolicy::class);
        Gate::policy(Unit::class, UnitPolicy::class);
    }
}
