<?php

namespace App\Billing\Swagger;

use App\Billing\Models\Fund;
use App\Billing\Models\FundMovement;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Fund',
    description: 'Money of a condominium that is kept apart.',
    required: ['id', 'name', 'type', 'monthly_contribution', 'accounting_code', 'is_active', 'balance'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Fondo de reserva'),
        new OA\Property(property: 'type', type: 'string', enum: Fund::TYPES, example: Fund::TYPE_RESERVE),
        new OA\Property(property: 'monthly_contribution', type: 'string', nullable: true, example: '150000.00'),
        new OA\Property(property: 'accounting_code', type: 'string', nullable: true, example: '1.1.02'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'balance', description: 'The sum of its movements.', type: 'string', example: '600.00'),
    ],
)]
#[OA\Schema(
    schema: 'FundInput',
    description: 'The fields of a fund.',
    properties: [
        new OA\Property(
            property: 'name',
            description: 'No other fund of the site has it.',
            type: 'string',
            maxLength: 255,
            example: 'Fondo de reserva',
        ),
        new OA\Property(
            property: 'type',
            description: 'A site has one operating fund, which keeps its type.',
            type: 'string',
            enum: Fund::TYPES,
            example: Fund::TYPE_RESERVE,
        ),
        new OA\Property(
            property: 'monthly_contribution',
            description: 'What the units pay to the fund each month, shared among them. Not negative, with two decimals at most. A text or a number.',
            type: 'string',
            nullable: true,
            example: '150000.00',
        ),
        new OA\Property(
            property: 'accounting_code',
            description: 'Its code in the accounting system.',
            type: 'string',
            maxLength: 255,
            nullable: true,
            example: '1.1.02',
        ),
        new OA\Property(
            property: 'is_active',
            description: 'A new fund is active by default. The operating fund is always active.',
            type: 'boolean',
            example: true,
        ),
    ],
)]
#[OA\Schema(
    schema: 'FundMovement',
    description: 'Money that enters a fund or leaves it.',
    required: ['movement_no', 'type', 'amount', 'occurred_on', 'period_id', 'description'],
    properties: [
        new OA\Property(property: 'movement_no', description: 'Its number in the fund.', type: 'integer', example: 1),
        new OA\Property(property: 'type', type: 'string', enum: FundMovement::TYPES, example: FundMovement::TYPE_EXPENSE_PAYMENT),
        new OA\Property(
            property: 'amount',
            description: 'Positive when it enters the fund, negative when it leaves it.',
            type: 'string',
            example: '-200.00',
        ),
        new OA\Property(property: 'occurred_on', type: 'string', format: 'date', example: '2026-01-15'),
        new OA\Property(property: 'period_id', type: 'integer', example: 1),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Pago al proveedor'),
    ],
)]
final class FundEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds',
        description: 'Whoever reads every unit of the condominium reads its funds: the manager of the tenant, and its administrator, accountant, treasurer, committee and caretaker. Any other user gets a 403.',
        summary: 'The funds of the site with their balance, by name',
        security: [['oauth2' => []]],
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of funds',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Fund')),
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
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds',
        description: 'For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403.',
        summary: 'Create a fund',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name', 'type'],
            allOf: [new OA\Schema(ref: '#/components/schemas/FundInput')],
        )),
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new fund',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Fund'),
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
                description: 'A field is not valid, another fund of the site has the name, the site already has an operating fund, or a new operating fund is not active',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds/{fund}',
        description: 'Whoever reads every unit of the condominium reads its funds: the manager of the tenant, and its administrator, accountant, treasurer, committee and caretaker. Any other user gets a 403.',
        summary: 'A fund with its balance',
        security: [['oauth2' => []]],
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Fund'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The fund',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Fund'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such fund',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds/{fund}',
        description: 'For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403. The operating fund keeps its type and stays active.',
        summary: 'Change the fields of a fund that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/FundInput')),
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Fund'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The fund, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Fund'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such fund',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, another fund of the site has the name, the site already has an operating fund, or the change takes the type of the operating fund or deactivates it',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds/{fund}',
        description: 'For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403. The operating fund keeps its type and stays active.',
        summary: 'Change the fields of a fund that the request brings',
        security: [['oauth2' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/FundInput')),
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Fund'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The fund, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Fund'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such fund',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, another fund of the site has the name, the site already has an operating fund, or the change takes the type of the operating fund or deactivates it',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds/{fund}',
        description: 'For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403. The operating fund is never deleted.',
        summary: 'Delete a fund that is not in use',
        security: [['oauth2' => []]],
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Fund'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The fund is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such fund',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'It is the operating fund, or it has movements, expenses or other records: this one can only be deactivated',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/funds/{fund}/movements',
        description: 'Whoever reads every unit of the condominium reads its funds: the manager of the tenant, and its administrator, accountant, treasurer, committee and caretaker. Any other user gets a 403.',
        summary: 'The movements of a fund, by number',
        security: [['oauth2' => []]],
        tags: ['Funds'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Fund'),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of movements',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/FundMovement')),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such fund',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function movements(): void {}
}
