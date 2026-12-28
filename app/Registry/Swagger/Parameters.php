<?php

namespace App\Registry\Swagger;

use OpenApi\Attributes as OA;

/**
 * The parameters that the endpoints of the module share. They have a class of their own because
 * swagger-php takes a schema of the same class as the one of the parameter.
 */
#[OA\Parameter(
    parameter: 'Building',
    name: 'building',
    in: 'path',
    required: true,
    description: 'The id of the building',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'CommonArea',
    name: 'common_area',
    in: 'path',
    required: true,
    description: 'The id of the common area',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'Unit',
    name: 'unit',
    in: 'path',
    required: true,
    description: 'The id of the unit',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
final class Parameters {}
