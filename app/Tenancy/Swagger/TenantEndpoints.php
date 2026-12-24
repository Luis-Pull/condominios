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
                schema: new OA\Schema(type: 'string', maxLength: 63, pattern: '^[a-z0-9][a-z0-9-]*$'),
                example: 'acme',
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The tenant',
                content: new OA\JsonContent(
                    required: ['success', 'message', 'data', 'errors'],
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', nullable: true, example: null),
                        new OA\Property(
                            property: 'data',
                            required: ['id', 'name'],
                            properties: [
                                new OA\Property(property: 'id', type: 'string', example: 'acme'),
                                new OA\Property(property: 'name', type: 'string', example: 'Acme'),
                            ],
                            type: 'object',
                        ),
                        new OA\Property(property: 'errors', type: 'object', nullable: true, example: null),
                    ],
                ),
            ),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist',
                content: new OA\JsonContent(
                    required: ['success', 'message', 'data', 'errors'],
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: false),
                        new OA\Property(property: 'message', type: 'string', example: 'Tenant not found.'),
                        new OA\Property(property: 'data', type: 'object', nullable: true, example: null),
                        new OA\Property(property: 'errors', type: 'object', nullable: true, example: null),
                    ],
                ),
            ),
        ],
    )]
    public function show(): void {}
}
