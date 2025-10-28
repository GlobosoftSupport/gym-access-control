<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SkipCashService
{
    protected $baseUrl;
    protected $apiKey;
    protected $merchantId;
    protected $secretKey;

    public function __construct()
    {
        $this->baseUrl = config('services.skipcash.base_url', 'https://api.skipcash.com');
        $this->apiKey = config('services.skipcash.api_key');
        $this->merchantId = config('services.skipcash.merchant_id');
        $this->secretKey = config('services.skipcash.secret_key');
    }

    /**
     * Initiate a payment with SkipCash.
     */
    public function initiatePayment(array $paymentData): array
    {
        try {
            // Create local payment record first
            $payment = Payment::create([
                'user_id' => $paymentData['user_id'],
                'subscription_id' => $paymentData['subscription_id'] ?? null,
                'amount' => $paymentData['amount'],
                'currency' => $paymentData['currency'] ?? 'USD',
                'type' => $paymentData['type'],
                'status' => 'pending',
                'payment_method' => 'skipcash',
                'description' => $paymentData['description'],
                'skipcash_transaction_id' => 'TEMP_' . time() . '_' . $paymentData['user_id'],
            ]);

            // TODO: Replace with actual SkipCash API integration
            // This is a placeholder implementation
            $mockResponse = [
                'success' => true,
                'transaction_id' => 'SC_' . time() . '_' . $payment->id,
                'payment_url' => url('/payment/skipcash/' . $payment->id),
                'amount' => $paymentData['amount'],
                'currency' => $paymentData['currency'] ?? 'USD',
                'status' => 'pending',
                'expires_at' => now()->addHours(24)->toISOString(),
            ];

            // Update payment with actual transaction ID
            $payment->update([
                'skipcash_transaction_id' => $mockResponse['transaction_id'],
                'skipcash_response' => $mockResponse,
            ]);

            Log::info('SkipCash payment initiated', [
                'payment_id' => $payment->id,
                'transaction_id' => $mockResponse['transaction_id'],
                'amount' => $paymentData['amount']
            ]);

            return [
                'success' => true,
                'payment_id' => $payment->id,
                'transaction_id' => $mockResponse['transaction_id'],
                'payment_url' => $mockResponse['payment_url'],
                'amount' => $paymentData['amount'],
                'currency' => $paymentData['currency'] ?? 'USD',
                'expires_at' => $mockResponse['expires_at'],
            ];

        } catch (\Exception $e) {
            Log::error('SkipCash payment initiation failed: ' . $e->getMessage(), [
                'payment_data' => $paymentData,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Process payment webhook from SkipCash.
     */
    public function processWebhook(array $webhookData): array
    {
        try {
            // Verify webhook signature
            if (!$this->verifyWebhookSignature($webhookData)) {
                throw new \Exception('Invalid webhook signature');
            }

            $transactionId = $webhookData['transaction_id'];
            $status = $webhookData['status'];
            
            // Find the payment record
            $payment = Payment::where('skipcash_transaction_id', $transactionId)->first();
            
            if (!$payment) {
                throw new \Exception('Payment not found for transaction: ' . $transactionId);
            }

            // Update payment status based on webhook
            switch ($status) {
                case 'completed':
                case 'success':
                    $payment->markAsCompleted();
                    $this->handleSuccessfulPayment($payment);
                    break;
                    
                case 'failed':
                case 'declined':
                    $payment->markAsFailed($webhookData['failure_reason'] ?? 'Payment declined');
                    break;
                    
                case 'cancelled':
                    $payment->update(['status' => 'cancelled']);
                    break;
                    
                default:
                    $payment->update(['status' => $status]);
            }

            // Store the webhook response
            $payment->update([
                'skipcash_response' => array_merge(
                    $payment->skipcash_response ?? [],
                    ['webhook' => $webhookData]
                )
            ]);

            Log::info('SkipCash webhook processed', [
                'payment_id' => $payment->id,
                'transaction_id' => $transactionId,
                'status' => $status
            ]);

            return [
                'success' => true,
                'payment_id' => $payment->id,
                'status' => $payment->status
            ];

        } catch (\Exception $e) {
            Log::error('SkipCash webhook processing failed: ' . $e->getMessage(), [
                'webhook_data' => $webhookData,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Handle successful payment completion.
     */
    protected function handleSuccessfulPayment(Payment $payment): void
    {
        try {
            $user = $payment->user;
            
            // If this is a subscription payment, create or extend subscription
            if ($payment->type === 'subscription') {
                $mindBodyService = app(MindBodyService::class);
                
                // Create subscription in MindBody and locally
                $subscriptionResult = $mindBodyService->createSubscription($user, [
                    'membership_type' => 'monthly',
                    'amount' => $payment->amount,
                    'payment_method' => 'skipcash',
                    'payment_id' => $payment->id,
                ]);
                
                if ($subscriptionResult['success']) {
                    $payment->update([
                        'subscription_id' => $subscriptionResult['subscription']->id,
                        'mindbody_response' => $subscriptionResult['mindbody_response'],
                    ]);
                }
            }
            
            // Update any pending access logs
            $user->accessLogs()
                ->where('payment_status', 'pending')
                ->where('skipcash_transaction_id', $payment->skipcash_transaction_id)
                ->update(['payment_status' => 'completed']);

            Log::info('Successful payment processed', [
                'payment_id' => $payment->id,
                'user_id' => $user->id,
                'type' => $payment->type
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling successful payment: ' . $e->getMessage(), [
                'payment_id' => $payment->id,
                'exception' => $e
            ]);
        }
    }

    /**
     * Verify SkipCash webhook signature.
     */
    protected function verifyWebhookSignature(array $webhookData): bool
    {
        // TODO: Implement actual signature verification based on SkipCash documentation
        // This is a placeholder implementation
        
        $providedSignature = $webhookData['signature'] ?? '';
        $calculatedSignature = hash_hmac('sha256', json_encode($webhookData), $this->secretKey);
        
        return hash_equals($calculatedSignature, $providedSignature);
    }

    /**
     * Get payment status from SkipCash.
     */
    public function getPaymentStatus(string $transactionId): array
    {
        try {
            // TODO: Implement actual SkipCash API call
            // This is a placeholder implementation
            
            $payment = Payment::where('skipcash_transaction_id', $transactionId)->first();
            
            if (!$payment) {
                return [
                    'success' => false,
                    'error' => 'Payment not found'
                ];
            }

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'status' => $payment->status,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'created_at' => $payment->created_at->toISOString(),
                'paid_at' => $payment->paid_at?->toISOString(),
            ];

        } catch (\Exception $e) {
            Log::error('SkipCash status check failed: ' . $e->getMessage(), [
                'transaction_id' => $transactionId,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Refund a payment.
     */
    public function refundPayment(Payment $payment, float $amount = null): array
    {
        try {
            $refundAmount = $amount ?? $payment->amount;
            
            // TODO: Implement actual SkipCash refund API call
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'refund_id' => 'REF_' . time() . '_' . $payment->id,
                'amount' => $refundAmount,
                'status' => 'completed',
                'refunded_at' => now()->toISOString(),
            ];

            $payment->update([
                'status' => 'refunded',
                'refund_amount' => $refundAmount,
                'refunded_at' => now(),
                'skipcash_response' => array_merge(
                    $payment->skipcash_response ?? [],
                    ['refund' => $mockResponse]
                )
            ]);

            Log::info('SkipCash refund processed', [
                'payment_id' => $payment->id,
                'refund_amount' => $refundAmount,
                'refund_id' => $mockResponse['refund_id']
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('SkipCash refund failed: ' . $e->getMessage(), [
                'payment_id' => $payment->id,
                'refund_amount' => $amount,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Cancel a pending payment.
     */
    public function cancelPayment(Payment $payment): array
    {
        try {
            // TODO: Implement actual SkipCash cancellation API call
            // This is a placeholder implementation
            
            $payment->update(['status' => 'cancelled']);

            Log::info('SkipCash payment cancelled', [
                'payment_id' => $payment->id,
                'transaction_id' => $payment->skipcash_transaction_id
            ]);

            return [
                'success' => true,
                'payment_id' => $payment->id,
                'status' => 'cancelled'
            ];

        } catch (\Exception $e) {
            Log::error('SkipCash cancellation failed: ' . $e->getMessage(), [
                'payment_id' => $payment->id,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Create a SkipCash payment link.
     */
    public function createPaymentLink(array $paymentData): string
    {
        try {
            // TODO: Replace with actual SkipCash API call
            // For now, return a mock payment URL
            
            $amount = $paymentData['amount'];
            $currency = $paymentData['currency'] ?? 'USD';
            $description = $paymentData['description'] ?? 'Gym Membership Payment';
            $referenceId = $paymentData['reference_id'] ?? uniqid();
            
            // Mock SkipCash payment link generation
            $paymentParams = http_build_query([
                'amount' => $amount,
                'currency' => $currency,
                'description' => $description,
                'ref' => $referenceId,
                'merchant_id' => $this->merchantId,
                'customer_email' => $paymentData['customer_email'] ?? '',
                'customer_name' => $paymentData['customer_name'] ?? '',
                'success_url' => $paymentData['success_url'] ?? url('/payment/success'),
                'cancel_url' => $paymentData['cancel_url'] ?? url('/payment/cancel')
            ]);
            
            // In production, this would be the actual SkipCash payment URL
            $paymentUrl = "https://checkout.skipcash.com/pay?" . $paymentParams;
            
            Log::info('SkipCash payment link created', [
                'amount' => $amount,
                'reference_id' => $referenceId,
                'url' => $paymentUrl
            ]);
            
            return $paymentUrl;
            
        } catch (\Exception $e) {
            Log::error('Failed to create SkipCash payment link: ' . $e->getMessage(), [
                'payment_data' => $paymentData,
                'exception' => $e
            ]);
            
            // Return fallback URL
            return url('/payment/manual-payment');
        }
    }
}