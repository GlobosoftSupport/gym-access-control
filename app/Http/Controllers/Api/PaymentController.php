<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    /**
     * Display a listing of payments
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['user', 'subscription']);

        // Apply filters
        if ($request->has('user_id')) {
            $query->where('user_id', $request->get('user_id'));
        }

        if ($request->has('subscription_id')) {
            $query->where('subscription_id', $request->get('subscription_id'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->has('method')) {
            $query->where('payment_method', $request->get('method'));
        }

        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->get('from_date'));
        }

        if ($request->has('to_date')) {
            $query->whereDate('created_at', '<=', $request->get('to_date'));
        }

        $payments = $query->orderBy('created_at', 'desc')
                         ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    /**
     * Display the specified payment
     */
    public function show(Payment $payment): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $payment->load(['user', 'subscription'])
        ]);
    }

    /**
     * Refund the specified payment
     */
    public function refund(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string',
            'amount' => 'nullable|numeric|min:0|max:' . $payment->amount
        ]);

        if ($payment->status !== 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Only completed payments can be refunded'
            ], 400);
        }

        $refundAmount = $validated['amount'] ?? $payment->amount;

        // Update payment status
        $payment->update([
            'status' => 'refunded',
            'refund_reason' => $validated['reason'],
            'refund_amount' => $refundAmount,
            'refunded_at' => now()
        ]);

        // Here you would integrate with the actual payment processor
        // For now, we'll just mark it as refunded

        return response()->json([
            'success' => true,
            'message' => 'Payment refunded successfully',
            'data' => $payment->load(['user', 'subscription'])
        ]);
    }
}