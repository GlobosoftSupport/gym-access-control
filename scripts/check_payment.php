<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();

$transaction = $argv[1] ?? null;
$id = $argv[1] ?? null;
use App\Models\Payment;

$payment = null;
if ($transaction) {
    $payment = Payment::where('skipcash_transaction_id', $transaction)->first();
}
if (! $payment && is_numeric($id)) {
    $payment = Payment::find($id);
}

if (! $payment) {
    echo "Payment not found\n";
    exit(1);
}

echo json_encode([
    'id' => $payment->id,
    'skipcash_transaction_id' => $payment->skipcash_transaction_id,
    'status' => $payment->status,
    'amount' => $payment->amount,
    'mindbody_synced' => $payment->mindbody_synced ?? false,
    'mindbody_sale_id' => $payment->mindbody_sale_id ?? null,
    'skipcash_response' => $payment->skipcash_response ?? null,
    'mindbody_response' => $payment->mindbody_response ?? null
], JSON_PRETTY_PRINT);
