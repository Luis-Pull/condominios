<?php

namespace App\Swagger\Swagger;

use OpenApi\Attributes as OA;

/**
 * What every route under `/api/tenants/{tenant}` shares, because its middleware group is `tenant.api`:
 * the token of the request, and the answers to a request that has no valid one.
 */
#[OA\SecurityScheme(
    securityScheme: 'bearer',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'An OAuth access token of the tenant of the path. It is not valid in another tenant.',
)]
#[OA\Response(
    response: 'Unauthenticated',
    description: 'The request has no token, or the token is not valid in the tenant',
    content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
)]
#[OA\Response(
    response: 'UserOfAnotherTenant',
    description: 'The user is not of the tenant',
    content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
)]
final class Security {}
