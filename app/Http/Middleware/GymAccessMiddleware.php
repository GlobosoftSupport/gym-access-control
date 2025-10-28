<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use App\Models\User;
use App\Services\MindBodyService;
use App\Services\SkipCashService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class GymAccessMiddleware
{
    protected $mindBodyService;
    protected $skipCashService;

    public function __construct(MindBodyService $mindBodyService, SkipCashService $skipCashService)
    {
        $this->mindBodyService = $mindBodyService;
        $this->skipCashService = $skipCashService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Extract user identification from request
        $membershipId = $request->input('membership_id');
        $userId = $request->input('user_id');
        $accessType = $request->input('access_type', 'punch_in');
        $accessMethod = $request->input('access_method', 'openpath');
        $deviceId = $request->input('device_id');
        $location = $request->input('location', 'main_entrance');

        // Find user by membership ID or user ID
        $user = null;
        if ($userId) {
            $user = User::find($userId);
        } elseif ($membershipId) {
            $user = User::where('membership_id', $membershipId)->first();
        }

        // Initialize access log
        $accessLogData = [
            'user_id' => $user ? $user->id : null,
            'membership_id' => $membershipId,
            'access_type' => $accessType,
            'access_method' => $accessMethod,
            'device_id' => $deviceId,
            'location' => $location,
            'device_response' => $request->all(),
        ];

        try {
            // Check if user exists and is active
            if (!$user || $user->status !== 'active') {
                return $this->denyAccess($accessLogData, 'User not found or inactive');
            }

            // Check MindBody subscription status
            $subscriptionCheck = $this->mindBodyService->checkSubscription($user);
            $accessLogData['mindbody_check_result'] = $subscriptionCheck['status'];
            $accessLogData['subscription_valid'] = $subscriptionCheck['valid'];

            if ($subscriptionCheck['valid']) {
                // Grant access and log it
                return $this->grantAccess($accessLogData, $user);
            } else {
                // Check if user wants to pay for day pass or subscription
                if ($request->has('initiate_payment')) {
                    return $this->initiatePayment($accessLogData, $user, $subscriptionCheck);
                } else {
                    return $this->denyAccess($accessLogData, $subscriptionCheck['reason']);
                }
            }

        } catch (\Exception $e) {
            Log::error('Gym Access Middleware Error: ' . $e->getMessage(), [
                'user_id' => $user ? $user->id : null,
                'membership_id' => $membershipId,
                'exception' => $e
            ]);

            return $this->denyAccess($accessLogData, 'System error occurred');
        }
    }

    /**
     * Grant access to the user.
     */
    protected function grantAccess(array $accessLogData, User $user): Response
    {
        // Log the successful access
        $accessLog = AccessLog::create(array_merge($accessLogData, [
            'status' => 'granted',
            'reason' => 'Valid subscription'
        ]));

        // Update user's last access time
        $user->update(['last_access_at' => now()]);

        return response()->json([
            'status' => 'success',
            'access_granted' => true,
            'message' => 'Access granted',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'membership_id' => $user->membership_id,
            ],
            'access_log_id' => $accessLog->id,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Deny access to the user.
     */
    protected function denyAccess(array $accessLogData, string $reason): Response
    {
        // Log the denied access
        $accessLog = AccessLog::create(array_merge($accessLogData, [
            'status' => 'denied',
            'reason' => $reason
        ]));

        return response()->json([
            'status' => 'error',
            'access_granted' => false,
            'message' => 'Access denied',
            'reason' => $reason,
            'access_log_id' => $accessLog->id,
            'payment_required' => in_array($reason, ['Subscription expired', 'No active subscription']),
            'timestamp' => now()->toISOString()
        ], 403);
    }

    /**
     * Initiate payment process for subscription or day pass.
     */
    protected function initiatePayment(array $accessLogData, User $user, array $subscriptionCheck): Response
    {
        try {
            // Determine payment amount based on subscription status
            $amount = $subscriptionCheck['reason'] === 'Subscription expired' ? 
                config('gym.monthly_subscription_fee', 99.99) : 
                config('gym.day_pass_fee', 15.99);

            // Create payment request via SkipCash
            $paymentData = [
                'user_id' => $user->id,
                'amount' => $amount,
                'currency' => 'USD',
                'type' => $subscriptionCheck['reason'] === 'Subscription expired' ? 'subscription' : 'day_pass',
                'description' => $subscriptionCheck['reason'] === 'Subscription expired' ? 
                    'Monthly gym subscription' : 'Day pass access'
            ];

            $skipCashResponse = $this->skipCashService->initiatePayment($paymentData);

            // Log the access attempt with payment initiation
            $accessLog = AccessLog::create(array_merge($accessLogData, [
                'status' => 'denied',
                'reason' => 'Payment required',
                'payment_amount' => $amount,
                'payment_status' => 'pending',
                'skipcash_transaction_id' => $skipCashResponse['transaction_id'] ?? null
            ]));

            return response()->json([
                'status' => 'payment_required',
                'access_granted' => false,
                'message' => 'Payment required for access',
                'payment' => [
                    'amount' => $amount,
                    'currency' => 'USD',
                    'type' => $paymentData['type'],
                    'payment_url' => $skipCashResponse['payment_url'] ?? null,
                    'transaction_id' => $skipCashResponse['transaction_id'] ?? null
                ],
                'access_log_id' => $accessLog->id,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            Log::error('Payment initiation failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);

            return $this->denyAccess($accessLogData, 'Payment system unavailable');
        }
    }
}
