<?php

namespace App\Billing\Swagger;

use OpenApi\Attributes as OA;

/**
 * The parameters that the endpoints of the module share. They have a class of their own because
 * swagger-php takes a schema of the same class as the one of the parameter.
 */
#[OA\Parameter(
    parameter: 'Supplier',
    name: 'supplier',
    in: 'path',
    required: true,
    description: 'The id of the supplier',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'ExpenseCategory',
    name: 'expense_category',
    in: 'path',
    required: true,
    description: 'The id of the expense category',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'Fund',
    name: 'fund',
    in: 'path',
    required: true,
    description: 'The id of the fund',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'Period',
    name: 'period',
    in: 'path',
    required: true,
    description: 'The id of the period',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
#[OA\Parameter(
    parameter: 'Sector',
    name: 'sector',
    in: 'path',
    required: true,
    description: 'The id of the sector',
    schema: new OA\Schema(type: 'integer'),
    example: 1,
)]
final class Parameters {}
