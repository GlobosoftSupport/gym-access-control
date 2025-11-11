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
            
            Log::info('Processing successful SkipCash payment', [
                'payment_id' => $payment->id,
                'user_id' => $user->id,
                'amount' => $payment->amount,
                'type' => $payment->type
            ]);

            // Initialize MindBody service
            $mindBodyService = app(MindBodyService::class);
            
            // Sync payment to MindBody if user has MindBody ID
            if ($user->mindbody_id) {
                $this->syncPaymentToMindBody($payment, $user, $mindBodyService);
            } else {
                Log::warning('User has no MindBody ID, skipping MindBody sync', [
                    'user_id' => $user->id,
                    'payment_id' => $payment->id
                ]);
            }
            
            // Handle different payment types
            switch ($payment->type) {
                case 'subscription':
                case 'subscription_renewal':
                    $this->handleSubscriptionPayment($payment, $user, $mindBodyService);
                    break;
                    
                case 'membership':
                    $this->handleMembershipPayment($payment, $user, $mindBodyService);
                    break;
                    
                case 'day_pass':
                case 'single_visit':
                    $this->handleDayPassPayment($payment, $user, $mindBodyService);
                    break;
                    
                default:
                    $this->handleGeneralPayment($payment, $user, $mindBodyService);
            }
            
            // Update any pending access logs
            $user->accessLogs()
                ->where('payment_status', 'pending')
                ->where('skipcash_transaction_id', $payment->skipcash_transaction_id)
                ->update(['payment_status' => 'completed']);

            // Send confirmation email/SMS if configured
            $this->sendPaymentConfirmation($payment, $user);

            Log::info('Successful payment processed completely', [
                'payment_id' => $payment->id,
                'user_id' => $user->id,
                'mindbody_synced' => $user->mindbody_id ? true : false
            ]);

        } catch (\Exception $e) {
            Log::error('Error processing successful payment', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Sync payment to MindBody system
     */
    private function syncPaymentToMindBody(Payment $payment, User $user, MindBodyService $mindBodyService): void
    {
        try {
            $paymentData = [
                'client_id' => $user->mindbody_id,
                'amount' => $payment->amount,
                'payment_method' => 'skipcash',
                'transaction_id' => $payment->skipcash_transaction_id,
                'description' => $payment->description,
                'service_id' => $this->getMindBodyServiceId($payment->type),
                'payment_date' => $payment->created_at->toISOString()
            ];

            Log::info('Syncing payment to MindBody', [
                'payment_id' => $payment->id,
                'mindbody_client_id' => $user->mindbody_id,
                'amount' => $payment->amount
            ]);

            $mindBodyResult = $mindBodyService->recordPayment($paymentData);
            
            if ($mindBodyResult['success']) {
                $payment->update([
                    'mindbody_sale_id' => $mindBodyResult['mindbody_sale_id'],
                    'mindbody_receipt_id' => $mindBodyResult['mindbody_receipt_id'],
                    'mindbody_synced' => true,
                    'mindbody_synced_at' => now(),
                    'mindbody_response' => $mindBodyResult
                ]);

                Log::info('Payment synced to MindBody successfully', [
                    'payment_id' => $payment->id,
                    'mindbody_sale_id' => $mindBodyResult['mindbody_sale_id']
                ]);
            } else {
                Log::error('Failed to sync payment to MindBody', [
                    'payment_id' => $payment->id,
                    'error' => $mindBodyResult['error'] ?? 'Unknown error'
                ]);

                $payment->update([
                    'mindbody_synced' => false,
                    'mindbody_error' => $mindBodyResult['error'] ?? 'Sync failed',
                    'mindbody_response' => $mindBodyResult
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Exception during MindBody payment sync', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);

            $payment->update([
                'mindbody_synced' => false,
                'mindbody_error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle subscription payment
     */
    private function handleSubscriptionPayment(Payment $payment, User $user, MindBodyService $mindBodyService): void
    {
        try {
            // Determine subscription plan based on payment amount
            $planConfig = $this->getSubscriptionPlan($payment->amount);
            
            if ($user->mindbody_id) {
                // Purchase subscription in MindBody
                $subscriptionData = [
                    'contract_id' => $planConfig['mindbody_contract_id'],
                    'amount' => $payment->amount,
                    'payment_method' => 'skipcash',
                    'transaction_id' => $payment->skipcash_transaction_id,
                    'start_date' => now()->toISOString(),
                    'plan_name' => $planConfig['name']
                ];

                $mindBodyResult = $mindBodyService->purchaseSubscription($user->mindbody_id, $subscriptionData);
                
                if ($mindBodyResult['success']) {
                    Log::info('Subscription purchased in MindBody', [
                        'payment_id' => $payment->id,
                        'contract_id' => $mindBodyResult['contract_id']
                    ]);
                }
            }

            // Create or update local subscription
            $subscription = $user->subscriptions()->updateOrCreate(
                ['status' => 'active'],
                [
                    'plan_name' => $planConfig['name'],
                    'membership_type' => $planConfig['type'],
                    'amount' => $payment->amount,
                    'status' => 'active',
                    'start_date' => now(),
                    'end_date' => now()->add($planConfig['duration']),
                    'auto_renew' => $planConfig['auto_renew'] ?? false,
                    'payment_method' => 'skipcash',
                    'external_id' => $mindBodyResult['contract_id'] ?? null
                ]
            );

            $payment->update(['subscription_id' => $subscription->id]);

            Log::info('Local subscription created/updated', [
                'payment_id' => $payment->id,
                'subscription_id' => $subscription->id,
                'plan' => $planConfig['name']
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling subscription payment', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle membership payment
     */
    private function handleMembershipPayment(Payment $payment, User $user, MindBodyService $mindBodyService): void
    {
        try {
            // Update user membership status
            $user->update([
                'membership_type' => $this->getMembershipType($payment->amount),
                'status' => 'active',
                'is_active' => true
            ]);

            // Add payment to client account in MindBody
            if ($user->mindbody_id) {
                $mindBodyService->addClientPayment($user->mindbody_id, [
                    'amount' => $payment->amount,
                    'payment_method' => 'skipcash',
                    'transaction_id' => $payment->skipcash_transaction_id,
                    'description' => $payment->description
                ]);
            }

            Log::info('Membership payment processed', [
                'payment_id' => $payment->id,
                'membership_type' => $user->membership_type
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling membership payment', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle day pass payment
     */
    private function handleDayPassPayment(Payment $payment, User $user, MindBodyService $mindBodyService): void
    {
        try {
            // Create a temporary day pass subscription
            $subscription = $user->subscriptions()->create([
                'plan_name' => 'Day Pass',
                'membership_type' => 'day_pass',
                'amount' => $payment->amount,
                'status' => 'active',
                'start_date' => now(),
                'end_date' => now()->addDay(),
                'auto_renew' => false,
                'payment_method' => 'skipcash'
            ]);

            $payment->update(['subscription_id' => $subscription->id]);

            Log::info('Day pass created', [
                'payment_id' => $payment->id,
                'subscription_id' => $subscription->id
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling day pass payment', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle general payment
     */
    private function handleGeneralPayment(Payment $payment, User $user, MindBodyService $mindBodyService): void
    {
        try {
            // Add payment to client account balance in MindBody
            if ($user->mindbody_id) {
                $mindBodyService->addClientPayment($user->mindbody_id, [
                    'amount' => $payment->amount,
                    'payment_method' => 'skipcash',
                    'transaction_id' => $payment->skipcash_transaction_id,
                    'description' => $payment->description
                ]);
            }

            Log::info('General payment processed', [
                'payment_id' => $payment->id,
                'type' => $payment->type
            ]);

        } catch (\Exception $e) {
            Log::error('Error handling general payment', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get subscription plan configuration based on amount
     */
    private function getSubscriptionPlan(float $amount): array
    {
        $plans = [
            29.99 => [
                'name' => 'Basic Monthly',
                'type' => 'basic',
                'duration' => '1 month',
                'mindbody_contract_id' => 'BASIC_MONTHLY',
                'auto_renew' => true
            ],
            49.99 => [
                'name' => 'Premium Monthly',
                'type' => 'premium',
                'duration' => '1 month',
                'mindbody_contract_id' => 'PREMIUM_MONTHLY',
                'auto_renew' => true
            ],
            79.99 => [
                'name' => 'VIP Monthly',
                'type' => 'vip',
                'duration' => '1 month',
                'mindbody_contract_id' => 'VIP_MONTHLY',
                'auto_renew' => true
            ],
            299.99 => [
                'name' => 'Basic Annual',
                'type' => 'basic',
                'duration' => '1 year',
                'mindbody_contract_id' => 'BASIC_ANNUAL',
                'auto_renew' => false
            ]
        ];

        return $plans[$amount] ?? [
            'name' => 'Custom Plan',
            'type' => 'basic',
            'duration' => '1 month',
            'mindbody_contract_id' => 'CUSTOM_PLAN',
            'auto_renew' => false
        ];
    }

    /**
     * Get MindBody service ID based on payment type
     */
    private function getMindBodyServiceId(string $paymentType): ?string
    {
        $serviceMap = [
            'subscription' => 'MEMBERSHIP_SERVICE',
            'subscription_renewal' => 'MEMBERSHIP_RENEWAL',
            'membership' => 'MEMBERSHIP_FEE',
            'day_pass' => 'DAY_PASS_SERVICE',
            'single_visit' => 'SINGLE_VISIT'
        ];

        return $serviceMap[$paymentType] ?? null;
    }

    /**
     * Get membership type based on payment amount
     */
    private function getMembershipType(float $amount): string
    {
        if ($amount >= 79.99) return 'vip';
        if ($amount >= 49.99) return 'premium';
        return 'basic';
    }

    /**
     * Send payment confirmation
     */
    private function sendPaymentConfirmation(Payment $payment, User $user): void
    {
        try {
            // TODO: Implement email/SMS confirmation
            Log::info('Payment confirmation sent', [
                'payment_id' => $payment->id,
                'user_id' => $user->id,
                'email' => $user->email
            ]);
        } catch (\Exception $e) {
            Log::error('Error sending payment confirmation', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage()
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

        // Exclude the signature field when calculating expected signature
        $dataToSign = $webhookData;
        if (isset($dataToSign['signature'])) {
            unset($dataToSign['signature']);
        }

        $calculatedSignature = hash_hmac('sha256', json_encode($dataToSign), $this->secretKey);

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