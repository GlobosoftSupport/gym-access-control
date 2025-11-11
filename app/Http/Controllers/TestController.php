<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TestController extends Controller
{
    /**
     * Show MindBody -> SkipCash test page
     */
    public function mindbodyForm()
    {
        return view('mindbody-test');
    }

    /**
     * Server-side: trigger a MindBody payment request then simulate SkipCash webhook.
     */
    public function sendMindbodyRequest(Request $request)
    {
        try {
            $appUrl = rtrim(config('app.url', request()->getSchemeAndHttpHost()), '/');

            // Dummy payload (could be made configurable via request)
            $payload = [
                'client_id' => $request->input('client_id', 'MB_001'),
                'amount' => (float) $request->input('amount', 49.99),
                'currency' => $request->input('currency', 'USD'),
                'description' => $request->input('description', 'Test payment from MindBody (via test page)'),
                'type' => $request->input('type', 'subscription')
            ];

            Log::info('TestController: sending MindBody payment-request', ['payload' => $payload]);

            // Call internal API endpoint that our middleware handles
            $mbResp = Http::withHeaders(['Accept' => 'application/json'])
                ->post($appUrl . '/api/v1/webhooks/mindbody/payment-request', $payload)
                ->json();

            Log::info('TestController: MindBody endpoint response', ['response' => $mbResp]);

            // If SkipCash transaction created, simulate SkipCash webhook to complete the flow
            $skipResp = null;
            $webhookResp = null;

            $transactionId = $mbResp['skipcash']['transaction_id'] ?? $mbResp['skipcash']['transactionId'] ?? null;
            if ($transactionId) {
                $skipResp = $mbResp['skipcash'];

                $webhookPayload = [
                    'transaction_id' => $transactionId,
                    'status' => 'completed',
                    'failure_reason' => null
                ];

                // Sign webhook using server secret
                $secret = config('services.skipcash.secret_key');
                $signature = $secret ? hash_hmac('sha256', json_encode($webhookPayload), $secret) : null;
                if ($signature) {
                    $webhookPayload['signature'] = $signature;
                }

                Log::info('TestController: posting simulated SkipCash webhook', ['payload' => $webhookPayload]);

                $webhookResp = Http::withHeaders(['Accept' => 'application/json'])
                    ->post($appUrl . '/api/v1/webhooks/skipcash', $webhookPayload)
                    ->json();

                Log::info('TestController: webhook endpoint response', ['response' => $webhookResp]);
            }

            return response()->json([
                'success' => true,
                'mindbody_response' => $mbResp,
                'skipcash_initiation' => $skipResp,
                'skipcash_webhook_response' => $webhookResp
            ]);

        } catch (\Exception $e) {
            Log::error('TestController: error running test flow: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
