<?php
// POST simulated SkipCash webhook using PHP streams (avoids external curl/PowerShell quoting issues)
// Usage: php scripts/send_skipcash_webhook_post.php TRANSACTION_ID

require __DIR__ . '/../vendor/autoload.php';

$transaction = $argv[1] ?? 'SC_1762703246_2';

// load secret from .env
$envPath = __DIR__ . '/../.env';
$secret = null;
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, 'SKIPCASH_SECRET_KEY=') === 0) {
            $secret = substr($line, strlen('SKIPCASH_SECRET_KEY='));
            // trim potential surrounding quotes
            $secret = trim($secret, " \t\n\r\0\x0B\"");
            break;
        }
    }
}

if (! $secret) {
    echo "SKIPCASH_SECRET_KEY not found in .env\n";
    exit(1);
}

$payload = [
    'transaction_id' => $transaction,
    'status' => 'completed',
    'failure_reason' => null,
];

$sig = hash_hmac('sha256', json_encode($payload), $secret);
$payload['signature'] = $sig;

$body = json_encode($payload);

$options = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $body,
        'ignore_errors' => true,
        'timeout' => 10
    ]
];

$context = stream_context_create($options);
$url = 'http://127.0.0.1:8000/api/v1/webhooks/skipcash';

echo "POSTing to $url\nPayload: $body\n";

$result = @file_get_contents($url, false, $context);
$http_response = $http_response_header[0] ?? 'No response header';

echo "HTTP response: $http_response\n";
if ($result !== false) {
    echo "Body:\n" . $result . "\n";
} else {
    echo "Request failed.\n";
    if (!empty($http_response_header)) {
        echo "Response headers:\n" . implode("\n", $http_response_header) . "\n";
    }
}
