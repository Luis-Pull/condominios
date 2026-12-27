<?php

namespace App\Swagger\Swagger;

use OpenApi\Attributes as OA;

/**
 * Schemas shared by every module. They describe the envelope that App\Support\Api\ApiResponseTrait
 * builds: update both together.
 */
#[OA\Schema(
    schema: 'ApiResponse',
    description: 'Envelope of every response with a body.',
    required: ['success', 'message', 'data', 'errors'],
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', nullable: true),
        new OA\Property(property: 'data', description: 'Payload: its shape depends on the endpoint.', nullable: true),
        new OA\Property(property: 'errors', type: 'object', additionalProperties: true, nullable: true, example: null),
    ],
)]
#[OA\Schema(
    schema: 'ErrorResponse',
    description: 'Envelope of every error.',
    required: ['success', 'message', 'data', 'errors'],
    properties: [
        new OA\Property(property: 'success', type: 'boolean', example: false),
        new OA\Property(property: 'message', type: 'string', example: 'Not Found'),
        new OA\Property(property: 'data', type: 'object', nullable: true, example: null),
        new OA\Property(
            property: 'errors',
            description: 'Details of the error. In a failed validation (422), the messages of each field.',
            type: 'object',
            additionalProperties: true,
            nullable: true,
            example: null,
        ),
    ],
)]
#[OA\Schema(
    schema: 'PaginatedResponse',
    description: 'Envelope of a page of records.',
    required: ['meta'],
    allOf: [
        new OA\Schema(ref: '#/components/schemas/ApiResponse'),
        new OA\Schema(properties: [
            new OA\Property(
                property: 'meta',
                required: ['current_page', 'last_page', 'per_page', 'total'],
                properties: [
                    new OA\Property(property: 'current_page', type: 'integer', example: 1),
                    new OA\Property(property: 'last_page', type: 'integer', example: 1),
                    new OA\Property(property: 'per_page', type: 'integer', example: 15),
                    new OA\Property(property: 'total', type: 'integer', example: 2),
                ],
                type: 'object',
            ),
        ]),
    ],
)]
final class Schemas {}
