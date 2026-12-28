<?php

namespace App\Registry\Policies;

use App\Auth\Models\User;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;

/**
 * It is of the registry, not of the module of the sites, because the registry knows who has a role in one.
 * It protects one site. A list of sites is limited in its query, with SiteAccess::limitSites().
 */
class SitePolicy
{
    public function view(User $user, Site $site): bool
    {
        return SiteAccess::for($user, $site)->entersSite();
    }

    public function create(User $user): bool
    {
        return SiteAccess::managesTenant($user);
    }

    public function update(User $user, Site $site): bool
    {
        return SiteAccess::for($user, $site)->isTenantManager;
    }

    public function delete(User $user, Site $site): bool
    {
        return SiteAccess::for($user, $site)->isTenantManager;
    }
}
