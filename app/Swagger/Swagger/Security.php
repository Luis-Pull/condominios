<?php

namespace App\Swagger\Swagger;

use OpenApi\Attributes as OA;

/**
 * What the routes under `/api/tenants/{tenant}` share, because their middleware group is `tenant.api`:
 * the token of the request, how the portal gets it, and the answers to a request that has no valid one.
 * A route that also requires a role answers 403 with `Forbidden` instead of `UserOfAnotherTenant`.
 */
#[OA\SecurityScheme(
    securityScheme: 'oauth2',
    type: 'oauth2',
    description: 'A request sends the access token in the header `Authorization: Bearer <token>`. '
        . 'The token comes from the authorization code grant with PKCE (`code_challenge_method=S256`), for a public client '
        . 'without a secret. The person logs in at `/tenants/{tenant}/login` and returns to the `redirect_uri` with a '
        . 'code, which is exchanged for an access token and a refresh token. Each use of a refresh token replaces it. '
        . 'A token is valid only in the tenant that issued it. In the URLs, `{tenant}` is the id of the tenant.',
    flows: [
        new OA\Flow(
            flow: 'authorizationCode',
            authorizationUrl: '/tenants/{tenant}/oauth/authorize',
            tokenUrl: '/tenants/{tenant}/oauth/token',
            refreshUrl: '/tenants/{tenant}/oauth/token',
            scopes: [],
        ),
    ],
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
#[OA\Response(
    response: 'Forbidden',
    description: 'The user is not of the tenant, or has no role that allows the request',
    content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
)]
final class Security {}
