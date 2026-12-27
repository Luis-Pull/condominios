<?php

namespace App\Tenancy\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The path names a tenant that does not exist. As any HTTP exception, it is not reported.
 */
class TenantNotFoundException extends NotFoundHttpException
{
    public function __construct()
    {
        parent::__construct('Tenant not found.');
    }
}
