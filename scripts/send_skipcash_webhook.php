<?php
// One-off script to send a simulated SkipCash webhook to the local app
// Usage: php scripts/send_skipcash_webhook.php TRANSACTION_ID

$transaction = $argv[1] ?? 'SC_1762693239_1';

// Read secret from .env (simple parse)
$envPath = __DIR__ . '/../.env';
$secret = null;
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with($line, 'SKIPCASH_SECRET_KEY=')) {
            $secret = substr($line, strlen('SKIPCASH_SECRET_KEY='));
            break;
        }
    }
}

if (! $secret) {
    echo "SKIPCASH_SECRET_KEY not found in .env. Please set it or pass it in the file.\n";
    exit(1);
}

$payload = [
    'transaction_id' => $transaction,
    'status' => 'completed',
    'failure_reason' => null
];

// Calculate signature over payload (excluding signature field)
$sig = hash_hmac('sha256', json_encode($payload), $secret);
$payload['signature'] = $sig;

$body = json_encode($payload);

$ch = curl_init('http://127.0.0.1:8000/api/v1/webhooks/skipcash');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, $body);

$resp = curl_exec($ch);
$err = curl_error($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "POSTed webhook payload:\n" . $body . "\n\n";
if ($err) {
    echo "cURL error: $err\n";
    exit(1);
}

echo "Response (HTTP $status):\n" . $resp . "\n";
