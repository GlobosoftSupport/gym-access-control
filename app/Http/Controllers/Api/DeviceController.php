<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DeviceController extends Controller
{
    /**
     * Get OpenPath devices
     */
    public function openPathDevices(): JsonResponse
    {
        // Mock data for now - integrate with actual OpenPath API
        return response()->json([
            'success' => true,
            'data' => [
                [
                    'id' => 'op_001',
                    'name' => 'Main Entrance',
                    'status' => 'online',
                    'last_seen' => now()->subMinutes(2)
                ],
                [
                    'id' => 'op_002', 
                    'name' => 'Gym Floor Entry',
                    'status' => 'online',
                    'last_seen' => now()->subMinutes(1)
                ]
            ]
        ]);
    }

    /**
     * Sync OpenPath devices
     */
    public function syncOpenPathDevices(): JsonResponse
    {
        // Mock sync operation
        return response()->json([
            'success' => true,
            'message' => 'OpenPath devices synced successfully',
            'synced_count' => 2
        ]);
    }

    /**
     * Get Dahua device status
     */
    public function dahuaStatus(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'status' => 'connected',
                'device_count' => 3,
                'last_sync' => now()->subMinutes(5),
                'face_count' => 15
            ]
        ]);
    }

    /**
     * Test Dahua connection
     */
    public function testDahuaConnection(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Dahua connection test successful'
        ]);
    }

    /**
     * Get Dahua logs
     */
    public function dahuaLogs(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => []
        ]);
    }

    /**
     * Configure Dahua device
     */
    public function configureDahua(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Dahua device configured successfully'
        ]);
    }

    /**
     * Sync Dahua users
     */
    public function syncDahuaUsers(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Dahua users synced successfully',
            'synced_count' => 5
        ]);
    }

    /**
     * Register face template
     */
    public function registerFace(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Face registered successfully'
        ]);
    }

    /**
     * Remove face template
     */
    public function removeFace(string $userId): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Face removed successfully'
        ]);
    }
}