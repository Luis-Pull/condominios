<?php

namespace App\Swagger\Swagger;

use OpenApi\Attributes as OA;

final class HealthEndpoints
{
    #[OA\Get(
        path: '/api/health',
        summary: 'Whether the application answers requests',
        tags: ['Health'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The application answers requests',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'OK'),
                        new OA\Property(
                            property: 'data',
                            required: ['status'],
                            properties: [
                                new OA\Property(property: 'status', type: 'string', example: 'ok'),
                            ],
                            type: 'object',
                        ),
                    ]),
                ]),
            ),
        ],
    )]
    public function health(): void {}
}
