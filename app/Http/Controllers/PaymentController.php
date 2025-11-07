<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    // Show SkipCash payment page
    public function skipcash($paymentId)
    {
        return view('payment.skipcash', compact('paymentId'));
    }

    // Show payment success page
    public function success($paymentId)
    {
        return view('payment.success', compact('paymentId'));
    }

    // Show payment failure page
    public function failure($paymentId)
    {
        return view('payment.failure', compact('paymentId'));
    }

    // Send SkipCash payment link to user (AJAX)
    public function sendSkipCashLink(Request $request, User $user)
    {
        $baseUrl = rtrim(config('services.skipcash.base_url', 'https://sandbox-api.skipcash.com'), '/');
        $keyId = config('services.skipcash.key_id');
        $secretKey = config('services.skipcash.secret_key');

        // Step 1: Build the payload (all fields, correct order)
        $payload = [
            'uid' => (string) \Str::uuid(),
            'keyId' => $keyId,
            'amount' => number_format($request->input('amount', 15.25), 2, '.', ''),
            'firstName' => $user->first_name ?? ($user->name ?? 'John'),
            'lastName' => $user->last_name ?? 'Doe',
            'phone' => $user->phone ?? '0000000000',
            'email' => $user->email ?? 'john@example.com',
            'street' => $user->street ?? 'Street 1',
            'city' => $user->city ?? 'Doha',
            'state' => $user->state ?? 'QA',
            'country' => $user->country ?? 'QA',
            'postalCode' => $user->postal_code ?? '12345',
            'transactionId' => 'TX-' . \Str::random(10),
            'custom1' => 'LaravelTest',
        ];


        // Step 2: Build data string for HMAC (exact order, skip empty)
        $fieldsOrder = [
            'Uid', 'KeyId', 'Amount', 'FirstName', 'LastName', 'Phone', 'Email',
            'Street', 'City', 'State', 'Country', 'PostalCode', 'TransactionId', 'Custom1'
        ];
        $dataMap = [
            'Uid' => $payload['uid'],
            'KeyId' => $payload['keyId'],
            'Amount' => $payload['amount'],
            'FirstName' => $payload['firstName'],
            'LastName' => $payload['lastName'],
            'Phone' => $payload['phone'],
            'Email' => $payload['email'],
            'Street' => $payload['street'],
            'City' => $payload['city'],
            'State' => $payload['state'],
            'Country' => $payload['country'],
            'PostalCode' => $payload['postalCode'],
            'TransactionId' => $payload['transactionId'],
            'Custom1' => $payload['custom1'],
        ];
        $dataString = collect($fieldsOrder)
            ->filter(fn($key) => !empty($dataMap[$key]))
            ->map(fn($key) => "$key=" . $dataMap[$key])
            ->implode(',');

        // Step 3: Generate HMAC-SHA256 signature and encode in base64
        $signature = base64_encode(hash_hmac('sha256', $dataString, $secretKey, true));

        // Step 4: Send the POST request to /api/v1/payments
        $response = \Http::withHeaders([
            'Authorization' => $signature,
        ])->post($baseUrl . '/api/v1/payments', $payload);

        if ($response->successful()) {
            $paymentUrl = $response->json('resultObj.payUrl')
                ?? ($response->json('resultObj')['payUrl'] ?? null);
            return response()->json(['success' => true, 'url' => $paymentUrl]);
        } else {
            $error = $response->json('errorMessage')
                ?? $response->json('message')
                ?? $response->body();
            \Log::error('SkipCash payment link error', ['response' => $response->body()]);
            return response()->json(['success' => false, 'message' => 'Failed to create payment link: ' . $error], 500);
        }
    }

}
