<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpenPath Webhook Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .test-section { margin: 20px 0; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
        button { padding: 10px 20px; margin: 5px; background: #007bff; color: white; border: none; border-radius: 3px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .result { margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 3px; white-space: pre-wrap; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <h1>OpenPath Webhook Integration Test</h1>
    
    <div class="test-section">
        <h3>Test 1: Valid User with Active Subscription</h3>
        <p>This should grant access to John Doe (OpenPath ID: 123456) who has an active premium subscription.</p>
        <button onclick="testValidUser()">Test Valid User Access</button>
        <div id="result1" class="result"></div>
    </div>
    
    <div class="test-section">
        <h3>Test 2: User with Expired/No Subscription</h3>
        <p>This should deny access and return a SkipCash payment link.</p>
        <button onclick="testExpiredUser()">Test Expired Subscription</button>
        <div id="result2" class="result"></div>
    </div>
    
    <div class="test-section">
        <h3>Test 3: Unknown User</h3>
        <p>This should deny access for unknown OpenPath user.</p>
        <button onclick="testUnknownUser()">Test Unknown User</button>
        <div id="result3" class="result"></div>
    </div>

    <script>
        async function testValidUser() {
            const webhookData = {
                event: "entry.unlocked",
                timestamp: Math.floor(Date.now() / 1000),
                data: {
                    status: 200,
                    zoneIds: [1111],
                    entryIds: [2222],
                    org: {
                        id: 123,
                        name: "Test Gym Corp",
                        opal: "opal:prod:helium:alpha:123:org:123"
                    },
                    siteIds: [5555],
                    userId: "123456", // John Doe's OpenPath ID
                    requestStatusDetail: "SUCCESS__ACCESS_GRANTED",
                    orgId: 123,
                    proximityOtp: "8055368", // John's card ID
                    requestId: "TEST_" + Date.now(),
                    connectionType: "WIFI",
                    requestType: "two-factor",
                    entries: [{
                        entryStateCode: "convenience",
                        opal: "opal:prod:helium:alpha:123:entry:2222",
                        siteId: 5555,
                        zoneId: 1111,
                        name: "Main Gym Entrance",
                        id: 2222
                    }],
                    userOpal: "opal:prod:helium:alpha:123:user:123456",
                    requestTimestamp: Math.floor(Date.now() / 1000)
                }
            };

            await makeWebhookCall(webhookData, 'result1');
        }

        async function testExpiredUser() {
            const webhookData = {
                event: "entry.unlocked",
                timestamp: Math.floor(Date.now() / 1000),
                data: {
                    status: 200,
                    zoneIds: [1111],
                    entryIds: [2222],
                    userId: "OP_002", // Jane Smith - will create expired subscription scenario
                    requestStatusDetail: "SUCCESS__ACCESS_GRANTED",
                    proximityOtp: "CARD_002",
                    requestId: "TEST_EXPIRED_" + Date.now(),
                    connectionType: "WIFI",
                    requestType: "two-factor",
                    entries: [{
                        name: "Main Gym Entrance",
                        id: 2222
                    }],
                    requestTimestamp: Math.floor(Date.now() / 1000)
                }
            };

            await makeWebhookCall(webhookData, 'result2');
        }

        async function testUnknownUser() {
            const webhookData = {
                event: "entry.unlocked",
                timestamp: Math.floor(Date.now() / 1000),
                data: {
                    status: 200,
                    userId: "UNKNOWN_USER_999",
                    requestStatusDetail: "SUCCESS__ACCESS_GRANTED",
                    requestId: "TEST_UNKNOWN_" + Date.now(),
                    entries: [{
                        name: "Main Gym Entrance",
                        id: 2222
                    }],
                    requestTimestamp: Math.floor(Date.now() / 1000)
                }
            };

            await makeWebhookCall(webhookData, 'result3');
        }

        async function makeWebhookCall(data, resultId) {
            const resultDiv = document.getElementById(resultId);
            resultDiv.textContent = 'Testing...';
            resultDiv.className = 'result';

            try {
                const response = await fetch('/api/v1/webhooks/openpath', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(data)
                });

                const result = await response.json();
                resultDiv.textContent = JSON.stringify(result, null, 2);
                resultDiv.className = 'result ' + (result.access_granted ? 'success' : 'error');
            } catch (error) {
                resultDiv.textContent = 'Error: ' + error.message;
                resultDiv.className = 'result error';
            }
        }
    </script>
</body>
</html>