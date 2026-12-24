<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class HealthController extends Controller
{
    /**
     * Say that the application answers requests. It reads no dependency, like the database.
     */
    #[OA\Get(
        path: '/api/health',
        summary: 'Whether the application answers requests',
        tags: ['Health'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The application answers requests',
                content: new OA\JsonContent(
                    required: ['status'],
                    properties: [
                        new OA\Property(property: 'status', type: 'string', example: 'ok'),
                    ],
                ),
            ),
        ],
    )]
    public function __invoke(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }
}
