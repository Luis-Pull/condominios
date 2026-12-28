<?php

namespace App\Billing;

use App\Auth\Models\User;
use App\Billing\Models\Fund;
use App\Billing\Models\Period;
use App\Billing\Models\Sector;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;
use App\Registry\Access\TenantAccess;
use App\Registry\Models\SiteRole;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * The billing of a condominium: its expenses, the statements of its units, its funds, its budget and the closing
 * of a month.
 *
 * It does not register its migrations: tenants:migrate reads them from the paths of config/tenancy.php.
 */
class BillingServiceProvider extends ServiceProvider
{
    /**
     * Read the records that every condominium of the tenant shares, like the suppliers.
     */
    public const string VIEW_CATALOG = 'billing.catalog.view';

    /**
     * Add a record to them, which affects no other condominium.
     */
    public const string CREATE_CATALOG = 'billing.catalog.create';

    /**
     * Change or delete one of them, which affects every condominium.
     */
    public const string MANAGE_CATALOG = 'billing.catalog.manage';

    /**
     * Read the billing of one condominium, like its funds, its periods and its sectors.
     */
    public const string VIEW_SITE = 'billing.site.view';

    /**
     * Change how the billing of one condominium is set up, like its funds, its periods and its sectors.
     */
    public const string MANAGE_SITE = 'billing.site.manage';

    public function boot(): void
    {
        $this->definePermissions();

        // The scoped routes look for these records through their site, whose module does not know the billing.
        Site::resolveRelationUsing('funds', fn (Site $site): HasMany => $site->hasMany(Fund::class));
        Site::resolveRelationUsing('periods', fn (Site $site): HasMany => $site->hasMany(Period::class));
        Site::resolveRelationUsing('sectors', fn (Site $site): HasMany => $site->hasMany(Sector::class));

        if (! $this->app->routesAreCached()) {
            Route::middleware('tenant.api')
                ->prefix('api/tenants/{tenant}/billing')
                ->name('tenants.billing.')
                ->group(__DIR__ . '/routes/api.php');
        }
    }

    /**
     * Every route of the module asks for one of these permissions with the middleware `can`.
     */
    private function definePermissions(): void
    {
        Gate::define(self::VIEW_CATALOG, fn (User $user): bool => TenantAccess::for($user)->seesWholeSite());

        Gate::define(self::CREATE_CATALOG, fn (User $user): bool => TenantAccess::for($user)
            ->holdsInWholeSite(SiteRole::ROLE_ADMINISTRATOR, SiteRole::ROLE_ACCOUNTANT));

        Gate::define(self::MANAGE_CATALOG, fn (User $user): bool => TenantAccess::for($user)->isTenantManager);

        Gate::define(self::VIEW_SITE, fn (User $user, Site $site): bool => SiteAccess::for($user, $site)->seesAllUnits());

        Gate::define(self::MANAGE_SITE, fn (User $user, Site $site): bool => SiteAccess::for($user, $site)
            ->holdsInWholeSite(SiteRole::ROLE_ADMINISTRATOR, SiteRole::ROLE_ACCOUNTANT));
    }
}
