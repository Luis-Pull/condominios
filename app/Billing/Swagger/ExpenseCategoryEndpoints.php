<?php

namespace App\Billing\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ExpenseCategory',
    description: 'What an expense is for. Every condominium of the tenant shares it, so their expenses can be compared.',
    required: ['id', 'name', 'accounting_code', 'is_active'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Ascensores'),
        new OA\Property(property: 'accounting_code', type: 'string', nullable: true, example: '5.1.03'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
    ],
)]
#[OA\Schema(
    schema: 'ExpenseCategoryInput',
    description: 'The fields of an expense category.',
    properties: [
        new OA\Property(property: 'name', description: 'Unique in the tenant.', type: 'string', maxLength: 255, example: 'Ascensores'),
        new OA\Property(
            property: 'accounting_code',
            description: 'Its code in the accounting system, to export the closing.',
            type: 'string',
            maxLength: 255,
            nullable: true,
            example: '5.1.03',
        ),
        new OA\Property(property: 'is_active', description: 'A new expense category is active by default.', type: 'boolean', example: true),
    ],
)]
final class ExpenseCategoryEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/expense-categories',
        summary: 'The expense categories of the tenant, by name',
        description: 'Requires a role that reads every unit of a condominium, in any condominium of the tenant. Without it the answer is 403.',
        tags: ['Expense categories'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of expense categories',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ExpenseCategory')),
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
                description: 'page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/billing/expense-categories',
        summary: 'Create an expense category',
        description: 'Requires the role of manager of the tenant, or of administrator or accountant of a whole condominium, in any of them: a role limited to one internal area does not create. Without it the answer is 403.',
        tags: ['Expense categories'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            allOf: [new OA\Schema(ref: '#/components/schemas/ExpenseCategoryInput')],
        )),
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new expense category',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExpenseCategory'),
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
                description: 'A field is not valid, or another expense category of the tenant has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/expense-categories/{expense_category}',
        summary: 'An expense category',
        description: 'Requires a role that reads every unit of a condominium, in any condominium of the tenant. Without it the answer is 403.',
        tags: ['Expense categories'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/ExpenseCategory'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The expense category',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExpenseCategory'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such expense category',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/billing/expense-categories/{expense_category}',
        summary: 'Change the fields of an expense category that the request brings',
        description: 'Requires the role of manager of the tenant, because the change affects every condominium. Without it the answer is 403.',
        tags: ['Expense categories'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/ExpenseCategory'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ExpenseCategoryInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The expense category, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExpenseCategory'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such expense category',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another expense category of the tenant has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/billing/expense-categories/{expense_category}',
        summary: 'Change the fields of an expense category that the request brings',
        description: 'Requires the role of manager of the tenant, because the change affects every condominium. Without it the answer is 403.',
        tags: ['Expense categories'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/ExpenseCategory'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ExpenseCategoryInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The expense category, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/ExpenseCategory'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such expense category',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another expense category of the tenant has the name',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/billing/expense-categories/{expense_category}',
        summary: 'Delete an expense category that is not in use',
        description: 'Requires the role of manager of the tenant, because the change affects every condominium. Without it the answer is 403.',
        tags: ['Expense categories'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/ExpenseCategory'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The expense category is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant does not exist, or it has no such expense category',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'An expense, a budget or a statement uses the expense category: it can only be deactivated',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
