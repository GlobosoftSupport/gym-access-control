<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\User;
use App\Services\MindBodyService;
use App\Services\OpenPathService;
use App\Services\SkipCashService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AccessController extends Controller
{
    protected $mindBodyService;
    protected $openPathService;
    protected $skipCashService;

    public function __construct(
        MindBodyService $mindBodyService,
        OpenPathService $openPathService,
        SkipCashService $skipCashService
    ) {
        $this->mindBodyService = $mindBodyService;
        $this->openPathService = $openPathService;
        $this->skipCashService = $skipCashService;
    }

    /**
     * Handle punch in/out requests.
     */
    public function punchInOut(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'membership_id' => 'required_without:user_id|string',
            'user_id' => 'required_without:membership_id|integer',
            'access_type' => 'required|in:punch_in,punch_out',
            'access_method' => 'required|in:openpath,face_recognition,manual',
            'device_id' => 'nullable|string',
            'location' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        // Find user
        $user = null;
        if ($request->has('user_id')) {
            $user = User::find($request->user_id);
        } elseif ($request->has('membership_id')) {
            $user = User::where('membership_id', $request->membership_id)->first();
        }

        if (!$user) {
            return $this->logAndResponse([
                'membership_id' => $request->membership_id,
                'access_type' => $request->access_type,
                'access_method' => $request->access_method,
                'device_id' => $request->device_id,
                'location' => $request->location,
                'status' => 'denied',
                'reason' => 'User not found',
            ], 'User not found', 404);
        }

        // Check if user is active
        if ($user->status !== 'active') {
            return $this->logAndResponse([
                'user_id' => $user->id,
                'membership_id' => $user->membership_id,
                'access_type' => $request->access_type,
                'access_method' => $request->access_method,
                'device_id' => $request->device_id,
                'location' => $request->location,
                'status' => 'denied',
                'reason' => 'User account inactive',
            ], 'User account inactive', 403);
        }

        // Check subscription status
        $subscriptionCheck = $this->mindBodyService->checkSubscription($user);

        if (!$subscriptionCheck['valid']) {
            $accessLogData = [
                'user_id' => $user->id,
                'membership_id' => $user->membership_id,
                'access_type' => $request->access_type,
                'access_method' => $request->access_method,
                'device_id' => $request->device_id,
                'location' => $request->location,
                'status' => 'denied',
                'reason' => $subscriptionCheck['reason'],
                'subscription_valid' => false,
                'mindbody_check_result' => $subscriptionCheck['status'],
            ];

            if ($request->has('initiate_payment') && $request->initiate_payment) {
                return $this->initiatePaymentProcess($accessLogData, $user, $subscriptionCheck);
            }

            return $this->logAndResponse($accessLogData, $subscriptionCheck['reason'], 403, [
                'payment_required' => true,
                'payment_options' => $this->getPaymentOptions($subscriptionCheck)
            ]);
        }

        // Grant access
        $accessLog = AccessLog::create([
            'user_id' => $user->id,
            'membership_id' => $user->membership_id,
            'access_type' => $request->access_type,
            'access_method' => $request->access_method,
            'device_id' => $request->device_id,
            'location' => $request->location,
            'status' => 'granted',
            'reason' => 'Valid subscription',
            'subscription_valid' => true,
            'mindbody_check_result' => $subscriptionCheck['status'],
        ]);

        // Update user's last access
        $user->update(['last_access_at' => now()]);

        // Trigger physical access if OpenPath
        if ($request->access_method === 'openpath') {
            $this->openPathService->grantAccess($user, $request->device_id);
        }

        return response()->json([
            'status' => 'success',
            'access_granted' => true,
            'message' => 'Access granted',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'membership_id' => $user->membership_id,
                'membership_type' => $user->subscription?->membership_type,
            ],
            'access_log_id' => $accessLog->id,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Check user access status.
     */
    public function checkAccess(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'membership_id' => 'required_without:user_id|string',
            'user_id' => 'required_without:membership_id|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        // Find user
        $user = null;
        if ($request->has('user_id')) {
            $user = User::find($request->user_id);
        } elseif ($request->has('membership_id')) {
            $user = User::where('membership_id', $request->membership_id)->first();
        }

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found',
                'access_granted' => false
            ], 404);
        }

        // Check subscription
        $subscriptionCheck = $this->mindBodyService->checkSubscription($user);

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'membership_id' => $user->membership_id,
                'status' => $user->status,
                'last_access_at' => $user->last_access_at?->toISOString(),
            ],
            'subscription' => [
                'valid' => $subscriptionCheck['valid'],
                'status' => $subscriptionCheck['status'],
                'reason' => $subscriptionCheck['reason'],
                'expires_at' => $subscriptionCheck['expires_at'],
                'membership_type' => $subscriptionCheck['subscription_type'] ?? null,
            ],
            'access_granted' => $subscriptionCheck['valid'] && $user->status === 'active',
            'payment_required' => !$subscriptionCheck['valid'],
        ]);
    }

    /**
     * Get user access history.
     */
    public function accessHistory(Request $request, $userId): JsonResponse
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found'
            ], 404);
        }

        $limit = $request->input('limit', 50);
        $page = $request->input('page', 1);

        $accessLogs = $user->accessLogs()
            ->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'membership_id' => $user->membership_id,
            ],
            'access_history' => $accessLogs->items(),
            'pagination' => [
                'total' => $accessLogs->total(),
                'per_page' => $accessLogs->perPage(),
                'current_page' => $accessLogs->currentPage(),
                'last_page' => $accessLogs->lastPage(),
            ]
        ]);
    }

    /**
     * Log access attempt and return response.
     */
    protected function logAndResponse(array $logData, string $message, int $statusCode = 200, array $additional = []): JsonResponse
    {
        $accessLog = AccessLog::create($logData);

        return response()->json(array_merge([
            'status' => $statusCode === 200 ? 'success' : 'error',
            'access_granted' => $logData['status'] === 'granted',
            'message' => $message,
            'access_log_id' => $accessLog->id,
            'timestamp' => now()->toISOString()
        ], $additional), $statusCode);
    }

    /**
     * Initiate payment process for subscription.
     */
    protected function initiatePaymentProcess(array $accessLogData, User $user, array $subscriptionCheck): JsonResponse
    {
        $paymentType = $subscriptionCheck['reason'] === 'Subscription expired' ? 'subscription' : 'day_pass';
        $amount = $paymentType === 'subscription' ? 
            config('gym.monthly_subscription_fee', 99.99) : 
            config('gym.day_pass_fee', 15.99);

        $paymentResult = $this->skipCashService->initiatePayment([
            'user_id' => $user->id,
            'amount' => $amount,
            'currency' => 'USD',
            'type' => $paymentType,
            'description' => $paymentType === 'subscription' ? 'Monthly gym subscription' : 'Day pass access'
        ]);

        if ($paymentResult['success']) {
            $accessLogData['payment_amount'] = $amount;
            $accessLogData['payment_status'] = 'pending';
            $accessLogData['skipcash_transaction_id'] = $paymentResult['transaction_id'];
        }

        return $this->logAndResponse($accessLogData, 'Payment required for access', 402, [
            'payment' => $paymentResult['success'] ? [
                'transaction_id' => $paymentResult['transaction_id'],
                'payment_url' => $paymentResult['payment_url'],
                'amount' => $amount,
                'currency' => 'USD',
                'type' => $paymentType,
                'expires_at' => $paymentResult['expires_at'],
            ] : null,
            'payment_error' => !$paymentResult['success'] ? $paymentResult['error'] : null
        ]);
    }

    /**
     * Get available payment options.
     */
    protected function getPaymentOptions(array $subscriptionCheck): array
    {
        $options = [];

        if ($subscriptionCheck['reason'] === 'Subscription expired') {
            $options[] = [
                'type' => 'subscription',
                'name' => 'Monthly Subscription',
                'amount' => config('gym.monthly_subscription_fee', 99.99),
                'description' => 'Renew your monthly gym membership'
            ];
        }

        $options[] = [
            'type' => 'day_pass',
            'name' => 'Day Pass',
            'amount' => config('gym.day_pass_fee', 15.99),
            'description' => 'Single day access to the gym'
        ];

        return $options;
    }
}
