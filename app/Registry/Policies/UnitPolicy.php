<?php

namespace App\Registry\Policies;

use App\Auth\Models\User;
use App\Registry\Access\SiteAccess;
use App\Registry\Models\Unit;

/**
 * It protects one unit. A list of units is limited in its query, with SiteAccess::limit().
 */
class UnitPolicy
{
    public function view(User $user, Unit $unit): bool
    {
        return SiteAccess::for($user, $unit->site()->firstOrFail())->seesUnit($unit);
    }
}
