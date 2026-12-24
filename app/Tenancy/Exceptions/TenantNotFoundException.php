<?php

namespace App\Tenancy\Exceptions;

use Illuminate\Http\JsonResponse;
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

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'data'    => null,
            'errors'  => null,
        ], $this->getStatusCode());
    }
}
