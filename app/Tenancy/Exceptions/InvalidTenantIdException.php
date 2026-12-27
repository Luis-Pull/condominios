<?php

namespace App\Tenancy\Exceptions;

use InvalidArgumentException;

/**
 * The id cannot be the one of a tenant: it does not fit in its path or in the name of its database.
 */
class InvalidTenantIdException extends InvalidArgumentException {}
