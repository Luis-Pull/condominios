<?php

namespace App\Registry\Swagger;

use App\Registry\Models\Building;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Building',
    description: 'A tower or a block of a condominium.',
    required: ['id', 'name', 'status'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Torre A'),
        new OA\Property(property: 'status', type: 'string', enum: Building::STATUSES, example: Building::STATUS_ACTIVE),
    ],
)]
#[OA\Schema(
    schema: 'BuildingInput',
    description: 'The fields of a building.',
    properties: [
        new OA\Property(
            property: 'name',
            description: 'No other building of the site has it.',
            type: 'string',
            maxLength: 255,
            example: 'Torre A',
        ),
        new OA\Property(
            property: 'status',
            description: 'A new building without a status is active.',
            type: 'string',
            enum: Building::STATUSES,
            example: Building::STATUS_ACTIVE,
        ),
    ],
)]
final class BuildingEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/registry/sites/{site}/buildings',
        description: 'Whoever may enter the condominium reads them. Any other user of the tenant gets a 403.',
        summary: 'The buildings of the site, by name',
        security: [['oauth2' => []]],
        tags: ['Buildings'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                description: 'Only the buildings with this status',
                schema: new OA\Schema(type: 'string', enum: Building::STATUSES),
            ),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of buildings',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Building')),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such site',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'status, page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/registry/sites/{site}/buildings',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Create a building',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            allOf: [new OA\Schema(ref: '#/components/schemas/BuildingInput')],
        )),
        tags: ['Buildings'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new building',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Building'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such site',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another building of the site has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/registry/sites/{site}/buildings/{building}',
        description: 'Whoever may enter the condominium reads it. Any other user of the tenant gets a 403.',
        summary: 'A building',
        security: [['oauth2' => []]],
        tags: ['Buildings'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Building'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The building',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Building'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/registry/sites/{site}/buildings/{building}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Change the fields of a building that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/BuildingInput')),
        tags: ['Buildings'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Building'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The building, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Building'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another building of the site has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/registry/sites/{site}/buildings/{building}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Change the fields of a building that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/BuildingInput')),
        tags: ['Buildings'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Building'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The building, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Building'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another building of the site has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/registry/sites/{site}/buildings/{building}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403. One that is in use is not deleted: change its status to inactive.',
        summary: 'Delete a building',
        security: [['oauth2' => []]],
        tags: ['Buildings'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Building'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The building is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such building',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'The building is in use: it has units, common areas or records of another module',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
