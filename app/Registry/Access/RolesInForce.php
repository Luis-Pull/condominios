<?php

namespace App\Registry\Access;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Condominium;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use Illuminate\Database\Eloquent\Builder;

/**
 * The roles that a user has today in the tenant and in its condominiums. A role of a condominium counts on the
 * current day of that condominium, and one of the tenant on the current day of any of them or of the application.
 * SiteAccess defines those days and when a role is in force.
 *
 * It says what to show to the user. What the user may do is the answer of SiteAccess in a condominium, and of
 * TenantAccess in the tenant as a whole.
 */
final readonly class RolesInForce
{
    /**
     * @param  list<TenantRole>  $tenantRoles
     * @param  list<SiteRole>  $siteRoles
     */
    private function __construct(
        public array $tenantRoles,
        public array $siteRoles,
    ) {}

    /**
     * The user must be read from the database, as in SiteAccess::for().
     */
    public static function for(User $user): self
    {
        $condominiums = Condominium::query()->get()->keyBy('site_id');

        // The sites by their current day. The timezones of the world give three days at most.
        $sitesByDay = Site::query()->get()
            ->groupBy(fn (Site $site): string => SiteAccess::today($condominiums->get($site->id)));

        // A role of the tenant is in force when it is in at least one site, or on the day of the application, which
        // is the one of SiteAccess::managesTenant().
        $tenantDays = $sitesByDay->keys()->push(SiteAccess::today(null))->unique()->all();

        $tenantRoles = TenantRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where(function (Builder $query) use ($tenantDays): void {
                foreach ($tenantDays as $day) {
                    $query->orWhere(fn (Builder $role) => SiteAccess::inForce($role, $day));
                }
            })
            ->orderBy('id')
            ->get();

        $siteRoles = SiteRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where(function (Builder $query) use ($sitesByDay): void {
                foreach ($sitesByDay as $day => $sites) {
                    $query->orWhere(fn (Builder $role) => SiteAccess::inForce($role->whereIn('site_id', $sites->modelKeys()), $day));
                }
            })
            ->orderBy('id')
            ->get();

        return new self(array_values($tenantRoles->all()), array_values($siteRoles->all()));
    }
}
