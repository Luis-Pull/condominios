<?php

namespace App\Registry\Access;

use App\Auth\Models\User;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;

/**
 * What a user is today in the tenant as a whole, for the records that all its condominiums share and that have no
 * site, like the suppliers. For the records of one condominium, SiteAccess answers.
 */
final readonly class TenantAccess
{
    /**
     * @param  list<string>  $siteRoles  The roles of the user in any condominium
     * @param  list<string>  $wholeSiteRoles  The ones of them that are of a whole condominium, not of one area
     */
    private function __construct(
        public bool $isTenantManager,
        public array $siteRoles,
        public array $wholeSiteRoles,
    ) {}

    /**
     * Resolve the access of a user, from the roles that RolesInForce finds today.
     *
     * The user must be read from the database, as in SiteAccess::for().
     */
    public static function for(User $user): self
    {
        $roles = RolesInForce::for($user);
        $siteRoles = collect($roles->siteRoles);
        $wholeSiteRoles = $siteRoles->filter(fn (SiteRole $role): bool => $role->department_id === null);

        return new self(
            collect($roles->tenantRoles)->contains(fn (TenantRole $role): bool => $role->role === TenantRole::ROLE_MANAGER),
            array_values($siteRoles->map(fn (SiteRole $role): string => $role->role)->unique()->all()),
            array_values($wholeSiteRoles->map(fn (SiteRole $role): string => $role->role)->unique()->all()),
        );
    }

    /**
     * Whether the user is a manager of the tenant, or has one of the roles in any condominium, also in one area of it.
     */
    public function holds(string ...$roles): bool
    {
        return $this->isTenantManager || array_intersect($this->siteRoles, $roles) !== [];
    }

    /**
     * Whether the user is a manager of the tenant, or has one of the roles in the whole of any condominium.
     */
    public function holdsInWholeSite(string ...$roles): bool
    {
        return $this->isTenantManager || array_intersect($this->wholeSiteRoles, $roles) !== [];
    }

    /**
     * Whether the user reads every unit of at least one condominium.
     */
    public function seesWholeSite(): bool
    {
        return $this->holds(...SiteAccess::ALL_UNITS_ROLES);
    }
}
