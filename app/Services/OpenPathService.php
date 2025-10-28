<?php

namespace App\Services;

use App\Models\User;
use App\Models\AccessLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenPathService
{
    protected $baseUrl;
    protected $apiToken;
    protected $organizationId;

    public function __construct()
    {
        $this->baseUrl = config('services.openpath.base_url', 'https://api.openpath.com');
        $this->apiToken = config('services.openpath.api_token', 'dummy_token_12345');
        $this->organizationId = config('services.openpath.organization_id', 'dummy_org_123');
    }

    /**
     * Get OpenPath API headers.
     */
    protected function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->apiToken,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Create or update user in OpenPath.
     */
    public function createOrUpdateUser(User $user): array
    {
        try {
            // TODO: Replace with actual OpenPath API integration
            // This is a placeholder implementation with dummy data
            
            $userData = [
                'firstName' => explode(' ', $user->name)[0] ?? $user->name,
                'lastName' => explode(' ', $user->name, 2)[1] ?? '',
                'email' => $user->email,
                'phone' => $user->phone,
                'groups' => ['gym-members'], // Default group for gym members
                'isActive' => $user->status === 'active',
            ];

            // Mock API response
            $mockResponse = [
                'success' => true,
                'user' => [
                    'id' => 'OP_USER_' . time() . '_' . $user->id,
                    'firstName' => $userData['firstName'],
                    'lastName' => $userData['lastName'],
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'isActive' => true,
                    'groups' => $userData['groups'],
                    'createdAt' => now()->toISOString(),
                    'updatedAt' => now()->toISOString(),
                ]
            ];

            // Update user with OpenPath ID
            $user->update([
                'openpath_user_id' => $mockResponse['user']['id']
            ]);

            Log::info('OpenPath user created/updated', [
                'user_id' => $user->id,
                'openpath_id' => $mockResponse['user']['id']
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('OpenPath user creation failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Grant access to user in OpenPath.
     */
    public function grantAccess(User $user, string $deviceId = null): array
    {
        try {
            if (!$user->openpath_user_id) {
                // Create user in OpenPath first
                $createResult = $this->createOrUpdateUser($user);
                if (!$createResult['success']) {
                    throw new \Exception('Failed to create user in OpenPath');
                }
            }

            // TODO: Replace with actual OpenPath API integration
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'access_granted' => true,
                'user_id' => $user->openpath_user_id,
                'device_id' => $deviceId ?? 'default_entrance',
                'timestamp' => now()->toISOString(),
                'entry_id' => 'ENTRY_' . time() . '_' . $user->id,
            ];

            Log::info('OpenPath access granted', [
                'user_id' => $user->id,
                'openpath_id' => $user->openpath_user_id,
                'device_id' => $deviceId
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('OpenPath access grant failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'device_id' => $deviceId,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Deny access to user in OpenPath.
     */
    public function denyAccess(User $user = null, string $reason = 'Access denied', string $deviceId = null): array
    {
        try {
            // TODO: Replace with actual OpenPath API integration
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'access_granted' => false,
                'user_id' => $user ? $user->openpath_user_id : null,
                'device_id' => $deviceId ?? 'default_entrance',
                'reason' => $reason,
                'timestamp' => now()->toISOString(),
            ];

            Log::info('OpenPath access denied', [
                'user_id' => $user ? $user->id : null,
                'reason' => $reason,
                'device_id' => $deviceId
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('OpenPath access denial failed: ' . $e->getMessage(), [
                'user_id' => $user ? $user->id : null,
                'reason' => $reason,
                'device_id' => $deviceId,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get user access history from OpenPath.
     */
    public function getUserAccessHistory(User $user, int $limit = 50): array
    {
        try {
            if (!$user->openpath_user_id) {
                return [
                    'success' => true,
                    'access_history' => []
                ];
            }

            // TODO: Replace with actual OpenPath API integration
            // This is a placeholder implementation
            
            $mockHistory = [];
            $accessLogs = $user->accessLogs()
                ->where('access_method', 'openpath')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get();

            foreach ($accessLogs as $log) {
                $mockHistory[] = [
                    'id' => 'OP_ENTRY_' . $log->id,
                    'user_id' => $user->openpath_user_id,
                    'device_id' => $log->device_id,
                    'access_type' => $log->access_type,
                    'status' => $log->status,
                    'timestamp' => $log->created_at->toISOString(),
                    'location' => $log->location,
                ];
            }

            return [
                'success' => true,
                'access_history' => $mockHistory
            ];

        } catch (\Exception $e) {
            Log::error('OpenPath access history retrieval failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Deactivate user in OpenPath.
     */
    public function deactivateUser(User $user): array
    {
        try {
            if (!$user->openpath_user_id) {
                return [
                    'success' => true,
                    'message' => 'User not found in OpenPath'
                ];
            }

            // TODO: Replace with actual OpenPath API integration
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'user_id' => $user->openpath_user_id,
                'status' => 'deactivated',
                'timestamp' => now()->toISOString(),
            ];

            Log::info('OpenPath user deactivated', [
                'user_id' => $user->id,
                'openpath_id' => $user->openpath_user_id
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('OpenPath user deactivation failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get all devices from OpenPath.
     */
    public function getDevices(): array
    {
        try {
            // TODO: Replace with actual OpenPath API integration
            // This is a placeholder implementation
            
            $mockDevices = [
                [
                    'id' => 'device_main_entrance',
                    'name' => 'Main Entrance',
                    'type' => 'reader',
                    'location' => 'Front Door',
                    'status' => 'online',
                    'battery_level' => 85,
                ],
                [
                    'id' => 'device_gym_floor',
                    'name' => 'Gym Floor',
                    'type' => 'reader',
                    'location' => 'Gym Area',
                    'status' => 'online',
                    'battery_level' => 92,
                ],
                [
                    'id' => 'device_locker_room',
                    'name' => 'Locker Room',
                    'type' => 'reader',
                    'location' => 'Locker Area',
                    'status' => 'offline',
                    'battery_level' => 23,
                ],
            ];

            return [
                'success' => true,
                'devices' => $mockDevices
            ];

        } catch (\Exception $e) {
            Log::error('OpenPath devices retrieval failed: ' . $e->getMessage(), [
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Process webhook from OpenPath device.
     */
    public function processWebhook(array $webhookData): array
    {
        try {
            $deviceId = $webhookData['device_id'] ?? null;
            $userCredential = $webhookData['credential'] ?? $webhookData['user_id'] ?? null;
            $accessType = $webhookData['access_type'] ?? 'punch_in';
            $timestamp = $webhookData['timestamp'] ?? now()->toISOString();

            // Find user by OpenPath ID or credential
            $user = null;
            if ($userCredential) {
                $user = User::where('openpath_user_id', $userCredential)
                    ->orWhere('membership_id', $userCredential)
                    ->first();
            }

            // Log the access attempt
            $accessLog = AccessLog::create([
                'user_id' => $user ? $user->id : null,
                'membership_id' => $user ? $user->membership_id : $userCredential,
                'access_type' => $accessType,
                'access_method' => 'openpath',
                'status' => 'pending', // Will be updated by middleware
                'device_id' => $deviceId,
                'device_response' => $webhookData,
                'location' => $webhookData['location'] ?? 'unknown',
            ]);

            Log::info('OpenPath webhook received', [
                'device_id' => $deviceId,
                'user_id' => $user ? $user->id : null,
                'access_log_id' => $accessLog->id
            ]);

            return [
                'success' => true,
                'access_log_id' => $accessLog->id,
                'user_found' => $user !== null,
                'requires_processing' => true
            ];

        } catch (\Exception $e) {
            Log::error('OpenPath webhook processing failed: ' . $e->getMessage(), [
                'webhook_data' => $webhookData,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}