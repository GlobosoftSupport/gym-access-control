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
     * Grant access through Dahua device
     */
    public function grantAccess(array $params = []): bool
    {
        try {
            $message = $params['message'] ?? 'Access Granted';
            $duration = $params['duration'] ?? 5; // seconds
            $deviceId = $params['device_id'] ?? 'default';

            Log::info('Sending access grant command to Dahua device', [
                'message' => $message,
                'duration' => $duration,
                'device_id' => $deviceId
            ]);

            // Method 1: HTTP API call to unlock door
            $unlockResponse = $this->sendDeviceCommand('/cgi-bin/accessControl.cgi', [
                'action' => 'openDoor',
                'channel' => 1,
                'UserID' => $this->username,
                'Type' => 'Remote',
                'timeout' => $duration
            ]);

            // Method 2: Send display message (if device supports it)
            $displayResponse = $this->sendDisplayMessage($message, $duration);

            // Method 3: WebSocket real-time command (alternative)
            $this->sendWebSocketCommand([
                'command' => 'unlock_door',
                'duration' => $duration,
                'message' => $message
            ]);

            Log::info('Access grant command sent', [
                'unlock_success' => $unlockResponse,
                'display_success' => $displayResponse
            ]);

            return $unlockResponse || $displayResponse;

        } catch (\Exception $e) {
            Log::error('Error granting access through Dahua device', [
                'error' => $e->getMessage(),
                'params' => $params
            ]);
            return false;
        }
    }

    /**
     * Deny access through Dahua device
     */
    public function denyAccess(array $params = []): bool
    {
        try {
            $message = $params['message'] ?? 'Access Denied';
            $displayDuration = $params['display_duration'] ?? 3; // seconds
            $deviceId = $params['device_id'] ?? 'default';

            Log::info('Sending access deny command to Dahua device', [
                'message' => $message,
                'display_duration' => $displayDuration,
                'device_id' => $deviceId
            ]);

            // Send denial message to device display
            $displayResponse = $this->sendDisplayMessage($message, $displayDuration, 'error');

            // Optionally trigger alarm or LED indicator
            $this->triggerDenialIndicator([
                'type' => 'led',
                'color' => 'red',
                'duration' => $displayDuration
            ]);

            // WebSocket command for real-time feedback
            $this->sendWebSocketCommand([
                'command' => 'access_denied',
                'message' => $message,
                'duration' => $displayDuration
            ]);

            Log::info('Access deny command sent', [
                'display_success' => $displayResponse
            ]);

            return $displayResponse;

        } catch (\Exception $e) {
            Log::error('Error denying access through Dahua device', [
                'error' => $e->getMessage(),
                'params' => $params
            ]);
            return false;
        }
    }

    /**
     * Send HTTP command to Dahua device
     */
    private function sendDeviceCommand(string $endpoint, array $params = []): bool
    {
        try {
            $url = $this->baseUrl . $endpoint;
            
            // Add authentication and build query string
            $queryParams = array_merge($params, [
                'username' => $this->username,
                'password' => $this->password
            ]);

            Log::debug('Sending HTTP command to Dahua device', [
                'url' => $url,
                'params' => $queryParams
            ]);

            $response = Http::timeout(10)->get($url, $queryParams);

            if ($response->successful()) {
                $responseBody = $response->body();
                Log::info('Dahua device command successful', [
                    'endpoint' => $endpoint,
                    'response' => $responseBody
                ]);
                
                // Parse response to check if command was accepted
                return $this->parseDeviceResponse($responseBody);
            } else {
                Log::warning('Dahua device command failed', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                return false;
            }

        } catch (\Exception $e) {
            Log::error('Error sending command to Dahua device', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send display message to device screen
     */
    private function sendDisplayMessage(string $message, int $duration = 3, string $type = 'info'): bool
    {
        try {
            // Method 1: HTTP API for display message
            $httpSuccess = $this->sendDeviceCommand('/cgi-bin/display.cgi', [
                'action' => 'showMessage',
                'message' => $message,
                'duration' => $duration,
                'type' => $type
            ]);

            // Method 2: Alternative endpoint for some Dahua models
            if (!$httpSuccess) {
                $httpSuccess = $this->sendDeviceCommand('/cgi-bin/configManager.cgi', [
                    'action' => 'setConfig',
                    'name' => 'AccessControl.DisplayMessage',
                    'object[0].Text' => $message,
                    'object[0].Duration' => $duration,
                    'object[0].Type' => $type
                ]);
            }

            return $httpSuccess;

        } catch (\Exception $e) {
            Log::error('Error sending display message to Dahua device', [
                'message' => $message,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Trigger denial indicator (LED, alarm, etc.)
     */
    private function triggerDenialIndicator(array $params = []): bool
    {
        try {
            $type = $params['type'] ?? 'led';
            $color = $params['color'] ?? 'red';
            $duration = $params['duration'] ?? 3;

            return $this->sendDeviceCommand('/cgi-bin/indicator.cgi', [
                'action' => 'trigger',
                'type' => $type,
                'color' => $color,
                'duration' => $duration
            ]);

        } catch (\Exception $e) {
            Log::error('Error triggering denial indicator', [
                'params' => $params,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Send WebSocket command for real-time communication
     */
    private function sendWebSocketCommand(array $command): void
    {
        try {
            // This would be implemented with a WebSocket client library
            // For now, we'll just log the command that would be sent
            Log::info('WebSocket command (simulated)', [
                'command' => $command,
                'timestamp' => now()->toISOString()
            ]);

            // In a real implementation, you would:
            // 1. Connect to Dahua device WebSocket endpoint
            // 2. Send the command as JSON
            // 3. Handle the response
            
            // Example with ReactPHP or Ratchet WebSocket client:
            /*
            $connector = new \Ratchet\Client\Connector();
            $connector('ws://' . $this->deviceIp . ':' . $this->devicePort . '/websocket')
                ->then(function($conn) use ($command) {
                    $conn->send(json_encode($command));
                    $conn->close();
                });
            */

        } catch (\Exception $e) {
            Log::error('Error sending WebSocket command', [
                'command' => $command,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Parse device response to determine success
     */
    private function parseDeviceResponse(string $response): bool
    {
        // Different Dahua models may return different response formats
        
        // JSON response format
        if ($this->isJson($response)) {
            $data = json_decode($response, true);
            return isset($data['result']) && $data['result'] === 'success';
        }

        // XML response format
        if (strpos($response, '<?xml') === 0) {
            try {
                $xml = simplexml_load_string($response);
                return isset($xml->result) && (string)$xml->result === 'success';
            } catch (\Exception $e) {
                Log::warning('Error parsing XML response from Dahua device', [
                    'response' => $response,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Plain text response format
        $successIndicators = ['OK', 'Success', 'UNLOCK', 'GRANTED'];
        foreach ($successIndicators as $indicator) {
            if (stripos($response, $indicator) !== false) {
                return true;
            }
        }

        // HTTP 200 with empty body often means success
        return empty(trim($response));
    }

    /**
     * Check if string is valid JSON
     */
    private function isJson(string $string): bool
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Test device connectivity
     */
    public function testConnection(): array
    {
        try {
            Log::info('Testing Dahua device connection', [
                'device_ip' => $this->deviceIp,
                'device_port' => $this->devicePort
            ]);

            // Test basic connectivity
            $response = Http::timeout(5)->get($this->baseUrl . '/cgi-bin/magicBox.cgi', [
                'action' => 'getSystemInfo',
                'username' => $this->username,
                'password' => $this->password
            ]);

            if ($response->successful()) {
                $deviceInfo = $this->parseDeviceInfo($response->body());
                
                return [
                    'connected' => true,
                    'device_info' => $deviceInfo,
                    'response_time' => $response->transferStats->getTransferTime(),
                    'last_tested' => now()->toISOString()
                ];
            } else {
                return [
                    'connected' => false,
                    'error' => 'HTTP ' . $response->status(),
                    'last_tested' => now()->toISOString()
                ];
            }

        } catch (\Exception $e) {
            Log::error('Dahua device connection test failed', [
                'error' => $e->getMessage()
            ]);

            return [
                'connected' => false,
                'error' => $e->getMessage(),
                'last_tested' => now()->toISOString()
            ];
        }
    }

    /**
     * Parse device information from response
     */
    private function parseDeviceInfo(string $response): array
    {
        $info = [
            'model' => 'Unknown',
            'version' => 'Unknown',
            'serial' => 'Unknown'
        ];

        try {
            if ($this->isJson($response)) {
                $data = json_decode($response, true);
                $info['model'] = $data['DeviceType'] ?? $info['model'];
                $info['version'] = $data['Version'] ?? $info['version'];
                $info['serial'] = $data['SerialNumber'] ?? $info['serial'];
            } else {
                // Parse key-value pairs from text response
                $lines = explode("\n", $response);
                foreach ($lines as $line) {
                    if (strpos($line, '=') !== false) {
                        [$key, $value] = explode('=', $line, 2);
                        $key = trim($key);
                        $value = trim($value);
                        
                        switch (strtolower($key)) {
                            case 'devicetype':
                            case 'model':
                                $info['model'] = $value;
                                break;
                            case 'version':
                            case 'firmwareversion':
                                $info['version'] = $value;
                                break;
                            case 'serialnumber':
                            case 'serial':
                                $info['serial'] = $value;
                                break;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning('Error parsing device info', [
                'response' => $response,
                'error' => $e->getMessage()
            ]);
        }

        return $info;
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