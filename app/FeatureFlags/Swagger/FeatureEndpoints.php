<?php

namespace App\FeatureFlags\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Feature',
    description: 'A feature at a level: a tenant, a site or a department.',
    required: ['name', 'active', 'value'],
    properties: [
        new OA\Property(property: 'name', type: 'string', example: 'reservations'),
        new OA\Property(property: 'active', type: 'boolean', example: true),
        new OA\Property(
            property: 'value',
            description: 'A boolean, or the value that the feature has at the level. It is active with any value but false.',
            nullable: true,
            example: true,
        ),
    ],
)]
final class FeatureEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/features',
        summary: 'The features of the tenant, of a site or of a department, by name',
        tags: ['Features'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(
                name: 'site',
                in: 'query',
                description: 'The id of a site of the tenant, to list its features. Required with department.',
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(
                name: 'department',
                in: 'query',
                description: 'The id of a department of the site, to list its features',
                schema: new OA\Schema(type: 'integer'),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The features of the most specific level that the query names',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Feature')),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, it has no such site, or the site has no such department',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'site or department is not a number, or department comes without its site',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}
}
