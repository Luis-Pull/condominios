<?php

namespace App\Billing\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Sector',
    description: 'The units of a condominium that share an expense: all of them, the ones of a building, or others that cross buildings, like the parking spaces.',
    required: ['id', 'name', 'is_general', 'building_id'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Torre A'),
        new OA\Property(property: 'is_general', description: 'The sector of the whole condominium, which has one.', type: 'boolean', example: false),
        new OA\Property(
            property: 'building_id',
            description: 'Null: it is the general sector, or it crosses buildings.',
            type: 'integer',
            nullable: true,
            example: 1,
        ),
    ],
)]
#[OA\Schema(
    schema: 'SectorInput',
    description: 'The fields of a sector.',
    properties: [
        new OA\Property(property: 'name', description: 'Unique in the condominium.', type: 'string', maxLength: 255, example: 'Torre A'),
        new OA\Property(
            property: 'is_general',
            description: 'A condominium has one general sector, which cannot stop being the general one.',
            type: 'boolean',
            example: false,
        ),
        new OA\Property(
            property: 'building_id',
            description: 'A building of the site. The general sector cannot have one.',
            type: 'integer',
            nullable: true,
            example: 1,
        ),
    ],
)]
final class SectorEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/sectors',
        summary: 'The sectors of the condominium, by name',
        description: 'Requires a role that reads every unit of the condominium. Without it the answer is 403.',
        tags: ['Sectors'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of sectors',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Sector')),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such site',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/billing/sites/{site}/sectors',
        summary: 'Create a sector',
        description: 'Requires the role of manager of the tenant, or of administrator or accountant of the whole condominium: a role limited to one internal area only reads. Without it the answer is 403.',
        tags: ['Sectors'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'is_general'],
            allOf: [new OA\Schema(ref: '#/components/schemas/SectorInput')],
        )),
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new sector',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Sector'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such site',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, the building is not of the site, or another sector of the condominium has the name; or it is a second general sector, or a general sector of a building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/sectors/{sector}',
        summary: 'A sector',
        description: 'Requires a role that reads every unit of the condominium. Without it the answer is 403.',
        tags: ['Sectors'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Sector'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The sector',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Sector'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such sector',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/billing/sites/{site}/sectors/{sector}',
        summary: 'Change the fields of a sector that the request brings',
        description: 'Requires the role of manager of the tenant, or of administrator or accountant of the whole condominium: a role limited to one internal area only reads. Without it the answer is 403.',
        tags: ['Sectors'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Sector'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/SectorInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The sector, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Sector'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such sector',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, the building is not of the site, or another sector of the condominium has the name; or the change would leave the condominium without a general sector, with two, or with a general sector of a building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/billing/sites/{site}/sectors/{sector}',
        summary: 'Change the fields of a sector that the request brings',
        description: 'Requires the role of manager of the tenant, or of administrator or accountant of the whole condominium: a role limited to one internal area only reads. Without it the answer is 403.',
        tags: ['Sectors'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Sector'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/SectorInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The sector, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Sector'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such sector',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, the building is not of the site, or another sector of the condominium has the name; or the change would leave the condominium without a general sector, with two, or with a general sector of a building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/billing/sites/{site}/sectors/{sector}',
        summary: 'Delete a sector that has no coefficients or expenses',
        description: 'Requires the role of manager of the tenant, or of administrator or accountant of the whole condominium: a role limited to one internal area only reads. Without it the answer is 403.',
        tags: ['Sectors'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Sector'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The sector is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such sector',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'It is the general sector, or it has coefficients or expenses',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
