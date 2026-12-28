<?php

namespace App\Registry\Swagger;

use App\Registry\Models\Unit;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Unit',
    description: 'A private place of a condominium.',
    required: ['id', 'code', 'type', 'floor', 'status', 'building', 'parent_unit_id'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'code', type: 'string', example: 'A-101'),
        new OA\Property(property: 'type', type: 'string', enum: Unit::TYPES, example: Unit::TYPE_APARTMENT),
        new OA\Property(property: 'floor', type: 'string', example: '1', nullable: true),
        new OA\Property(property: 'status', type: 'string', enum: Unit::STATUSES, example: Unit::STATUS_ACTIVE),
        new OA\Property(
            property: 'building',
            description: 'Null when the unit is in no building, like a house.',
            required: ['id', 'name'],
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'Torre A'),
            ],
            type: 'object',
            nullable: true,
        ),
        new OA\Property(
            property: 'parent_unit_id',
            description: 'The main unit of a parking space or a storage room, like its apartment. Always null for the other types.',
            type: 'integer',
            example: null,
            nullable: true,
        ),
    ],
)]
#[OA\Schema(
    schema: 'UnitInput',
    description: 'The fields of a unit.',
    properties: [
        new OA\Property(
            property: 'code',
            description: 'No other unit of the site has it, not even a deleted one.',
            type: 'string',
            maxLength: 255,
            example: 'A-101',
        ),
        new OA\Property(
            property: 'type',
            description: 'A unit that has a main unit stays a parking space or a storage room, unless the request also sets parent_unit_id to null.',
            type: 'string',
            enum: Unit::TYPES,
            example: Unit::TYPE_APARTMENT,
        ),
        new OA\Property(property: 'floor', type: 'string', maxLength: 255, example: '1', nullable: true),
        new OA\Property(
            property: 'building_id',
            description: 'A building of the same site, or null for a unit in no building.',
            type: 'integer',
            example: 1,
            nullable: true,
        ),
        new OA\Property(
            property: 'parent_unit_id',
            description: 'The main unit of a parking space or a storage room: another unit of the same site that has no main unit itself. A unit of another type, or that is the main one of others, cannot have one.',
            type: 'integer',
            example: null,
            nullable: true,
        ),
        new OA\Property(
            property: 'status',
            description: 'A new unit without a status is active.',
            type: 'string',
            enum: Unit::STATUSES,
            example: Unit::STATUS_ACTIVE,
        ),
    ],
)]
final class UnitEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/registry/sites/{site}/units',
        description: 'The manager of the tenant and the roles that run the condominium get all of them; a holder, only their own units; the staff, none. A user without a link with the condominium gets a 403.',
        summary: 'The units of the site that the user may see, by code',
        security: [['oauth2' => []]],
        tags: ['Units'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(
                name: 'building_id',
                in: 'query',
                description: 'Only the units of this building',
                schema: new OA\Schema(type: 'integer'),
            ),
            new OA\Parameter(
                name: 'type',
                in: 'query',
                description: 'Only the units of this type',
                schema: new OA\Schema(type: 'string', enum: Unit::TYPES),
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                description: 'Only the units with this status',
                schema: new OA\Schema(type: 'string', enum: Unit::STATUSES),
            ),
            new OA\Parameter(
                name: 'code',
                in: 'query',
                description: 'Only the unit with exactly this code',
                schema: new OA\Schema(type: 'string', maxLength: 255),
            ),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of units',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Unit')),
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
                description: 'A filter, page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/registry/sites/{site}/units',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Create a unit',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['code', 'type'],
            allOf: [new OA\Schema(ref: '#/components/schemas/UnitInput')],
        )),
        tags: ['Units'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new unit',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Unit'),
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
                description: 'A field is not valid, another unit of the site has the code, or the building or the main unit cannot be the one of this unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/registry/sites/{site}/units/{unit}',
        description: 'The manager of the tenant and the roles that run the condominium read any of them; a holder, only their own units. Any other user gets a 403.',
        summary: 'A unit',
        security: [['oauth2' => []]],
        tags: ['Units'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Unit'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The unit',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Unit'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/registry/sites/{site}/units/{unit}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Change the fields of a unit that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UnitInput')),
        tags: ['Units'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Unit'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The unit, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Unit'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, another unit of the site has the code, or the building or the main unit cannot be the one of this unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/registry/sites/{site}/units/{unit}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403.',
        summary: 'Change the fields of a unit that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UnitInput')),
        tags: ['Units'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Unit'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The unit, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Unit'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, another unit of the site has the code, or the building or the main unit cannot be the one of this unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/registry/sites/{site}/units/{unit}',
        description: 'For the manager of the tenant and an administrator of the whole condominium. Any other user gets a 403. One that is in use is not deleted: change its status to inactive.',
        summary: 'Delete a unit',
        security: [['oauth2' => []]],
        tags: ['Units'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Unit'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The unit is deleted. Its code is still taken'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such unit',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'The unit is in use: it has holders, accessory units or records of another module, like coefficients or statements',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
