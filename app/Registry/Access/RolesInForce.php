<?php

namespace App\Registry\Access;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Condominium;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use Illuminate\Support\Carbon;

/**
 * The roles that a user has today in the tenant and in its condominiums, with the same days as SiteAccess: a role
 * counts from its first day to its last one, both included, in the timezone of the condominium.
 *
 * It says what to show to the user. What the user may read in a condominium is the answer of SiteAccess.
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
        // The current day in each site. One without a condominium uses the timezone of the application.
        $condominiums = Condominium::query()->get()->keyBy('site_id');
        $days = Site::query()->get()
            ->mapWithKeys(fn (Site $site): array => [$site->id => Carbon::today($condominiums->get($site->id)?->timezone)->toDateString()]);

        // A role of the tenant is in force when it is in at least one site. A tenant can have no sites yet.
        $tenantDays = $days->isEmpty() ? [Carbon::today()->toDateString()] : $days->unique()->all();

        $tenantRoles = TenantRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->filter(fn (TenantRole $role): bool => array_any($tenantDays, fn (string $day): bool => self::covers($role, $day)));

        $siteRoles = SiteRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->filter(fn (SiteRole $role): bool => self::covers($role, $days[$role->site_id]));

        return new self(array_values($tenantRoles->all()), array_values($siteRoles->all()));
    }

    private static function covers(TenantRole|SiteRole $role, string $day): bool
    {
        return $role->starts_on->toDateString() <= $day
            && ($role->ends_on === null || $role->ends_on->toDateString() >= $day);
    }
}
