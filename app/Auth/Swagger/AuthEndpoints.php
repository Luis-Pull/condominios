<?php

namespace App\Auth\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AuthenticatedUser',
    description: 'The user of the token, with what the registry says about them. It has only the roles in force today: '
        . 'one of a condominium, in its timezone; one of the tenant, in the timezone of any of its condominiums or of '
        . 'the application. An owner or a renter has no role: they are the holders of a unit.',
    required: ['id', 'name', 'email', 'person', 'tenant_roles', 'site_roles'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Ana Pérez'),
        new OA\Property(property: 'email', type: 'string', example: 'ana@example.com'),
        new OA\Property(
            property: 'person',
            description: 'The person of the registry that the account belongs to. A manager or an accountant can have none.',
            required: ['id', 'name', 'document_number', 'email', 'phone'],
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 7),
                new OA\Property(property: 'name', type: 'string', example: 'Ana Pérez'),
                new OA\Property(property: 'document_number', type: 'string', nullable: true, example: '30111222'),
                new OA\Property(property: 'email', type: 'string', nullable: true, example: 'ana@example.com'),
                new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+54 11 5555 0101'),
            ],
            type: 'object',
            nullable: true,
        ),
        new OA\Property(
            property: 'tenant_roles',
            description: 'The roles in the tenant, which are valid in all its condominiums.',
            type: 'array',
            items: new OA\Items(
                required: ['role', 'starts_on', 'ends_on'],
                properties: [
                    new OA\Property(property: 'role', type: 'string', enum: ['manager'], example: 'manager'),
                    new OA\Property(property: 'starts_on', type: 'string', format: 'date', example: '2026-01-01'),
                    new OA\Property(property: 'ends_on', type: 'string', format: 'date', nullable: true, example: null),
                ],
                type: 'object',
            ),
        ),
        new OA\Property(
            property: 'site_roles',
            description: 'The roles in one condominium.',
            type: 'array',
            items: new OA\Items(
                required: ['role', 'site_id', 'department_id', 'starts_on', 'ends_on'],
                properties: [
                    new OA\Property(
                        property: 'role',
                        type: 'string',
                        enum: ['administrator', 'accountant', 'treasurer', 'committee', 'caretaker', 'staff'],
                        example: 'committee',
                    ),
                    new OA\Property(property: 'site_id', type: 'integer', example: 1),
                    new OA\Property(
                        property: 'department_id',
                        description: 'The internal area of the role. Null: it is of the whole condominium.',
                        type: 'integer',
                        nullable: true,
                        example: null,
                    ),
                    new OA\Property(property: 'starts_on', type: 'string', format: 'date', example: '2026-01-01'),
                    new OA\Property(property: 'ends_on', type: 'string', format: 'date', nullable: true, example: '2026-12-31'),
                ],
                type: 'object',
            ),
        ),
    ],
)]
final class AuthEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/auth/me',
        summary: 'The user of the token, their person of the registry and their roles in force',
        tags: ['Auth'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The user of the token',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/AuthenticatedUser'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function me(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/auth/logout',
        summary: 'Revoke the access token of the request and its refresh token',
        description: 'A 401 revokes nothing: when the access token has expired, its refresh token still works. The portal '
            . 'must first use the refresh token, and then log out with the new access token. '
            . 'The tokens of the other devices of the user stay valid. The session of the login page is apart: while '
            . 'it lasts, a new code does not ask for the password, unless `/oauth/authorize` has `prompt=login`.',
        tags: ['Auth'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Neither token works any more'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function logout(): void {}
}
