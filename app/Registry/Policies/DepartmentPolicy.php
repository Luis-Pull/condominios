<?php

namespace App\Registry\Policies;

use App\Auth\Models\User;
use App\OrgUnits\Models\Department;
use App\OrgUnits\Models\Site;
use App\Registry\Access\SiteAccess;

/**
 * The internal areas of a condominium. It is of the registry for the same reason as SitePolicy.
 */
class DepartmentPolicy
{
    public function viewAny(User $user, Site $site): bool
    {
        return SiteAccess::for($user, $site)->readsDepartments();
    }

    public function view(User $user, Department $department): bool
    {
        return $this->viewAny($user, $department->site()->firstOrFail());
    }

    public function create(User $user, Site $site): bool
    {
        return SiteAccess::for($user, $site)->writesDepartments();
    }

    public function update(User $user, Department $department): bool
    {
        return $this->create($user, $department->site()->firstOrFail());
    }

    public function delete(User $user, Department $department): bool
    {
        return $this->create($user, $department->site()->firstOrFail());
    }
}
