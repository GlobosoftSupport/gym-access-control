<?php

// One-off test runner to invoke the SyncMindBodyToSkipCash middleware directly
// Usage: php scripts/test_mindbody_skipcash.php

require __DIR__ . '/../vendor/autoload.php';

// Bootstrap the application
$app = require_once __DIR__ . '/../bootstrap/app.php';

// Bootstrap the framework for non-HTTP execution (facades, config, etc.)
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();

use Illuminate\Http\Request;

// Prepare test payload (matches what MindBody would send)
$payload = [
    'client_id' => 'MB_001',
    'amount' => 49.99,
    'currency' => 'USD',
    'description' => 'Test payment from MindBody (script)',
    'type' => 'subscription'
];

$request = Request::create('/api/v1/webhooks/mindbody/payment-request', 'POST', $payload);

// Instantiate middleware and run it
$middleware = new App\Http\Middleware\SyncMindBodyToSkipCash();

// Ensure a local user exists with the MindBody client id used in the payload
$mindbodyId = $payload['client_id'];
$userModel = new App\Models\User();
$user = App\Models\User::where('mindbody_id', $mindbodyId)->first();
if (! $user) {
    $user = App\Models\User::create([
        'name' => 'Test User MB001',
        'email' => 'test_mb001+' . time() . '@example.com',
        'password' => bcrypt('secret'),
        'mindbody_id' => $mindbodyId,
        'status' => 'active',
        'is_active' => true
    ]);
    echo "Created test user id={$user->id}\n";
}

$response = $middleware->handle($request, function ($req) {
    return response()->json(['noop' => true]);
});

// Print response
echo $response->getContent() . PHP_EOL;
