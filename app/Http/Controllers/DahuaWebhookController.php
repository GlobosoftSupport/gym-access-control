<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AccessLog;
use App\Services\DahuaService;
use App\Services\MindBodyService;
use App\Services\SkipCashService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DahuaWebhookController extends Controller
{
    protected $dahuaService;
    protected $mindBodyService;
    protected $skipCashService;

    public function __construct(
        DahuaService $dahuaService,
        MindBodyService $mindBodyService,
        SkipCashService $skipCashService
    ) {
        $this->dahuaService = $dahuaService;
        $this->mindBodyService = $mindBodyService;
        $this->skipCashService = $skipCashService;
    }

    /**
     * Handle Dahua face recognition webhook
     */
    public function handleFaceRecognition(Request $request): JsonResponse
    {
        try {
            Log::info('Dahua face recognition webhook received', ['payload' => $request->all()]);

            // Extract face recognition data from Dahua webhook
            $faceData = $this->parseDahuaWebhook($request);
            
            if (!$faceData) {
                Log::warning('Invalid Dahua webhook format', ['request' => $request->all()]);
                return $this->respondToDevice('DENY', 'Invalid webhook format');
            }

            // Find user by face recognition data
            $user = $this->findUserFromFaceData($faceData);
            
            if (!$user) {
                Log::warning('User not found for face recognition', $faceData);
                $this->logAccessAttempt(null, $faceData, false, 'User not found in system');
                return $this->respondToDevice('DENY', 'User not found');
            }

            Log::info('Face recognition user found', [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'face_id' => $faceData['face_id']
            ]);

            // Check if user is active
            if (!$user->is_active || $user->status !== 'active') {
                Log::warning('Inactive user attempted access', [
                    'user_id' => $user->id,
                    'status' => $user->status,
                    'is_active' => $user->is_active
                ]);
                $this->logAccessAttempt($user, $faceData, false, 'User account inactive');
                return $this->respondToDevice('DENY', 'Account inactive');
            }

            // Validate subscription with MindBody
            $subscriptionStatus = $this->validateMindBodySubscription($user);
            
            if (!$subscriptionStatus['valid']) {
                Log::warning('User subscription invalid', [
                    'user_id' => $user->id,
                    'reason' => $subscriptionStatus['reason']
                ]);
                
                $this->logAccessAttempt($user, $faceData, false, $subscriptionStatus['reason']);
                
                // If subscription expired, offer payment link
                if ($subscriptionStatus['expired']) {
                    $paymentLink = $this->skipCashService->generatePaymentLink($user, [
                        'amount' => $subscriptionStatus['renewal_amount'] ?? 50.00,
                        'description' => 'Membership Renewal',
                        'type' => 'subscription_renewal'
                    ]);
                    
                    // In a real implementation, you might send this via SMS or email
                    Log::info('Payment link generated for expired subscription', [
                        'user_id' => $user->id,
                        'payment_link' => $paymentLink
                    ]);
                }
                
                return $this->respondToDevice('DENY', $subscriptionStatus['reason']);
            }

            // All checks passed - grant access
            Log::info('Access granted via face recognition', [
                'user_id' => $user->id,
                'face_id' => $faceData['face_id'],
                'entry_point' => $faceData['entry_point']
            ]);

            $this->logAccessAttempt($user, $faceData, true, 'Access granted');
            
            // Update user's last access time
            $user->update(['last_access_at' => now()]);

            return $this->respondToDevice('ALLOW', 'Access granted');

        } catch (\Exception $e) {
            Log::error('Error processing Dahua face recognition webhook', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            return $this->respondToDevice('DENY', 'System error');
        }
    }

    /**
     * Parse Dahua webhook payload
     */
    private function parseDahuaWebhook(Request $request): ?array
    {
        $data = $request->all();

        // Dahua webhook format may vary, here's a typical structure:
        // Adjust this based on your actual Dahua device webhook format
        if (isset($data['Event']) && $data['Event'] === 'FaceRecognition') {
            return [
                'face_id' => $data['FaceRecognition']['PersonId'] ?? $data['PersonId'] ?? null,
                'face_template' => $data['FaceRecognition']['FaceTemplate'] ?? null,
                'confidence' => $data['FaceRecognition']['Confidence'] ?? $data['Confidence'] ?? 0,
                'device_id' => $data['DeviceId'] ?? $data['SerialNumber'] ?? 'unknown',
                'entry_point' => $data['DoorName'] ?? $data['Location'] ?? 'Main Entrance',
                'timestamp' => $data['Timestamp'] ?? $data['DateTime'] ?? now()->toISOString(),
                'image_url' => $data['FaceRecognition']['ImageUrl'] ?? null,
                'raw_data' => $data
            ];
        }

        // Alternative format for different Dahua models
        if (isset($data['eventType']) && $data['eventType'] === 'faceRecognition') {
            return [
                'face_id' => $data['personId'] ?? $data['faceId'] ?? null,
                'face_template' => $data['faceTemplate'] ?? null,
                'confidence' => $data['confidence'] ?? 0,
                'device_id' => $data['deviceId'] ?? 'unknown',
                'entry_point' => $data['doorName'] ?? 'Main Entrance',
                'timestamp' => $data['timestamp'] ?? now()->toISOString(),
                'image_url' => $data['imageUrl'] ?? null,
                'raw_data' => $data
            ];
        }

        return null;
    }

    /**
     * Find user by face recognition data
     */
    private function findUserFromFaceData(array $faceData): ?User
    {
        $faceId = $faceData['face_id'];
        
        if (!$faceId) {
            return null;
        }

        Log::info('Searching for user with face data', [
            'face_id' => $faceId,
            'confidence' => $faceData['confidence']
        ]);

        // Primary lookup by face_recognition_id
        $user = User::where('face_recognition_id', $faceId)->first();
        
        if ($user) {
            Log::info('User found by face_recognition_id', [
                'user_id' => $user->id,
                'face_id' => $faceId
            ]);
            return $user;
        }

        // If face ID is numeric, try alternative formats
        if (is_numeric($faceId)) {
            // Try with different prefixes that might be used
            $alternativeIds = [
                'FACE_' . $faceId,
                'F' . $faceId,
                str_pad($faceId, 6, '0', STR_PAD_LEFT),
            ];

            foreach ($alternativeIds as $altId) {
                $user = User::where('face_recognition_id', $altId)->first();
                if ($user) {
                    Log::info('User found by alternative face ID', [
                        'user_id' => $user->id,
                        'original_face_id' => $faceId,
                        'matched_face_id' => $altId
                    ]);
                    return $user;
                }
            }
        }

        Log::warning('No user found for face ID', ['face_id' => $faceId]);
        return null;
    }

    /**
     * Validate subscription with MindBody
     */
    private function validateMindBodySubscription(User $user): array
    {
        try {
            // If user doesn't have MindBody ID, check local subscription
            if (!$user->mindbody_id) {
                return $this->validateLocalSubscription($user);
            }

            Log::info('Validating MindBody subscription', [
                'user_id' => $user->id,
                'mindbody_id' => $user->mindbody_id
            ]);

            // Call MindBody API to check subscription status
            $mindBodyStatus = $this->mindBodyService->checkUserSubscription($user->mindbody_id);

            if ($mindBodyStatus['active']) {
                // Update local subscription data if needed
                $this->syncLocalSubscription($user, $mindBodyStatus);
                
                return [
                    'valid' => true,
                    'reason' => 'Active subscription',
                    'expires_at' => $mindBodyStatus['expires_at'] ?? null,
                    'plan' => $mindBodyStatus['plan'] ?? null
                ];
            }

            return [
                'valid' => false,
                'expired' => $mindBodyStatus['expired'] ?? false,
                'reason' => $mindBodyStatus['reason'] ?? 'Subscription inactive',
                'renewal_amount' => $mindBodyStatus['renewal_amount'] ?? 50.00
            ];

        } catch (\Exception $e) {
            Log::error('Error validating MindBody subscription', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);

            // Fallback to local subscription check
            return $this->validateLocalSubscription($user);
        }
    }

    /**
     * Validate local subscription as fallback
     */
    private function validateLocalSubscription(User $user): array
    {
        $subscription = $user->subscriptions()->where('status', 'active')->first();

        if (!$subscription) {
            return [
                'valid' => false,
                'expired' => true,
                'reason' => 'No active subscription',
                'renewal_amount' => 50.00
            ];
        }

        if ($subscription->end_date && $subscription->end_date->isPast()) {
            return [
                'valid' => false,
                'expired' => true,
                'reason' => 'Subscription expired on ' . $subscription->end_date->format('M j, Y'),
                'renewal_amount' => $subscription->amount ?? 50.00
            ];
        }

        return [
            'valid' => true,
            'reason' => 'Active local subscription',
            'expires_at' => $subscription->end_date,
            'plan' => $subscription->plan_name
        ];
    }

    /**
     * Sync local subscription with MindBody data
     */
    private function syncLocalSubscription(User $user, array $mindBodyData): void
    {
        try {
            $user->subscriptions()->updateOrCreate(
                ['user_id' => $user->id, 'external_id' => $mindBodyData['subscription_id'] ?? null],
                [
                    'plan_name' => $mindBodyData['plan'] ?? 'Standard Plan',
                    'status' => 'active',
                    'start_date' => $mindBodyData['start_date'] ?? now(),
                    'end_date' => $mindBodyData['expires_at'] ?? null,
                    'amount' => $mindBodyData['amount'] ?? 0,
                    'auto_renew' => $mindBodyData['auto_renew'] ?? false,
                    'external_data' => json_encode($mindBodyData)
                ]
            );

            Log::info('Local subscription synced with MindBody', [
                'user_id' => $user->id,
                'plan' => $mindBodyData['plan'] ?? 'Standard Plan'
            ]);

        } catch (\Exception $e) {
            Log::error('Error syncing local subscription', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Log access attempt
     */
    private function logAccessAttempt(?User $user, array $faceData, bool $granted, string $reason): void
    {
        AccessLog::create([
            'user_id' => $user?->id,
            'access_method' => 'face_recognition',
            'access_granted' => $granted,
            'entry_point' => $faceData['entry_point'] ?? 'Main Entrance',
            'device_id' => $faceData['device_id'] ?? 'unknown',
            'failure_reason' => $granted ? null : $reason,
            'metadata' => json_encode([
                'face_id' => $faceData['face_id'] ?? null,
                'confidence' => $faceData['confidence'] ?? 0,
                'timestamp' => $faceData['timestamp'] ?? now(),
                'image_url' => $faceData['image_url'] ?? null
            ])
        ]);
    }

    /**
     * Send response back to Dahua device
     */
    private function respondToDevice(string $action, string $message): JsonResponse
    {
        $response = [
            'result' => $action === 'ALLOW' ? 'success' : 'denied',
            'action' => $action,
            'message' => $message,
            'timestamp' => now()->toISOString()
        ];

        // Log the response being sent to device
        Log::info('Sending response to Dahua device', $response);

        // Send command to Dahua device to grant/deny access
        if ($action === 'ALLOW') {
            $this->dahuaService->grantAccess([
                'message' => $message,
                'duration' => 5 // seconds to keep door unlocked
            ]);
        } else {
            $this->dahuaService->denyAccess([
                'message' => $message,
                'display_duration' => 3 // seconds to show message
            ]);
        }

        return response()->json($response);
    }
}