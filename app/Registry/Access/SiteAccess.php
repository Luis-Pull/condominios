<?php

namespace App\Registry\Access;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Models\Condominium;
use App\Registry\Models\SiteRole;
use App\Registry\Models\TenantRole;
use App\Registry\Models\Unit;
use App\Registry\Models\UnitHolder;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * What a user may do in one condominium on one day, from the roles and the units that the registry gives them.
 * The levels add up: a member of the committee who owns a unit has both.
 */
final readonly class SiteAccess
{
    /**
     * The roles of a condominium that read every unit of it.
     */
    public const array ALL_UNITS_ROLES = [
        SiteRole::ROLE_ADMINISTRATOR,
        SiteRole::ROLE_ACCOUNTANT,
        SiteRole::ROLE_TREASURER,
        SiteRole::ROLE_COMMITTEE,
        SiteRole::ROLE_CARETAKER,
    ];

    /**
     * @param  list<string>  $siteRoles  The roles of the user in the condominium
     * @param  list<string>  $wholeSiteRoles  The ones of them that are of the whole condominium, not of one area
     * @param  list<int>  $unitIds  The units of the condominium that the user holds
     */
    private function __construct(
        public int $siteId,
        public bool $isTenantManager,
        public array $siteRoles,
        public array $wholeSiteRoles,
        public array $unitIds,
    ) {}

    /**
     * Resolve the access of a user on a day, by default today in the timezone of the condominium, or in the one of
     * the application for a site without a condominium. A role or a unit counts from its first day to its last one,
     * both included.
     *
     * The user must be read from the database, which fills in its `tenant_id`: a user of another tenant can have
     * the id of one of this tenant, so without the right tenant there is no access.
     */
    public static function for(User $user, Site $site, ?CarbonInterface $on = null): self
    {
        $day = $on?->toDateString() ?? self::today(Condominium::query()->find($site->id));

        $siteRoles = self::siteRolesOf($user, $day)->where('site_id', $site->id)->get();

        $unitIds = self::heldUnitsOf($user, $day)->where('site_id', $site->id)->get()
            ->map(fn (UnitHolder $holder): int => $holder->unit_id);

        return new self(
            $site->id,
            self::managerRolesOf($user, $day)->exists(),
            array_values($siteRoles->map(fn (SiteRole $siteRole): string => $siteRole->role)->unique()->all()),
            array_values($siteRoles->filter(fn (SiteRole $siteRole): bool => $siteRole->department_id === null)
                ->map(fn (SiteRole $siteRole): string => $siteRole->role)->unique()->all()),
            array_values($unitIds->unique()->all()),
        );
    }

    /**
     * Whether the user is a manager of the tenant today, for what is not of one condominium, like creating one.
     * Today is the one of the application, as in a site that has no condominium yet.
     */
    public static function managesTenant(User $user): bool
    {
        return self::managerRolesOf($user, Carbon::today()->toDateString())->exists();
    }

    /**
     * Limit a query of sites to the ones that the user enters today: the same ones that entersSite() accepts, each
     * with the day of its own timezone. Like limit(), it is a scope of the query.
     *
     * @param  Builder<Site>  $sites
     * @return Builder<Site>
     */
    public static function limitSites(User $user, Builder $sites): Builder
    {
        $today = Carbon::today()->toDateString();
        // The timezones of the condominiums, by the day that it is in them: three days at most.
        $timezones = Condominium::query()->select('timezone')->distinct()->get()
            ->map(fn (Condominium $condominium): string => $condominium->timezone)
            ->groupBy(fn (string $timezone): string => Carbon::today($timezone)->toDateString());

        return $sites->withGlobalScope(self::class . ':sites', function (Builder $query) use ($user, $today, $timezones): void {
            $id = $query->qualifyColumn('id');

            $query->where(function (Builder $query) use ($user, $id, $today, $timezones): void {
                $query->where(fn (Builder $query) => $query
                    ->whereNotIn($id, Condominium::query()->select('site_id'))
                    ->where(fn (Builder $query) => self::entered($query, $id, $user, $today)));

                foreach ($timezones as $day => $zones) {
                    $query->orWhere(fn (Builder $query) => $query
                        ->whereIn($id, Condominium::query()->select('site_id')->whereIn('timezone', $zones))
                        ->where(fn (Builder $query) => self::entered($query, $id, $user, (string) $day)));
                }
            });
        });
    }

    /**
     * Whether the user has something to do with the condominium.
     */
    public function entersSite(): bool
    {
        return $this->isTenantManager || $this->siteRoles !== [] || $this->unitIds !== [];
    }

    /**
     * The internal areas are for who runs the condominium: the holder of a unit does not read them.
     */
    public function readsDepartments(): bool
    {
        return $this->isTenantManager || $this->siteRoles !== [];
    }

    /**
     * Whether the user runs the whole condominium: an administrator of one internal area does not.
     */
    public function administersSite(): bool
    {
        return $this->holdsInWholeSite(SiteRole::ROLE_ADMINISTRATOR);
    }

    /**
     * Whether the user is a manager of the tenant, or has one of the roles in the whole condominium.
     */
    public function holdsInWholeSite(string ...$roles): bool
    {
        return $this->isTenantManager || array_intersect($this->wholeSiteRoles, $roles) !== [];
    }

    public function writesDepartments(): bool
    {
        return $this->administersSite();
    }

    public function seesAllUnits(): bool
    {
        return $this->isTenantManager || array_intersect($this->siteRoles, self::ALL_UNITS_ROLES) !== [];
    }

    public function seesUnit(Unit $unit): bool
    {
        return $unit->site_id === $this->siteId
            && ($this->seesAllUnits() || in_array($unit->id, $this->unitIds, true));
    }

    /**
     * Limit a query of units to the ones that the user may read.
     *
     * It is a scope of the query, not a condition: it applies when the query runs and groups the other conditions,
     * so an `orWhere` before or after it does not let other units in.
     *
     * @param  Builder<Unit>  $units
     * @return Builder<Unit>
     */
    public function limit(Builder $units): Builder
    {
        return $units->withGlobalScope(self::class . ':' . spl_object_id($this), function (Builder $query): void {
            $query->where($query->qualifyColumn('site_id'), $this->siteId);

            if (! $this->seesAllUnits()) {
                $query->whereIn($query->qualifyColumn('id'), $this->unitIds);
            }
        });
    }

    /**
     * The condition of entersSite(), in a query of sites.
     *
     * @param  Builder<Site>  $sites
     */
    private static function entered(Builder $sites, string $id, User $user, string $day): void
    {
        $sites->whereExists(self::managerRolesOf($user, $day))
            ->orWhereIn($id, self::siteRolesOf($user, $day)->select('site_id'))
            ->orWhereIn($id, self::heldUnitsOf($user, $day)->select('site_id'));
    }

    /**
     * @return Builder<TenantRole>
     */
    private static function managerRolesOf(User $user, string $day): Builder
    {
        return TenantRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where('role', TenantRole::ROLE_MANAGER)
            ->where(fn (Builder $query) => self::inForce($query, $day));
    }

    /**
     * @return Builder<SiteRole>
     */
    private static function siteRolesOf(User $user, string $day): Builder
    {
        return SiteRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where(fn (Builder $query) => self::inForce($query, $day));
    }

    /**
     * @return Builder<UnitHolder>
     */
    private static function heldUnitsOf(User $user, string $day): Builder
    {
        return UnitHolder::query()
            ->where('tenant_id', $user->tenant_id)
            ->where(fn (Builder $query) => self::inForce($query, $day))
            ->whereHas('person', fn (Builder $person) => $person->where('user_id', $user->id))
            // A deleted unit gives no access.
            ->whereHas('unit');
    }

    /**
     * The current day in a condominium, or in the timezone of the application for a site without one.
     */
    public static function today(?Condominium $condominium): string
    {
        return Carbon::today($condominium?->timezone)->toDateString();
    }

    /**
     * Limit a query to what counts on a day: from its first day to its last one, both included.
     *
     * @template TModel of TenantRole|SiteRole|UnitHolder
     *
     * @param  Builder<TModel>  $query
     */
    public static function inForce(Builder $query, string $day): void
    {
        $query->whereDate('starts_on', '<=', $day)
            ->where(fn (Builder $end) => $end->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day));
    }
}
