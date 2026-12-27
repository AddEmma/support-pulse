<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\MetricsService;
use Illuminate\Http\JsonResponse;

class MetricsApiController extends Controller
{
    public function index(MetricsService $metricsService): JsonResponse
    {
        return response()->json([
            'data' => $metricsService->summary(),
        ]);
    }
}
