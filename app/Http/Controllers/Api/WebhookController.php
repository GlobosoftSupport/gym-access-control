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
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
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
     * Handle Dahua face recognition webhook.
     */
    public function dahuaWebhook(Request $request): JsonResponse
    {
        try {
            Log::info('Dahua webhook received', ['payload' => $request->all()]);

            // Extract data from Dahua callback
            $faceId = $request->input('faceId') ?? $request->input('face_id');
            $personId = $request->input('personId') ?? $request->input('person_id');
            $deviceId = $request->input('deviceId') ?? $request->input('device_id', 'dahua_main');
            $timestamp = $request->input('timestamp') ?? now()->toISOString();
            $confidence = $request->input('confidence', 0);
            $location = $request->input('location', 'main_entrance');
            $accessType = $request->input('accessType', 'punch_in');

            // Find user by face recognition ID
            $user = null;
            if ($personId) {
                $user = User::where('face_recognition_id', $personId)->first();
            }
            
            if (!$user && $faceId) {
                $user = User::where('face_recognition_id', $faceId)->first();
            }

            // If no user found, check if we can match by other identifiers
            if (!$user) {
                $membershipId = $request->input('membershipId') ?? $request->input('membership_id');
                if ($membershipId) {
                    $user = User::where('membership_id', $membershipId)->first();
                }
            }

            // Create initial access log
            $accessLogData = [
                'user_id' => $user ? $user->id : null,
                'membership_id' => $user ? $user->membership_id : ($request->input('membershipId') ?? 'unknown'),
                'access_type' => $accessType,
                'access_method' => 'face_recognition',
                'device_id' => $deviceId,
                'location' => $location,
                'device_response' => $request->all(),
            ];

            if (!$user) {
                return $this->denyAccess($accessLogData, 'Face not recognized or user not found');
            }

            // Check if confidence level is acceptable (assuming Dahua provides confidence score)
            $minConfidence = config('gym.face_recognition.min_confidence', 80);
            if ($confidence < $minConfidence) {
                return $this->denyAccess($accessLogData, 'Face recognition confidence too low');
            }

            // Check if user is active
            if ($user->status !== 'active') {
                return $this->denyAccess($accessLogData, 'User account inactive');
            }

            // Check subscription status
            $subscriptionCheck = $this->mindBodyService->checkSubscription($user);
            $accessLogData['subscription_valid'] = $subscriptionCheck['valid'];
            $accessLogData['mindbody_check_result'] = $subscriptionCheck['status'];

            if (!$subscriptionCheck['valid']) {
                return $this->denyAccess($accessLogData, $subscriptionCheck['reason'], [
                    'payment_required' => true,
                    'subscription_status' => $subscriptionCheck['status']
                ]);
            }

            // Grant access
            $accessLog = AccessLog::create(array_merge($accessLogData, [
                'status' => 'granted',
                'reason' => 'Valid subscription and face recognized',
            ]));

            // Update user's last access
            $user->update(['last_access_at' => now()]);

            Log::info('Dahua access granted', [
                'user_id' => $user->id,
                'face_id' => $faceId,
                'confidence' => $confidence,
                'access_log_id' => $accessLog->id
            ]);

            return response()->json([
                'status' => 'success',
                'access_granted' => true,
                'message' => 'Access granted via face recognition',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'membership_id' => $user->membership_id,
                ],
                'access_log_id' => $accessLog->id,
                'confidence' => $confidence,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            Log::error('Dahua webhook processing failed: ' . $e->getMessage(), [
                'payload' => $request->all(),
                'exception' => $e
            ]);

            return response()->json([
                'status' => 'error',
                'access_granted' => false,
                'message' => 'System error during face recognition processing',
                'timestamp' => now()->toISOString()
            ], 500);
        }
    }

    /**
     * Handle OpenPath/Avigilon Alta webhook.
     * Processes entry.unlocked events and validates payment status
     */
    public function openPathWebhook(Request $request): JsonResponse
    {
        try {
            Log::info('OpenPath/Avigilon Alta webhook received', ['payload' => $request->all()]);

            // Extract data from Avigilon Alta webhook structure
            $event = $request->input('event');
            $data = $request->input('data', []);
            $timestamp = $request->input('timestamp', time());

            // Validate this is an entry.unlocked event
            if ($event !== 'entry.unlocked') {
                Log::info('Ignored non-entry event', ['event' => $event]);
                return response()->json([
                    'status' => 'ignored',
                    'message' => 'Event not processed',
                    'event' => $event
                ]);
            }

            // Extract user and entry information
            $userId = $data['userId'] ?? null;
            $orgId = $data['orgId'] ?? null;
            $entryIds = $data['entryIds'] ?? [];
            $entries = $data['entries'] ?? [];
            $requestId = $data['requestId'] ?? null;
            $requestStatusDetail = $data['requestStatusDetail'] ?? '';
            $connectionType = $data['connectionType'] ?? 'UNKNOWN';
            $requestType = $data['requestType'] ?? 'unknown';

            // Find user by OpenPath user ID or other identifier
            $user = $this->findUserFromOpenPathData($data);
            
            if (!$user) {
                Log::warning('User not found for OpenPath entry', [
                    'openpath_user_id' => $userId,
                    'request_id' => $requestId
                ]);
                
                return response()->json([
                    'status' => 'error',
                    'access_granted' => false,
                    'message' => 'User not found in system',
                    'request_id' => $requestId
                ]);
            }

            // Prepare access log data
            $entryName = $entries[0]['name'] ?? 'Unknown Entry';
            $deviceId = $entryIds[0] ?? 'unknown';
            
            $accessLogData = [
                'user_id' => $user->id,
                'action' => 'punch_in',
                'device_type' => 'openpath',
                'device_id' => $deviceId,
                'location' => $entryName,
                'timestamp' => now(),
                'success' => false,
                'metadata' => json_encode([
                    'openpath_user_id' => $userId,
                    'request_id' => $requestId,
                    'connection_type' => $connectionType,
                    'request_type' => $requestType,
                    'entry_name' => $entryName,
                    'org_id' => $orgId
                ])
            ];

            // Check if access was already granted by OpenPath
            $openPathAccessGranted = $requestStatusDetail === 'SUCCESS__ACCESS_GRANTED';

            if (!$openPathAccessGranted) {
                // Access was denied by OpenPath itself
                $accessLog = AccessLog::create(array_merge($accessLogData, [
                    'status' => 'denied',
                    'reason' => 'Access denied by OpenPath: ' . $requestStatusDetail,
                ]));

                return response()->json([
                    'status' => 'denied',
                    'access_granted' => false,
                    'message' => 'Access denied by OpenPath system',
                    'reason' => $requestStatusDetail,
                    'request_id' => $requestId
                ]);
            }

            // Check user's subscription and payment status
            $subscriptionCheck = $this->checkUserSubscription($user);
            
            if (!$subscriptionCheck['valid']) {
                // User doesn't have valid subscription - generate SkipCash payment link
                $paymentLink = $this->generatePaymentLink($user, $subscriptionCheck);
                
                $accessLog = AccessLog::create(array_merge($accessLogData, [
                    'status' => 'denied',
                    'reason' => 'Invalid subscription: ' . $subscriptionCheck['reason'],
                ]));

                Log::info('OpenPath access denied - payment required', [
                    'user_id' => $user->id,
                    'reason' => $subscriptionCheck['reason'],
                    'payment_link' => $paymentLink
                ]);

                return response()->json([
                    'status' => 'payment_required',
                    'access_granted' => false,
                    'message' => 'Payment required for gym access',
                    'reason' => $subscriptionCheck['reason'],
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'member_id' => $user->member_id,
                    ],
                    'payment_link' => $paymentLink,
                    'subscription_status' => $subscriptionCheck['status'],
                    'request_id' => $requestId
                ]);
            }

            // Grant access and mark attendance
            $accessLog = AccessLog::create(array_merge($accessLogData, [
                'status' => 'granted',
                'reason' => 'Valid subscription - access granted',
                'success' => true
            ]));

            // Update user's last access
            $user->update(['last_access_at' => now()]);

            Log::info('OpenPath access granted', [
                'user_id' => $user->id,
                'member_id' => $user->member_id,
                'entry_name' => $entryName,
                'request_id' => $requestId,
                'access_log_id' => $accessLog->id
            ]);

            return response()->json([
                'status' => 'success',
                'access_granted' => true,
                'message' => 'Access granted - attendance marked',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'member_id' => $user->member_id,
                    'membership_type' => $user->membership_type
                ],
                'entry' => [
                    'name' => $entryName,
                    'id' => $deviceId
                ],
                'access_log_id' => $accessLog->id,
                'timestamp' => now()->toISOString(),
                'request_id' => $requestId
            ]);

        } catch (\Exception $e) {
            Log::error('OpenPath webhook processing failed: ' . $e->getMessage(), [
                'payload' => $request->all(),
                'exception' => $e
            ]);

            return response()->json([
                'status' => 'error',
                'access_granted' => false,
                'message' => 'System error during access processing',
                'timestamp' => now()->toISOString()
            ], 500);
        }
    }

    /**
     * Handle SkipCash payment webhook.
     */
    public function skipCashWebhook(Request $request): JsonResponse
    {
        try {
            Log::info('SkipCash webhook received', ['payload' => $request->all()]);

            $result = $this->skipCashService->processWebhook($request->all());

            if ($result['success']) {
                Log::info('SkipCash webhook processed successfully', [
                    'payment_id' => $result['payment_id'],
                    'status' => $result['status']
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Webhook processed successfully'
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => $result['error']
            ], 400);

        } catch (\Exception $e) {
            Log::error('SkipCash webhook processing failed: ' . $e->getMessage(), [
                'payload' => $request->all(),
                'exception' => $e
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Webhook processing failed'
            ], 500);
        }
    }

    /**
     * Generic webhook health check.
     */
    public function healthCheck(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'healthy',
            'service' => 'gym-access-webhook',
            'timestamp' => now()->toISOString(),
            'version' => '1.0.0'
        ]);
    }

    /**
     * Deny access and log the attempt.
     */
    protected function denyAccess(array $accessLogData, string $reason, array $additional = []): JsonResponse
    {
        $accessLog = AccessLog::create(array_merge($accessLogData, [
            'status' => 'denied',
            'reason' => $reason,
        ]));

        Log::info('Access denied', [
            'reason' => $reason,
            'access_log_id' => $accessLog->id,
            'user_id' => $accessLogData['user_id'] ?? null,
        ]);

        return response()->json(array_merge([
            'status' => 'error',
            'access_granted' => false,
            'message' => 'Access denied',
            'reason' => $reason,
            'access_log_id' => $accessLog->id,
            'timestamp' => now()->toISOString()
        ], $additional), 403);
    }

    /**
     * Verify OpenPath webhook signature.
     */
    protected function verifyOpenPathSignature(Request $request): bool
    {
        $webhookSecret = config('services.openpath.webhook_secret');
        
        if (!$webhookSecret) {
            return true; // Skip verification if no secret configured
        }

        $signature = $request->header('X-OpenPath-Signature');
        $payload = $request->getContent();
        
        $expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Test endpoint for Dahua integration.
     */
    public function testDahuaIntegration(Request $request): JsonResponse
    {
        $testData = [
            'personId' => $request->input('person_id', 'TEST_PERSON_123'),
            'faceId' => $request->input('face_id', 'TEST_FACE_456'),
            'deviceId' => $request->input('device_id', 'dahua_test_device'),
            'confidence' => $request->input('confidence', 95),
            'timestamp' => now()->toISOString(),
            'location' => $request->input('location', 'test_entrance'),
            'accessType' => $request->input('access_type', 'punch_in'),
            'test_mode' => true
        ];

        // Create a new request with test data
        $testRequest = new Request($testData);
        
        return $this->dahuaWebhook($testRequest);
    }

    /**
     * Test endpoint for OpenPath webhook integration.
     */
    public function testOpenPathWebhook(Request $request): JsonResponse
    {
        // Generate test data in Avigilon Alta format
        $testData = [
            'event' => 'entry.unlocked',
            'timestamp' => time(),
            'data' => [
                'status' => 200,
                'zoneIds' => [1111],
                'entryIds' => [2222],
                'org' => [
                    'id' => 123,
                    'name' => 'Test Gym Corp',
                    'opal' => 'opal:prod:helium:alpha:123:org:123'
                ],
                'siteIds' => [5555],
                'userId' => $request->input('user_id', 123456), // Allow override from request
                'requestStatusDetail' => $request->input('access_status', 'SUCCESS__ACCESS_GRANTED'),
                'orgId' => 123,
                'acuOpal' => 'opal:prod:helium:alpha:123:acu:4444',
                'proximityOtp' => $request->input('card_id', 8055368),
                'entryStatusDetails' => [
                    [
                        'statusDetail' => $request->input('access_status', 'SUCCESS__ACCESS_GRANTED'),
                        'entryId' => 2222
                    ]
                ],
                'requestId' => 'TEST_' . time(),
                'connectionType' => 'WIFI',
                'requestType' => 'two-factor',
                'entries' => [
                    [
                        'entryStateCode' => 'convenience',
                        'opal' => 'opal:prod:helium:alpha:123:entry:2222',
                        'siteId' => 5555,
                        'zoneId' => 1111,
                        'name' => $request->input('entry_name', 'Test Gym Front Door'),
                        'id' => 2222
                    ]
                ],
                'userOpal' => 'opal:prod:helium:alpha:123:user:123456',
                'acuId' => 4444,
                'readerId' => 8888,
                'validProximityProof' => 'None',
                'acu' => [
                    'id' => 4444,
                    'name' => 'Test Smart Hub',
                    'opal' => 'opal:prod:helium:alpha:123:acu:4444'
                ],
                'entryOpals' => [
                    'opal:prod:helium:alpha:123:entry:2222'
                ],
                'orgOpal' => 'opal:prod:helium:alpha:123:org:123',
                'requestTimestamp' => time()
            ]
        ];

        // Create a new request with test data
        $testRequest = new Request($testData);
        
        return $this->openPathWebhook($testRequest);
    }

    /**
     * Find user from OpenPath webhook data.
     */
    protected function findUserFromOpenPathData(array $data): ?User
    {
        $userId = $data['userId'] ?? null;
        
        Log::info('Looking for user with OpenPath data', [
            'userId' => $userId,
            'proximityOtp' => $data['proximityOtp'] ?? null,
            'membershipId' => $data['membershipId'] ?? null,
            'full_data' => $data
        ]);
        
        // Try to find user by OpenPath user ID
        if ($userId) {
            $user = User::where('openpath_user_id', $userId)->first();
            Log::info('OpenPath user ID search', [
                'searching_for' => $userId,
                'found' => $user ? $user->id : 'null'
            ]);
            if ($user) {
                return $user;
            }
        }

        // Try to find by access card ID if available
        if (isset($data['proximityOtp'])) {
            $user = User::where('access_card_id', $data['proximityOtp'])->first();
            Log::info('Access card ID search', [
                'searching_for' => $data['proximityOtp'],
                'found' => $user ? $user->id : 'null'
            ]);
            if ($user) {
                return $user;
            }
        }

        // Try to find by member ID if available in data
        if (isset($data['membershipId'])) {
            $user = User::where('membership_id', $data['membershipId'])->first();
            Log::info('Membership ID search', [
                'searching_for' => $data['membershipId'],
                'found' => $user ? $user->id : 'null'
            ]);
            if ($user) {
                return $user;
            }
        }
        
        // Debug: Let's see what users actually exist
        $allUsers = User::all(['id', 'name', 'openpath_user_id', 'access_card_id', 'member_id']);
        Log::info('All users in database', ['users' => $allUsers->toArray()]);
        
        return null;
    }

    /**
     * Check user subscription status.
     */
    protected function checkUserSubscription(User $user): array
    {
        // Get user's active subscription
        $activeSubscription = $user->subscriptions()
            ->where('status', 'active')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        if (!$activeSubscription) {
            return [
                'valid' => false,
                'status' => 'no_subscription',
                'reason' => 'No active subscription found'
            ];
        }

        // Check if subscription is expired
        if ($activeSubscription->end_date < now()) {
            return [
                'valid' => false,
                'status' => 'expired',
                'reason' => 'Subscription expired on ' . $activeSubscription->end_date->format('Y-m-d')
            ];
        }

        // Check recent payments
        $lastPayment = $user->payments()
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subDays(35)) // Check last 35 days
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$lastPayment) {
            return [
                'valid' => false,
                'status' => 'payment_required',
                'reason' => 'No recent payment found - payment required'
            ];
        }

        return [
            'valid' => true,
            'status' => 'active',
            'subscription' => $activeSubscription,
            'last_payment' => $lastPayment
        ];
    }

    /**
     * Generate SkipCash payment link for user.
     */
    protected function generatePaymentLink(User $user, array $subscriptionCheck): string
    {
        try {
            // Determine payment amount based on membership type
            $amounts = [
                'basic' => 29.99,
                'premium' => 49.99,
                'vip' => 79.99
            ];
            
            $amount = $amounts[$user->membership_type] ?? 29.99;
            
            // Create payment record
            $payment = $user->payments()->create([
                'amount' => $amount,
                'currency' => 'USD',
                'payment_method' => 'skipcash',
                'status' => 'pending',
                'description' => 'Monthly gym membership - ' . ucfirst($user->membership_type),
                'metadata' => json_encode([
                    'membership_type' => $user->membership_type,
                    'generated_from' => 'openpath_webhook',
                    'subscription_status' => $subscriptionCheck['status']
                ])
            ]);

            // Generate SkipCash payment link
            $paymentLink = $this->skipCashService->createPaymentLink([
                'amount' => $amount,
                'currency' => 'USD',
                'description' => 'Gym Membership Payment',
                'customer_email' => $user->email,
                'customer_name' => $user->name,
                'reference_id' => $payment->id,
                'success_url' => url('/payment/success/' . $payment->id),
                'cancel_url' => url('/payment/failure/' . $payment->id)
            ]);

            // Update payment with SkipCash details
            $payment->update([
                'payment_url' => $paymentLink,
                'metadata' => json_encode(array_merge(
                    json_decode($payment->metadata, true),
                    ['skipcash_link_generated_at' => now()]
                ))
            ]);

            Log::info('Payment link generated', [
                'user_id' => $user->id,
                'payment_id' => $payment->id,
                'amount' => $amount,
                'link' => $paymentLink
            ]);

            return $paymentLink;

        } catch (\Exception $e) {
            Log::error('Failed to generate payment link: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);
            
            // Return a fallback URL
            return url('/payment/skipcash/manual');
        }
    }
}
