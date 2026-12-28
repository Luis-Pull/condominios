<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Finds the user of a session only inside a tenant. The browser sends the session of a tenant to the central pages
 * too, and the central database has no users: there the person is a guest, and the session stays as it is.
 */
class TenantUserProvider extends EloquentUserProvider
{
    public function retrieveById(mixed $identifier): ?Authenticatable
    {
        return tenancy()->initialized ? parent::retrieveById($identifier) : null;
    }
}
