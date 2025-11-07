<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dahua Face Recognition Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .container {
            max-width: 900px;
        }
        .test-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .title {
            font-family: 'Orbitron', monospace;
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        .subtitle {
            opacity: 0.9;
            margin-top: 10px;
        }
        .test-section {
            padding: 30px;
        }
        .user-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .user-card:hover {
            border-color: #0d6efd;
            box-shadow: 0 5px 15px rgba(13,110,253,0.2);
        }
        .user-card.selected {
            border-color: #0d6efd;
            background-color: #f8f9fa;
        }
        .face-preview {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 18px;
            margin-right: 15px;
        }
        .btn-test {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-test:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102,126,234,0.4);
            color: white;
        }
        .result-area {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            min-height: 200px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            white-space: pre-wrap;
            overflow-y: auto;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8d7da; color: #721c24; }
        .device-simulator {
            background: #2c2c2c;
            color: #00ff00;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            font-family: 'Courier New', monospace;
            border: 2px solid #444;
        }
        .device-screen {
            background: #000;
            color: #0f0;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
            font-size: 16px;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="test-card">
            <div class="header">
                <h1 class="title">
                    <i class="fas fa-user-circle me-3"></i>
                    Dahua Face Recognition Test
                </h1>
                <p class="subtitle">Simulate face recognition events and test MindBody integration</p>
            </div>

            <div class="test-section">
                <div class="row">
                    <!-- Test Users -->
                    <div class="col-md-6">
                        <h5><i class="fas fa-users me-2"></i>Select Test User</h5>
                        <div id="usersList">
                            <div class="user-card" data-user-id="2" data-face-id="FACE_001">
                                <div class="d-flex align-items-center">
                                    <div class="face-preview">JD</div>
                                    <div>
                                        <h6 class="mb-1">John Doe</h6>
                                        <small class="text-muted">Face ID: FACE_001</small>
                                        <span class="status-badge status-active">Active</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="user-card" data-user-id="3" data-face-id="FACE_002">
                                <div class="d-flex align-items-center">
                                    <div class="face-preview">JS</div>
                                    <div>
                                        <h6 class="mb-1">Jane Smith</h6>
                                        <small class="text-muted">Face ID: FACE_002</small>
                                        <span class="status-badge status-active">Active</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="user-card" data-user-id="4" data-face-id="FACE_003">
                                <div class="d-flex align-items-center">
                                    <div class="face-preview">MJ</div>
                                    <div>
                                        <h6 class="mb-1">Mike Johnson</h6>
                                        <small class="text-muted">Face ID: FACE_003</small>
                                        <span class="status-badge status-inactive">Inactive</span>
                                    </div>
                                </div>
                            </div>

                            <div class="user-card" data-user-id="999" data-face-id="FACE_UNKNOWN">
                                <div class="d-flex align-items-center">
                                    <div class="face-preview">?</div>
                                    <div>
                                        <h6 class="mb-1">Unknown Person</h6>
                                        <small class="text-muted">Face ID: FACE_UNKNOWN</small>
                                        <span class="status-badge status-inactive">Unregistered</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <h6>Test Scenarios</h6>
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-outline-success btn-sm" onclick="testValidAccess()">
                                    <i class="fas fa-check"></i> Valid Access
                                </button>
                                <button class="btn btn-outline-warning btn-sm" onclick="testExpiredMembership()">
                                    <i class="fas fa-clock"></i> Expired Membership
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="testUnknownFace()">
                                    <i class="fas fa-times"></i> Unknown Face
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Device Simulator -->
                    <div class="col-md-6">
                        <h5><i class="fas fa-camera me-2"></i>Dahua Device Simulator</h5>
                        <div class="device-simulator">
                            <div class="text-center mb-2">
                                <strong>Dahua DHI-ASI1214A</strong><br>
                                <small>IP: 192.168.1.100</small>
                            </div>
                            <div class="device-screen" id="deviceScreen">
                                Ready for face recognition...
                            </div>
                            <div class="text-center mt-2">
                                <button class="btn btn-test" onclick="simulateFaceRecognition()" id="testBtn">
                                    <i class="fas fa-user-check me-2"></i>Simulate Face Recognition
                                </button>
                            </div>
                        </div>

                        <div class="mt-3">
                            <h6>Test Configuration</h6>
                            <div class="mb-2">
                                <label class="form-label">Confidence Level</label>
                                <select class="form-select form-select-sm" id="confidenceLevel">
                                    <option value="95">95% (High)</option>
                                    <option value="85">85% (Medium)</option>
                                    <option value="70">70% (Low)</option>
                                    <option value="50">50% (Very Low)</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Entry Point</label>
                                <select class="form-select form-select-sm" id="entryPoint">
                                    <option value="Main Entrance">Main Entrance</option>
                                    <option value="Side Door">Side Door</option>
                                    <option value="Gym Floor">Gym Floor</option>
                                    <option value="Locker Room">Locker Room</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Results -->
                <div class="row mt-4">
                    <div class="col-12">
                        <h5><i class="fas fa-terminal me-2"></i>Test Results & Logs</h5>
                        <div class="result-area" id="resultArea">No tests run yet. Click "Simulate Face Recognition" to start testing.</div>
                        
                        <div class="mt-3 text-center">
                            <button class="btn btn-outline-secondary" onclick="clearResults()">
                                <i class="fas fa-trash me-1"></i>Clear Results
                            </button>
                            <button class="btn btn-outline-info ms-2" onclick="showApiDocs()">
                                <i class="fas fa-book me-1"></i>API Documentation
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- API Documentation Modal -->
    <div class="modal fade" id="apiDocsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Dahua Face Recognition API</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>Webhook Endpoint</h6>
                    <code>POST /api/v1/webhooks/dahua/face-recognition</code>
                    
                    <h6 class="mt-3">Request Format</h6>
                    <pre class="bg-light p-3 rounded"><code>{
  "Event": "FaceRecognition",
  "FaceRecognition": {
    "PersonId": "FACE_001",
    "Confidence": 95,
    "FaceTemplate": "base64_encoded_template",
    "ImageUrl": "http://device/snapshots/face.jpg"
  },
  "DeviceId": "192.168.1.100",
  "DoorName": "Main Entrance",
  "Timestamp": "2025-10-29T10:30:00Z"
}</code></pre>

                    <h6 class="mt-3">Response Format</h6>
                    <pre class="bg-light p-3 rounded"><code>{
  "result": "success|denied",
  "action": "ALLOW|DENY",
  "message": "Access granted|Access denied",
  "timestamp": "2025-10-29T10:30:00Z"
}</code></pre>

                    <h6 class="mt-3">Integration Flow</h6>
                    <ol>
                        <li>Dahua device detects face and sends webhook</li>
                        <li>System looks up user by face recognition ID</li>
                        <li>Validates user status and subscription with MindBody</li>
                        <li>Grants/denies access and logs the attempt</li>
                        <li>Sends response back to device</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedUser = null;

        // User selection
        document.querySelectorAll('.user-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.user-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                selectedUser = {
                    id: card.dataset.userId,
                    faceId: card.dataset.faceId,
                    name: card.querySelector('h6').textContent
                };
                updateDeviceScreen(`Selected: ${selectedUser.name}`);
            });
        });

        // Preset test scenarios
        function testValidAccess() {
            document.querySelector('[data-face-id="FACE_001"]').click();
            setTimeout(simulateFaceRecognition, 500);
        }

        function testExpiredMembership() {
            document.querySelector('[data-face-id="FACE_003"]').click();
            setTimeout(simulateFaceRecognition, 500);
        }

        function testUnknownFace() {
            document.querySelector('[data-face-id="FACE_UNKNOWN"]').click();
            setTimeout(simulateFaceRecognition, 500);
        }

        // Simulate face recognition
        async function simulateFaceRecognition() {
            if (!selectedUser) {
                alert('Please select a user first');
                return;
            }

            const testBtn = document.getElementById('testBtn');
            const deviceScreen = document.getElementById('deviceScreen');
            
            // UI feedback
            testBtn.classList.add('loading');
            testBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            updateDeviceScreen('Face detected... Processing...');

            try {
                const confidence = document.getElementById('confidenceLevel').value;
                const entryPoint = document.getElementById('entryPoint').value;

                // Build webhook payload
                const payload = {
                    Event: "FaceRecognition",
                    FaceRecognition: {
                        PersonId: selectedUser.faceId,
                        Confidence: parseInt(confidence),
                        FaceTemplate: "mock_base64_template_data",
                        ImageUrl: `http://192.168.1.100/snapshots/face_${Date.now()}.jpg`
                    },
                    DeviceId: "192.168.1.100",
                    DoorName: entryPoint,
                    Timestamp: new Date().toISOString(),
                    // Alternative format support
                    PersonId: selectedUser.faceId,
                    Confidence: parseInt(confidence)
                };

                logResult(`🔄 Sending face recognition webhook for ${selectedUser.name}...`);
                logResult(`📡 Payload: ${JSON.stringify(payload, null, 2)}`);

                // Send webhook request
                const response = await fetch('/api/v1/webhooks/dahua/face-recognition', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify(payload)
                });

                const result = await response.json();
                
                logResult(`📥 Response (${response.status}): ${JSON.stringify(result, null, 2)}`);

                // Update device screen based on response
                if (result.action === 'ALLOW') {
                    updateDeviceScreen('✅ ACCESS GRANTED\n' + result.message, '#00ff00');
                    setTimeout(() => updateDeviceScreen('Door unlocked for 5 seconds...'), 1000);
                } else {
                    updateDeviceScreen('❌ ACCESS DENIED\n' + result.message, '#ff0000');
                }

                // Log the integration flow
                logResult(`\n🔄 Integration Flow:`);
                logResult(`1. ✅ Face recognition webhook received`);
                logResult(`2. ${selectedUser.faceId === 'FACE_UNKNOWN' ? '❌' : '✅'} User lookup by face ID`);
                logResult(`3. ${result.action === 'ALLOW' ? '✅' : '❌'} MindBody subscription validation`);
                logResult(`4. ✅ Access decision: ${result.action}`);
                logResult(`5. ✅ Device response sent`);

            } catch (error) {
                logResult(`❌ Error: ${error.message}`);
                updateDeviceScreen('ERROR\nSystem unavailable', '#ff0000');
            } finally {
                // Reset UI
                testBtn.classList.remove('loading');
                testBtn.innerHTML = '<i class="fas fa-user-check me-2"></i>Simulate Face Recognition';
                
                setTimeout(() => {
                    updateDeviceScreen('Ready for face recognition...');
                }, 5000);
            }
        }

        function updateDeviceScreen(message, color = '#00ff00') {
            const screen = document.getElementById('deviceScreen');
            screen.textContent = message;
            screen.style.color = color;
        }

        function logResult(message) {
            const resultArea = document.getElementById('resultArea');
            const timestamp = new Date().toLocaleTimeString();
            resultArea.textContent += `[${timestamp}] ${message}\n`;
            resultArea.scrollTop = resultArea.scrollHeight;
        }

        function clearResults() {
            document.getElementById('resultArea').textContent = 'Results cleared. Ready for new tests.';
            updateDeviceScreen('Ready for face recognition...');
        }

        function showApiDocs() {
            new bootstrap.Modal(document.getElementById('apiDocsModal')).show();
        }

        // Auto-select first user on load
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelector('.user-card').click();
        });
    </script>
</body>
</html>