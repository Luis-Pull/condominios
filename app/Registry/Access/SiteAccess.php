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
 * What a user may read in one condominium on one day, from the roles and the units that the registry gives them.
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
     * @param  list<int>  $unitIds  The units of the condominium that the user holds
     */
    private function __construct(
        public int $siteId,
        public bool $isTenantManager,
        public array $siteRoles,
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

        $isTenantManager = TenantRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where('role', TenantRole::ROLE_MANAGER)
            ->where(fn (Builder $query) => self::inForce($query, $day))
            ->exists();

        $siteRoles = SiteRole::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where('site_id', $site->id)
            ->where(fn (Builder $query) => self::inForce($query, $day))
            ->get()
            ->map(fn (SiteRole $siteRole): string => $siteRole->role);

        $unitIds = UnitHolder::query()
            ->where('tenant_id', $user->tenant_id)
            ->where('site_id', $site->id)
            ->where(fn (Builder $query) => self::inForce($query, $day))
            ->whereHas('person', fn (Builder $person) => $person->where('user_id', $user->id))
            // A deleted unit gives no access.
            ->whereHas('unit')
            ->get()
            ->map(fn (UnitHolder $holder): int => $holder->unit_id);

        return new self(
            $site->id,
            $isTenantManager,
            array_values($siteRoles->unique()->all()),
            array_values($unitIds->unique()->all()),
        );
    }

    /**
     * Whether the user has something to do with the condominium.
     */
    public function entersSite(): bool
    {
        return $this->isTenantManager || $this->siteRoles !== [] || $this->unitIds !== [];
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
