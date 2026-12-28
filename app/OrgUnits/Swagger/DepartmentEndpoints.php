<?php

namespace App\OrgUnits\Swagger;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Department',
    description: 'An internal area of a site, like finance, accounting or maintenance.',
    required: ['id', 'site_id', 'name', 'slug'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'site_id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Finance'),
        new OA\Property(property: 'slug', type: 'string', example: 'finance'),
    ],
)]
final class DepartmentEndpoints
{
    #[OA\Get(
        path: '/api/tenants/{tenant}/org-units/sites/{site}/departments',
        summary: 'The departments of the site, by name',
        tags: ['Departments'],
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
                description: 'A page of departments',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/PaginatedResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Department')),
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
                description: 'page or per_page is not valid',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function index(): void {}

    #[OA\Post(
        path: '/api/tenants/{tenant}/org-units/sites/{site}/departments',
        summary: 'Create a department',
        tags: ['Departments'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['name'],
            allOf: [new OA\Schema(ref: '#/components/schemas/OrgUnitInput')],
        )),
        responses: [
            new OA\Response(
                response: 201,
                description: 'The new department',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Department'),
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
                description: 'A field is not valid, or another department of the site has the slug',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function store(): void {}

    #[OA\Get(
        path: '/api/tenants/{tenant}/org-units/sites/{site}/departments/{department}',
        summary: 'A department',
        tags: ['Departments'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Department'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The department',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Department'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such department',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function show(): void {}

    #[OA\Put(
        path: '/api/tenants/{tenant}/org-units/sites/{site}/departments/{department}',
        summary: 'Change the fields of a department that the request brings',
        tags: ['Departments'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Department'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrgUnitInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The department, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Department'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such department',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another department of the site has the slug',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    #[OA\Patch(
        path: '/api/tenants/{tenant}/org-units/sites/{site}/departments/{department}',
        summary: 'Change the fields of a department that the request brings',
        tags: ['Departments'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Department'),
        ],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/OrgUnitInput')),
        responses: [
            new OA\Response(
                response: 200,
                description: 'The department, updated',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/ApiResponse'),
                    new OA\Schema(properties: [
                        new OA\Property(property: 'data', ref: '#/components/schemas/Department'),
                    ]),
                ]),
            ),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such department',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 422,
                description: 'A field is not valid, or another department of the site has the slug',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function update(): void {}

    #[OA\Delete(
        path: '/api/tenants/{tenant}/org-units/sites/{site}/departments/{department}',
        summary: 'Delete a department',
        tags: ['Departments'],
        security: [['oauth2' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Tenant'),
            new OA\Parameter(ref: '#/components/parameters/Site'),
            new OA\Parameter(ref: '#/components/parameters/Department'),
        ],
        responses: [
            new OA\Response(response: 204, description: 'The department is deleted'),
            new OA\Response(response: 401, ref: '#/components/responses/Unauthenticated'),
            new OA\Response(response: 403, ref: '#/components/responses/UserOfAnotherTenant'),
            new OA\Response(
                response: 404,
                description: 'The tenant or the site does not exist, or the site has no such department',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
            new OA\Response(
                response: 409,
                description: 'The department is in use: a role of the site names it',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse'),
            ),
        ],
    )]
    public function destroy(): void {}
}
