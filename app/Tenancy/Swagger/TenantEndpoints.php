<?php

namespace App\Tenancy\Swagger;

use OpenApi\Attributes as OA;

final class TenantEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}',
        summary: 'The tenant of the path',
        tags: ['Tenants'],
        parameters: [
            new OA\Parameter(
                name: 'tenant',
                in: 'path',
                required: true,
                description: 'The id of the tenant',
                schema: new OA\Schema(type: 'string', maxLength: 63, pattern: '^([a-z1-9]|[a-z0-9][a-z0-9-]+)$'),
                example: 'acme',
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The tenant',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(
                            property: 'data',
                            required: ['id', 'name'],
                            properties: [
                                new OA\Property(property: 'id', type: 'string', example: 'acme'),
                                new OA\Property(property: 'name', type: 'string', example: 'Acme'),
                            ],
                            type: 'object',
                        ),
                    ]),
                ]),
            ),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}
}
