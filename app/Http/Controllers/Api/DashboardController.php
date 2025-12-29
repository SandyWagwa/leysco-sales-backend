<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LeysDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected LeysDashboardService $dashboardService)
    {
        $this->middleware('auth:sanctum');
    }

    public function summary(Request $request): JsonResponse
    {
        $filters = $request->only(['period']);
        $data = $this->dashboardService->getSummary($filters);

        return response()->json([
            'success' => true,
            'message' => 'Dashboard summary retrieved successfully',
            'data' => $data,
        ], 200);
    }

    public function salesPerformance(Request $request): JsonResponse
    {
        $filters = $request->only(['period']);
        $data = $this->dashboardService->getSalesPerformance($filters);

        return response()->json([
            'success' => true,
            'message' => 'Sales performance data retrieved successfully',
            'data' => $data,
        ], 200);
    }

    public function inventoryStatus(): JsonResponse
    {
        $data = $this->dashboardService->getInventoryStatus();

        return response()->json([
            'success' => true,
            'message' => 'Inventory status retrieved successfully',
            'data' => $data,
        ], 200);
    }

    public function topProducts(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 5);
        $data = $this->dashboardService->getTopProducts($limit);

        return response()->json([
            'success' => true,
            'message' => 'Top products retrieved successfully',
            'data' => $data,
        ], 200);
    }
}

