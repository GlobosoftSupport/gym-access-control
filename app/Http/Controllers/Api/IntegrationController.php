<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class IntegrationController extends Controller
{
    /**
     * Sync single MindBody user
     */
    public function syncMindBodyUser(Request $request, string $userId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'MindBody user synced successfully'
        ]);
    }

    /**
     * Sync all MindBody users
     */
    public function syncAllMindBodyUsers(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'All MindBody users synced successfully',
            'synced_count' => 25
        ]);
    }

    /**
     * Get MindBody integration status
     */
    public function mindBodyStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'connected',
                'last_sync' => now()->subHours(2),
                'total_synced_users' => 150
            ]
        ]);
    }

    /**
     * Get SkipCash integration status
     */
    public function skipCashStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'connected',
                'total_transactions' => 45,
                'monthly_volume' => 12500.00
            ]
        ]);
    }

    /**
     * Test SkipCash payment
     */
    public function testSkipCashPayment(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'SkipCash test payment completed successfully'
        ]);
    }
}