<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of subscriptions
     */
    public function index(Request $request): JsonResponse
    {
        $query = Subscription::with('user');

        // Apply filters
        if ($request->has('user_id')) {
            $query->where('user_id', $request->get('user_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->has('type')) {
            $query->where('type', $request->get('type'));
        }

        $subscriptions = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $subscriptions
        ]);
    }

    /**
     * Store a newly created subscription
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'type' => 'required|in:monthly,quarterly,yearly,day_pass',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'amount' => 'required|numeric|min:0',
            'auto_renew' => 'boolean',
            'status' => 'in:active,inactive,expired,cancelled'
        ]);

        $subscription = Subscription::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Subscription created successfully',
            'data' => $subscription->load('user')
        ], 201);
    }

    /**
     * Display the specified subscription
     */
    public function show(Subscription $subscription): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $subscription->load('user')
        ]);
    }

    /**
     * Update the specified subscription
     */
    public function update(Request $request, Subscription $subscription): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'sometimes|required|in:monthly,quarterly,yearly,day_pass',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after:start_date',
            'amount' => 'sometimes|required|numeric|min:0',
            'auto_renew' => 'sometimes|boolean',
            'status' => 'sometimes|in:active,inactive,expired,cancelled'
        ]);

        $subscription->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Subscription updated successfully',
            'data' => $subscription->load('user')
        ]);
    }

    /**
     * Remove the specified subscription
     */
    public function destroy(Subscription $subscription): JsonResponse
    {
        $subscription->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled successfully'
        ]);
    }

    /**
     * Extend subscription end date
     */
    public function extend(Request $request, Subscription $subscription): JsonResponse
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:1',
            'reason' => 'nullable|string'
        ]);

        $newEndDate = Carbon::parse($subscription->end_date)->addDays($validated['days']);
        
        $subscription->update([
            'end_date' => $newEndDate,
            'status' => 'active'
        ]);

        return response()->json([
            'success' => true,
            'message' => "Subscription extended by {$validated['days']} days",
            'data' => $subscription->load('user')
        ]);
    }

    /**
     * Cancel subscription
     */
    public function cancel(Request $request, Subscription $subscription): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string',
            'immediate' => 'boolean'
        ]);

        if ($validated['immediate'] ?? false) {
            $subscription->update([
                'status' => 'cancelled',
                'end_date' => now()
            ]);
        } else {
            $subscription->update(['status' => 'cancelled']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled successfully',
            'data' => $subscription->load('user')
        ]);
    }
}