<?php

namespace App\Tenancy\Exceptions;

use InvalidArgumentException;

/**
 * The id cannot be the one of a tenant: it does not fit in its path or in the name of its database.
 */
class InvalidTenantIdException extends InvalidArgumentException
{
    public static function malformed(string $id): self
    {
        return new self("The id of the tenant [{$id}] must have at most 63 lowercase letters, digits and hyphens, not start with a hyphen, and not be empty or 0.");
    }
}
