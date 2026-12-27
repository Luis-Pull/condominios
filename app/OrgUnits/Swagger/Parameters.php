<?php

namespace App\OrgUnits\Swagger;

use OpenApi\Attributes as OA;

/**
 * The parameters that the endpoints of the module share. They have a class of their own because
 * swagger-php takes a schema of the same class as the one of the parameter.
 */
#[OA\Parameter(
    parameter: 'Site',
    name: 'site',
    in: 'path',
    required: true,
    description: 'The id of the site',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'Department',
    name: 'department',
    in: 'path',
    required: true,
    description: 'The id of the department',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'Page',
    name: 'page',
    in: 'query',
    description: 'The number of the page',
    schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 1000000, default: 1),
)]
#[OA\Parameter(
    parameter: 'PerPage',
    name: 'per_page',
    in: 'query',
    description: 'How many records a page has',
    schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 15),
)]
final class Parameters {}
