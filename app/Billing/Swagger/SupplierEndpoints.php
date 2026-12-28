<?php

namespace App\Billing\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Supplier',
    description: 'A company or a person that the condominiums pay. Every condominium of the tenant shares it.',
    required: ['id', 'name', 'tax_id', 'email', 'phone', 'is_active'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Ascensores del Sur'),
        new OA\Property(property: 'tax_id', type: 'string', nullable: true, example: '30-12345678-9'),
        new OA\Property(property: 'email', type: 'string', nullable: true, example: 'ventas@example.com'),
        new OA\Property(property: 'phone', type: 'string', nullable: true, example: '+54 11 5555-0100'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
)]
#[OA\Schema(
    schema: 'SupplierInput',
    description: 'The fields of a supplier.',
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Ascensores del Sur'),
        new OA\Property(
            property: 'tax_id',
            description: 'Unique in the tenant, also among the deleted suppliers.',
            type: 'string',
            maxLength: 255,
            nullable: true,
            example: '30-12345678-9',
        ),
        new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, nullable: true, example: 'ventas@example.com'),
        new OA\Property(property: 'phone', type: 'string', maxLength: 255, nullable: true, example: '+54 11 5555-0100'),
        new OA\Property(property: 'is_active', description: 'A new supplier is active by default.', type: 'boolean', example: true),
    ],
)]
final class SupplierEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/suppliers',
        summary: 'The suppliers of the tenant, by name',
        description: 'Requires a role that reads every unit of a condominium, in any condominium of the tenant. Without it the answer is 403.',
        tags: ['Suppliers'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
            new OA\Parameter(
                name: 'is_active',
                in: 'query',
                description: 'Only the active suppliers, or only the ones that are not',
                schema: new OA\Schema(type: 'boolean'),
            ),
            new OA\Parameter(
                name: 'q',
                in: 'query',
                description: 'A text that the name or the tax id contains, in upper or lower case',
                schema: new OA\Schema(type: 'string', maxLength: 255),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of suppliers',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Supplier')),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'page, per_page or a filter is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/billing/suppliers',
        summary: 'Create a supplier',
        description: 'Requires the role of manager of the tenant, or of administrator or accountant of a whole condominium, in any of them: a role limited to one internal area does not create. Without it the answer is 403.',
        tags: ['Suppliers'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            allOf: [new OA\Schema(ref: '#/components/schemas/SupplierInput')],
        )),
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new supplier',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Supplier'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another supplier of the tenant has the tax id, also a deleted one',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/suppliers/{supplier}',
        summary: 'A supplier',
        description: 'Requires a role that reads every unit of a condominium, in any condominium of the tenant. Without it the answer is 403.',
        tags: ['Suppliers'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Supplier'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The supplier',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Supplier'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such supplier',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/billing/suppliers/{supplier}',
        summary: 'Change the fields of a supplier that the request brings',
        description: 'Requires the role of manager of the tenant, because the change affects every condominium. Without it the answer is 403.',
        tags: ['Suppliers'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Supplier'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/SupplierInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The supplier, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Supplier'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such supplier',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another supplier of the tenant has the tax id, also a deleted one',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/billing/suppliers/{supplier}',
        summary: 'Change the fields of a supplier that the request brings',
        description: 'Requires the role of manager of the tenant, because the change affects every condominium. Without it the answer is 403.',
        tags: ['Suppliers'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Supplier'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/SupplierInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The supplier, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Supplier'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such supplier',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another supplier of the tenant has the tax id, also a deleted one',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/billing/suppliers/{supplier}',
        summary: 'Delete a supplier that has no expenses',
        description: 'Requires the role of manager of the tenant, because the change affects every condominium. Without it the answer is 403.',
        tags: ['Suppliers'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Supplier'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The supplier is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such supplier',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'The supplier has expenses: it can only be deactivated',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
