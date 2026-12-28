<?php

namespace App\Auth\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Laravel\Passport\Client as PassportClient;
use Laravel\Passport\Scope;

/**
 * An application that asks for tokens in the name of a user of the tenant.
 */
class Client extends PassportClient
{
    /**
     * An application of the platform does not ask the person to approve it.
     *
     * @param  Scope[]  $scopes
     */
    public function skipsAuthorization(Authenticatable $user, array $scopes): bool
    {
        return $this->firstParty();
    }
}
