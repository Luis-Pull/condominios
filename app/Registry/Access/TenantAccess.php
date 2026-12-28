<?php

namespace App\Registry\Access;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use Illuminate\Support\Carbon;

/**
 * What a user is today in the tenant as a whole, for the records that all its condominiums share and that have no
 * site, like the suppliers. For the records of one condominium, SiteAccess answers.
 */
final readonly class TenantAccess
{
    /**
     * @param  list<string>  $siteRoles  The roles of the user in any condominium
     */
    private function __construct(
        public bool $isTenantManager,
        public array $siteRoles,
    ) {}

    /**
     * Resolve the access of a user. As in SiteAccess, today is the day of each condominium, and a role counts from
     * its first day to its last one, both included. A manager is one while the role is in force in any condominium.
     *
     * The user must be read from the database, which fills in its `tenant_id`: without the right tenant there is
     * no access.
     */
    public static function for(User $user): self
    {
        $today = Site::query()
            ->leftJoin('REG_condominiums', 'REG_condominiums.site_id', '=', 'ORG_sites.id')
            ->pluck('REG_condominiums.timezone', 'ORG_sites.id')
            // A site without a condominium has the timezone of the application.
            ->map(fn (mixed $timezone): string => Carbon::today(is_string($timezone) ? $timezone : null)->toDateString());

        // A tenant without condominiums also has a manager, who creates the first one.
        $tenantDays = $today->isEmpty() ? collect([Carbon::today()->toDateString()]) : $today->unique();

        $isTenantManager = TenantRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where('role', TenantRole::ROLE_MANAGER)
            ->get()
            ->contains(fn (TenantRole $role): bool => $tenantDays->contains(
                fn (string $day): bool => self::inForce($role, $day),
            ));

        $siteRoles = SiteRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn (SiteRole $role): bool => self::inForce($role, $today[$role->site_id]))
            ->map(fn (SiteRole $role): string => $role->role);

        return new self($isTenantManager, array_values($siteRoles->unique()->all()));
    }

    /**
     * Whether the user is a manager of the tenant, or has one of the roles in any condominium.
     */
    public function holds(string ...$roles): bool
    {
        return $this->isTenantManager || array_intersect($this->siteRoles, $roles) !== [];
    }

    /**
     * Whether the user reads every unit of at least one condominium.
     */
    public function seesWholeSite(): bool
    {
        return $this->holds(...SiteAccess::ALL_UNITS_ROLES);
    }

    private static function inForce(TenantRole|SiteRole $role, string $day): bool
    {
        return $role->starts_on->toDateString() <= $day
            && ($role->ends_on === null || $role->ends_on->toDateString() >= $day);
    }
}
