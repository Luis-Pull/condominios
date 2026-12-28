<?php

namespace App\Billing\Swagger;

use App\Billing\Http\Requests\PeriodRequest;
use App\Billing\Models\Period;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Period',
    description: 'A month of a condominium, where its expenses are loaded.',
    required: ['id', 'year', 'month', 'starts_on', 'ends_on', 'due_on', 'status', 'issued_at', 'closed_at', 'approved_at', 'published_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'year', type: 'integer', example: 2026),
        new OA\Property(property: 'month', type: 'integer', maximum: 12, minimum: 1, example: 3),
        new OA\Property(property: 'starts_on', description: 'The first day of the month.', type: 'string', format: 'date', example: '2026-03-01'),
        new OA\Property(property: 'ends_on', description: 'The last day of the month.', type: 'string', format: 'date', example: '2026-03-31'),
        new OA\Property(property: 'due_on', description: 'The day when the statements are due.', type: 'string', format: 'date', example: '2026-04-10'),
        new OA\Property(property: 'status', type: 'string', enum: Period::STATUSES, example: Period::STATUS_OPEN),
        new OA\Property(property: 'issued_at', description: 'Null until it is issued.', type: 'string', format: 'date-time', example: null, nullable: true),
        new OA\Property(property: 'closed_at', description: 'Null until it is closed.', type: 'string', format: 'date-time', example: null, nullable: true),
        new OA\Property(property: 'approved_at', description: 'Null until its closing is approved.', type: 'string', format: 'date-time', example: null, nullable: true),
        new OA\Property(property: 'published_at', description: 'Null until its closing is published.', type: 'string', format: 'date-time', example: null, nullable: true),
    ],
)]
#[OA\Schema(
    schema: 'PeriodInput',
    description: 'The month to open.',
    required: ['year', 'month', 'due_on'],
    properties: [
        new OA\Property(property: 'year', type: 'integer', maximum: PeriodRequest::MAX_YEAR, minimum: PeriodRequest::MIN_YEAR, example: 2026),
        new OA\Property(
            property: 'month',
            description: 'Any month for the first period of the condominium. Then, the month after the last period.',
            type: 'integer',
            maximum: 12,
            minimum: 1,
            example: 3,
        ),
        new OA\Property(property: 'due_on', description: 'Not before the first day of the month.', type: 'string', format: 'date', example: '2026-04-10'),
    ],
)]
#[OA\Schema(
    schema: 'PeriodUpdate',
    description: 'The only field of a period that changes.',
    required: ['due_on'],
    properties: [
        new OA\Property(property: 'due_on', description: 'Not before the first day of the month.', type: 'string', format: 'date', example: '2026-04-15'),
    ],
)]
final class PeriodEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/periods',
        summary: 'The periods of the site, the latest first',
        description: 'Whoever reads every unit of the condominium reads them. Any other user of the tenant gets a 403.',
        tags: ['Periods'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(
                name: 'year',
                in: 'query',
                description: 'Only the periods of this year',
                schema: new OA\Schema(type: 'integer', maximum: PeriodRequest::MAX_YEAR, minimum: PeriodRequest::MIN_YEAR),
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                description: 'Only the periods with this status',
                schema: new OA\Schema(type: 'string', enum: Period::STATUSES),
            ),
            new OA\Parameter(ref: '#/components/parameters/Page'),
            new OA\Parameter(ref: '#/components/parameters/PerPage'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A page of periods',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Period')),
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
                description: 'year, status, page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/billing/sites/{site}/periods',
        summary: 'Open the next month of the site',
        description: 'For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403.',
        tags: ['Periods'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PeriodInput')),
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new period, open',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Period'),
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
                description: 'A field is not valid, the site already has the month, or it is not the month after the last period',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/billing/sites/{site}/periods/{period}',
        summary: 'A period',
        description: 'Whoever reads every unit of the condominium reads it. Any other user of the tenant gets a 403.',
        tags: ['Periods'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Period'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The period',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Period'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such period',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Patch(
        path: '/api/tenants/{tenant}/billing/sites/{site}/periods/{period}',
        summary: 'Change the due date of an open period',
        description: 'For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403.',
        tags: ['Periods'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Period'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PeriodUpdate')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The period, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Period'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such period',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'The period is not open',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'due_on is not valid, or it is before the first day of the month',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/billing/sites/{site}/periods/{period}',
        summary: 'Delete the latest period of the site, open and without expenses',
        description: 'Only the latest period is deleted, so the months of the site stay consecutive. For the manager of the tenant, and an administrator or an accountant of the whole condominium: a role limited to one internal area only reads. Any other user gets a 403.',
        tags: ['Periods'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Period'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The period is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/Forbidden'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such period',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'The period is not open, is not the latest one of the site, has expenses, also deleted ones, or is in use',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
