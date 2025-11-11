<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Services\SkipCashService;
use App\Services\MindBodyService;
use App\Models\Payment;
use App\Models\User;

class SyncMindBodyToSkipCash
{
    /**
     * Handle an incoming request from MindBody that requests a payment.
     *
     * Expected payload (examples):
     * - client_id (MindBody client id)
     * - amount
     * - currency (optional)
     * - description (optional)
     * - type (optional) e.g. subscription, membership
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            $start = microtime(true);
            $payload = $request->all();
            Log::info('MindBody -> SkipCash middleware triggered', ['payload' => $payload]);

            $clientId = $request->input('client_id') ?? $request->input('ClientId') ?? null;
            $amount = $request->input('amount') ?? $request->input('Amount') ?? null;
            $currency = $request->input('currency') ?? 'USD';
            $description = $request->input('description') ?? 'Payment requested via MindBody';
            $type = $request->input('type') ?? 'subscription';

            if (!$clientId || !$amount) {
                Log::warning('MindBody payment-request missing required fields', ['client_id' => $clientId, 'amount' => $amount]);
                return response()->json([
                    'success' => false,
                    'error' => 'Missing required fields: client_id and amount are required.'
                ], 422);
            }

            // Attempt to find the local user by MindBody client id
            $user = User::where('mindbody_id', $clientId)->first();

            // Prepare data for SkipCash
            $skipData = [
                'user_id' => $user?->id,
                'amount' => (float) $amount,
                'currency' => $currency,
                'type' => $type,
                'description' => $description,
            ];

            $skipService = app(SkipCashService::class);

            Log::info('Initiating SkipCash payment', [
                'user_id' => $skipData['user_id'] ?? null,
                'amount' => $skipData['amount'],
                'currency' => $skipData['currency'],
                'type' => $skipData['type']
            ]);

            // Initiate a SkipCash payment (this will create a local Payment record)
            $skipResp = $skipService->initiatePayment($skipData);

            // Log the raw SkipCash response for debugging/audit
            Log::info('SkipCash initiation response', ['skip_response' => $skipResp]);

            if (empty($skipResp) || ($skipResp['success'] ?? false) === false) {
                Log::error('Failed to initiate SkipCash payment', ['response' => $skipResp, 'skip_data' => $skipData]);

                return response()->json([
                    'success' => false,
                    'error' => 'Failed to create SkipCash payment',
                    'skipcash' => $skipResp
                ], 500);
            }

            // Call MindBody to record the payment request / provisional payment metadata
            $mindBodyService = app(MindBodyService::class);

            $mindbodyPaymentPayload = [
                'client_id' => $clientId,
                'amount' => (float) $amount,
                'payment_method' => 'skipcash',
                'transaction_id' => $skipResp['transaction_id'] ?? ($skipResp['transactionId'] ?? null),
                'description' => $description . ' (SkipCash payment link)',
                'service_id' => $request->input('service_id') ?? null,
            ];

            try {
                Log::info('Recording provisional payment in MindBody', ['payload' => $mindbodyPaymentPayload]);
                $mindResp = $mindBodyService->recordPayment($mindbodyPaymentPayload);
                Log::info('MindBody recordPayment response', ['mindbody_response' => $mindResp]);
            } catch (\Exception $e) {
                Log::error('Exception while recording payment in MindBody', ['exception' => $e->getMessage(), 'payload' => $mindbodyPaymentPayload]);
                $mindResp = ['success' => false, 'error' => $e->getMessage()];
            }

            // If a local payment record was created, update it with the MindBody result
            if (!empty($skipResp['payment_id'])) {
                $payment = Payment::find($skipResp['payment_id']);
                if ($payment) {
                    $payment->update([
                        'mindbody_response' => $mindResp,
                        'mindbody_synced' => $mindResp['success'] ?? false,
                        'mindbody_sale_id' => $mindResp['mindbody_sale_id'] ?? null,
                        'mindbody_receipt_id' => $mindResp['mindbody_receipt_id'] ?? null,
                        'mindbody_error' => $mindResp['error'] ?? null,
                        'mindbody_synced_at' => ($mindResp['success'] ?? false) ? now() : null
                    ]);

                    Log::info('Updated local Payment with MindBody response', [
                        'payment_id' => $payment->id,
                        'mindbody_synced' => $payment->mindbody_synced ?? false,
                        'mindbody_sale_id' => $payment->mindbody_sale_id ?? null
                    ]);
                }
            }

            $duration = microtime(true) - $start;
            Log::info('MindBody payment request proxied to SkipCash', [
                'client_id' => $clientId,
                'skipcash' => $skipResp,
                'mindbody' => $mindResp,
                'duration_seconds' => round($duration, 3)
            ]);

            return response()->json([
                'success' => true,
                'skipcash' => $skipResp,
                'mindbody' => $mindResp
            ]);

        } catch (\Exception $e) {
            Log::error('SyncMindBodyToSkipCash middleware error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
