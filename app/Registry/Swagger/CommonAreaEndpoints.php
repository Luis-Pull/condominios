<?php

namespace App\Registry\Swagger;

use App\Registry\Http\Requests\ListCommonAreasRequest;
use App\Registry\Models\CommonArea;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CommonArea',
    description: 'A place that is shared, like a park or a lobby: of one building or of the whole condominium.',
    required: ['id', 'name', 'building_id', 'status'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Lobby'),
        new OA\Property(
            property: 'building_id',
            description: 'Null: it is of the whole condominium.',
            type: 'integer',
            example: 1,
            nullable: true,
        ),
        new OA\Property(property: 'status', type: 'string', enum: CommonArea::STATUSES, example: CommonArea::STATUS_ACTIVE),
    ],
)]
#[OA\Schema(
    schema: 'CommonAreaInput',
    description: 'The fields of a common area.',
    properties: [
        new OA\Property(
            property: 'name',
            description: 'No other common area of the same building has it or, without a building, no other one of the whole condominium.',
            type: 'string',
            maxLength: 255,
            example: 'Lobby',
        ),
        new OA\Property(
            property: 'building_id',
            description: 'A building of the site. Null, or a new common area without it: of the whole condominium.',
            type: 'integer',
            example: 1,
            nullable: true,
        ),
        new OA\Property(
            property: 'status',
            description: 'A new common area without a status is active.',
            type: 'string',
            enum: CommonArea::STATUSES,
            example: CommonArea::STATUS_ACTIVE,
        ),
    ],
)]
final class CommonAreaEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/registry/sites/{site}/common-areas',
        description: 'Whoever may enter the condominium reads them. Any other user of the tenant gets a 403.',
        summary: 'The common areas of the site, by name',
        security: [['oauth2' => []]],
        tags: ['Common areas'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(
                name: 'building_id',
                in: 'query',
                description: 'Only the common areas of this building',
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(
                name: 'scope',
                in: 'query',
                description: 'site: only the ones of the whole condominium. building: only the ones of a building, whichever it is.',
                schema: new OA\Schema(type: 'string', enum: ListCommonAreasRequest::SCOPES),
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                description: 'Only the common areas with this status',
                schema: new OA\Schema(type: 'string', enum: CommonArea::STATUSES),
            ),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of common areas',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/CommonArea')),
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
                description: 'building_id, scope, status, page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/registry/sites/{site}/common-areas',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Create a common area',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            allOf: [new OA\Schema(ref: '#/components/schemas/CommonAreaInput')],
        )),
        tags: ['Common areas'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new common area',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/CommonArea'),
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
                description: 'A field is not valid, the building is not of the site, or another common area of the same place has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/registry/sites/{site}/common-areas/{common_area}',
        description: 'Whoever may enter the condominium reads it. Any other user of the tenant gets a 403.',
        summary: 'A common area',
        security: [['oauth2' => []]],
        tags: ['Common areas'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/CommonArea'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The common area',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/CommonArea'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such common area',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/registry/sites/{site}/common-areas/{common_area}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Change the fields of a common area that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CommonAreaInput')),
        tags: ['Common areas'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/CommonArea'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The common area, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/CommonArea'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such common area',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, the building is not of the site, or another common area of the same place has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/registry/sites/{site}/common-areas/{common_area}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Change the fields of a common area that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/CommonAreaInput')),
        tags: ['Common areas'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/CommonArea'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The common area, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/CommonArea'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such common area',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, the building is not of the site, or another common area of the same place has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/registry/sites/{site}/common-areas/{common_area}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Delete a common area',
        security: [['oauth2' => []]],
        tags: ['Common areas'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/CommonArea'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The common area is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such common area',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
