<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    /**
     * Get dashboard data
     */
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_members' => 150,
                'active_subscriptions' => 120,
                'today_checkins' => 45,
                'monthly_revenue' => 12500.00
            ]
        ]);
    }

    /**
     * Get access summary
     */
    public function accessSummary(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_access_today' => 45,
                'peak_hour' => '18:00',
                'most_active_device' => 'Main Entrance'
            ]
        ]);
    }

    /**
     * Get revenue report
     */
    public function revenue(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'monthly_revenue' => 12500.00,
                'yearly_revenue' => 150000.00,
                'growth_rate' => 15.5
            ]
        ]);
    }

    /**
     * Get user activity report
     */
    public function userActivity(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'most_active_users' => [],
                'avg_visits_per_week' => 3.2
            ]
        ]);
    }

    /**
     * Get device status report
     */
    public function deviceStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'online_devices' => 5,
                'offline_devices' => 0,
                'devices_needing_maintenance' => 1
            ]
        ]);
    }
}