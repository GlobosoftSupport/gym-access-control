<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;

class AccessLogController extends Controller
{
    /**
     * Display a listing of access logs
     */
    public function index(Request $request): JsonResponse
    {
        $query = AccessLog::with('user');

        // Apply filters
        if ($request->has('user_id')) {
            $query->where('user_id', $request->get('user_id'));
        }

        if ($request->has('action')) {
            $query->where('action', $request->get('action'));
        }

        if ($request->has('device_type')) {
            $query->where('device_type', $request->get('device_type'));
        }

        if ($request->has('from_date')) {
            $query->whereDate('timestamp', '>=', $request->get('from_date'));
        }

        if ($request->has('to_date')) {
            $query->whereDate('timestamp', '<=', $request->get('to_date'));
        }

        $accessLogs = $query->orderBy('timestamp', 'desc')
                           ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $accessLogs
        ]);
    }

    /**
     * Display the specified access log
     */
    public function show(AccessLog $accessLog): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $accessLog->load('user')
        ]);
    }

    /**
     * Export access logs
     */
    public function export(Request $request, string $format): JsonResponse
    {
        $validated = $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'user_id' => 'nullable|exists:users,id'
        ]);

        $query = AccessLog::with('user');

        if (isset($validated['from_date'])) {
            $query->whereDate('timestamp', '>=', $validated['from_date']);
        }

        if (isset($validated['to_date'])) {
            $query->whereDate('timestamp', '<=', $validated['to_date']);
        }

        if (isset($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        $accessLogs = $query->orderBy('timestamp', 'desc')->get();

        if ($format === 'csv') {
            $filename = 'access_logs_' . now()->format('Y-m-d_H-i-s') . '.csv';
            
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\""
            ];

            $callback = function() use ($accessLogs) {
                $file = fopen('php://output', 'w');
                
                // Write CSV header
                fputcsv($file, [
                    'ID', 'User Name', 'Member ID', 'Action', 'Device Type', 
                    'Device ID', 'Timestamp', 'Success'
                ]);

                // Write data
                foreach ($accessLogs as $log) {
                    fputcsv($file, [
                        $log->id,
                        $log->user->name ?? 'N/A',
                        $log->user->member_id ?? 'N/A',
                        $log->action,
                        $log->device_type,
                        $log->device_id,
                        $log->timestamp->format('Y-m-d H:i:s'),
                        $log->success ? 'Yes' : 'No'
                    ]);
                }

                fclose($file);
            };

            return Response::stream($callback, 200, $headers);
        }

        return response()->json([
            'success' => true,
            'data' => $accessLogs,
            'total' => $accessLogs->count()
        ]);
    }
}