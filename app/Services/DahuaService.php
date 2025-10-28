<?php

namespace App\Services;

use App\Models\User;
use App\Models\AccessLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DahuaService
{
    protected $deviceIp;
    protected $devicePort;
    protected $username;
    protected $password;
    protected $baseUrl;

    public function __construct()
    {
        $this->deviceIp = config('services.dahua.device_ip', '192.168.1.100');
        $this->devicePort = config('services.dahua.device_port', 80);
        $this->username = config('services.dahua.username', 'admin');
        $this->password = config('services.dahua.password', 'admin123');
        $this->baseUrl = "http://{$this->deviceIp}:{$this->devicePort}";
    }

    /**
     * Register a user's face in Dahua system.
     */
    public function registerUserFace(User $user, string $faceImagePath = null): array
    {
        try {
            // TODO: Implement actual Dahua API integration
            // This is a placeholder implementation
            
            $personId = 'DAHUA_' . time() . '_' . $user->id;
            
            // Mock API call to register face
            $mockResponse = [
                'success' => true,
                'person_id' => $personId,
                'face_id' => 'FACE_' . $personId,
                'registration_time' => now()->toISOString(),
                'device_response' => [
                    'result' => 'success',
                    'code' => 200,
                    'message' => 'Face registered successfully'
                ]
            ];

            // Update user with face recognition ID
            $user->update([
                'face_recognition_id' => $personId
            ]);

            Log::info('Dahua face registration successful', [
                'user_id' => $user->id,
                'person_id' => $personId,
                'face_id' => $mockResponse['face_id']
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('Dahua face registration failed: ' . $e->getMessage(), [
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
     * Remove a user's face from Dahua system.
     */
    public function removeUserFace(User $user): array
    {
        try {
            if (!$user->face_recognition_id) {
                return [
                    'success' => true,
                    'message' => 'User has no face registration'
                ];
            }

            // TODO: Implement actual Dahua API integration
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'person_id' => $user->face_recognition_id,
                'removal_time' => now()->toISOString(),
                'device_response' => [
                    'result' => 'success',
                    'code' => 200,
                    'message' => 'Face removed successfully'
                ]
            ];

            // Clear face recognition ID from user
            $user->update([
                'face_recognition_id' => null
            ]);

            Log::info('Dahua face removal successful', [
                'user_id' => $user->id,
                'person_id' => $user->face_recognition_id
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('Dahua face removal failed: ' . $e->getMessage(), [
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
     * Get device status from Dahua.
     */
    public function getDeviceStatus(): array
    {
        try {
            // TODO: Implement actual Dahua API integration
            // This is a placeholder implementation
            
            $mockStatus = [
                'success' => true,
                'device_info' => [
                    'device_id' => 'DAHUA_ASI7214S_001',
                    'model' => 'ASI7214S-W',
                    'firmware_version' => '2.840.15OG000.0.R.231110',
                    'ip_address' => $this->deviceIp,
                    'port' => $this->devicePort,
                    'status' => 'online',
                    'uptime' => '15 days, 3 hours, 42 minutes',
                    'last_communication' => now()->subMinutes(1)->toISOString(),
                ],
                'capabilities' => [
                    'face_recognition' => true,
                    'card_reader' => true,
                    'fingerprint' => false,
                    'temperature_detection' => true,
                    'mask_detection' => true,
                ],
                'statistics' => [
                    'registered_faces' => User::whereNotNull('face_recognition_id')->count(),
                    'total_recognitions_today' => AccessLog::where('access_method', 'face_recognition')
                        ->whereDate('created_at', today())
                        ->count(),
                    'successful_recognitions_today' => AccessLog::where('access_method', 'face_recognition')
                        ->where('status', 'granted')
                        ->whereDate('created_at', today())
                        ->count(),
                ]
            ];

            return $mockStatus;

        } catch (\Exception $e) {
            Log::error('Dahua device status check failed: ' . $e->getMessage(), [
                'device_ip' => $this->deviceIp,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'device_info' => [
                    'status' => 'offline',
                    'ip_address' => $this->deviceIp,
                    'port' => $this->devicePort,
                ]
            ];
        }
    }

    /**
     * Test device connectivity.
     */
    public function testConnection(): array
    {
        try {
            // TODO: Implement actual connectivity test
            // This is a placeholder implementation
            
            $startTime = microtime(true);
            
            // Simulate ping test
            sleep(1); // Simulate network delay
            
            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000, 2);

            return [
                'success' => true,
                'device_ip' => $this->deviceIp,
                'device_port' => $this->devicePort,
                'response_time_ms' => $responseTime,
                'status' => 'connected',
                'test_time' => now()->toISOString()
            ];

        } catch (\Exception $e) {
            Log::error('Dahua connection test failed: ' . $e->getMessage(), [
                'device_ip' => $this->deviceIp,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'device_ip' => $this->deviceIp,
                'device_port' => $this->devicePort,
                'status' => 'connection_failed',
                'error' => $e->getMessage(),
                'test_time' => now()->toISOString()
            ];
        }
    }

    /**
     * Get recognition logs from Dahua device.
     */
    public function getRecognitionLogs(int $limit = 100): array
    {
        try {
            // TODO: Implement actual Dahua API integration
            // This is a placeholder that returns our local access logs
            
            $accessLogs = AccessLog::where('access_method', 'face_recognition')
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->with('user')
                ->get();

            $logs = $accessLogs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'person_id' => $log->user?->face_recognition_id ?? 'unknown',
                    'recognition_time' => $log->created_at->toISOString(),
                    'confidence' => $log->device_response['confidence'] ?? 95,
                    'status' => $log->status,
                    'user_name' => $log->user?->name ?? 'Unknown',
                    'membership_id' => $log->membership_id,
                    'location' => $log->location,
                ];
            });

            return [
                'success' => true,
                'logs' => $logs->toArray(),
                'total_count' => $logs->count(),
                'device_info' => [
                    'device_ip' => $this->deviceIp,
                    'device_id' => 'DAHUA_ASI7214S_001',
                ]
            ];

        } catch (\Exception $e) {
            Log::error('Dahua logs retrieval failed: ' . $e->getMessage(), [
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Configure device settings.
     */
    public function configureDevice(array $settings): array
    {
        try {
            // TODO: Implement actual Dahua API integration
            // This is a placeholder implementation
            
            $allowedSettings = [
                'recognition_threshold',
                'mask_detection_enabled',
                'temperature_detection_enabled',
                'recognition_timeout',
                'auto_capture_enabled',
                'led_indicator_enabled'
            ];

            $validSettings = array_intersect_key($settings, array_flip($allowedSettings));

            $mockResponse = [
                'success' => true,
                'applied_settings' => $validSettings,
                'device_id' => 'DAHUA_ASI7214S_001',
                'configuration_time' => now()->toISOString(),
                'restart_required' => in_array('recognition_threshold', array_keys($validSettings))
            ];

            Log::info('Dahua device configuration updated', [
                'settings' => $validSettings,
                'device_ip' => $this->deviceIp
            ]);

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('Dahua device configuration failed: ' . $e->getMessage(), [
                'settings' => $settings,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Sync all users with Dahua device.
     */
    public function syncAllUsers(): array
    {
        try {
            $users = User::where('status', 'active')->get();
            $syncResults = [
                'success' => 0,
                'failed' => 0,
                'skipped' => 0,
                'details' => []
            ];

            foreach ($users as $user) {
                if ($user->face_recognition_id) {
                    $syncResults['skipped']++;
                    $syncResults['details'][] = [
                        'user_id' => $user->id,
                        'status' => 'skipped',
                        'reason' => 'Already registered'
                    ];
                    continue;
                }

                $result = $this->registerUserFace($user);
                
                if ($result['success']) {
                    $syncResults['success']++;
                    $syncResults['details'][] = [
                        'user_id' => $user->id,
                        'status' => 'success',
                        'person_id' => $result['person_id']
                    ];
                } else {
                    $syncResults['failed']++;
                    $syncResults['details'][] = [
                        'user_id' => $user->id,
                        'status' => 'failed',
                        'error' => $result['error']
                    ];
                }
            }

            Log::info('Dahua user sync completed', $syncResults);

            return [
                'success' => true,
                'sync_results' => $syncResults,
                'total_users' => $users->count(),
                'sync_time' => now()->toISOString()
            ];

        } catch (\Exception $e) {
            Log::error('Dahua user sync failed: ' . $e->getMessage(), [
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}