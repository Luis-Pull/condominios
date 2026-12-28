<?php

namespace App\Registry\Policies;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;

/**
 * It is of the registry, not of the module of the sites, because the registry knows who has a role in one.
 */
class SitePolicy
{
    public function view(User $user, Site $site): bool
    {
        return SiteAccess::for($user, $site)->entersSite();
    }
}
