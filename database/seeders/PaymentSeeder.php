<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\User;
use App\Models\Subscription;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class PaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing users
        $users = User::all();
        
        if ($users->isEmpty()) {
            $this->command->error('No users found. Please run the user seeder first.');
            return;
        }

        $paymentTypes = ['subscription', 'day_pass', 'late_fee', 'registration'];
        $paymentStatuses = ['completed', 'pending', 'failed', 'refunded'];
        $paymentMethods = ['skipcash', 'credit_card', 'cash'];

        foreach ($users as $user) {
            // Create 2-5 payments per user
            $paymentCount = rand(2, 5);
            
            for ($i = 0; $i < $paymentCount; $i++) {
                $status = $paymentStatuses[array_rand($paymentStatuses)];
                $type = $paymentTypes[array_rand($paymentTypes)];
                $method = $paymentMethods[array_rand($paymentMethods)];
                
                // Set amount based on type
                $amount = match($type) {
                    'subscription' => [29.99, 49.99, 79.99][array_rand([29.99, 49.99, 79.99])],
                    'day_pass' => 15.00,
                    'registration' => 199.99,
                    'late_fee' => 10.00,
                    default => 29.99
                };

                $createdAt = Carbon::now()->subDays(rand(1, 90));
                $paidAt = $status === 'completed' ? $createdAt->copy()->addMinutes(rand(1, 30)) : null;

                // Random MindBody sync status
                $mindBodySynced = $status === 'completed' && rand(0, 100) < 70; // 70% chance if completed
                $mindBodyError = null;
                
                if (!$mindBodySynced && $status === 'completed' && rand(0, 100) < 20) {
                    $mindBodyError = collect([
                        'Client not found in MindBody',
                        'Payment method not accepted',
                        'API rate limit exceeded',
                        'Invalid subscription type',
                        'Network timeout'
                    ])->random();
                }

                $payment = Payment::create([
                    'user_id' => $user->id,
                    'skipcash_transaction_id' => 'TXN_' . time() . '_' . rand(1000, 9999) . '_' . $user->id,
                    'mindbody_payment_id' => $mindBodySynced ? 'MB_' . rand(100000, 999999) : null,
                    'mindbody_sale_id' => $mindBodySynced ? 'SALE_' . rand(100000, 999999) : null,
                    'mindbody_receipt_id' => $mindBodySynced ? 'RCP_' . rand(100000, 999999) : null,
                    'mindbody_synced' => $mindBodySynced,
                    'mindbody_synced_at' => $mindBodySynced ? $paidAt?->copy()->addMinutes(rand(1, 10)) : null,
                    'mindbody_error' => $mindBodyError,
                    'amount' => $amount,
                    'currency' => 'USD',
                    'type' => $type,
                    'status' => $status,
                    'payment_method' => $method,
                    'description' => $this->getPaymentDescription($type, $amount),
                    'paid_at' => $paidAt,
                    'refunded_at' => $status === 'refunded' ? $paidAt?->copy()->addDays(rand(1, 7)) : null,
                    'refund_amount' => $status === 'refunded' ? $amount : null,
                    'failure_reason' => $status === 'failed' ? collect([
                        'Insufficient funds',
                        'Invalid card',
                        'Payment declined',
                        'Network error'
                    ])->random() : null,
                    'skipcash_response' => [
                        'transaction_id' => 'TXN_' . time() . '_' . rand(1000, 9999),
                        'status' => $status,
                        'payment_method' => $method,
                        'timestamp' => $createdAt->toISOString()
                    ],
                    'mindbody_response' => $mindBodySynced ? [
                        'sale_id' => 'SALE_' . rand(100000, 999999),
                        'receipt_id' => 'RCP_' . rand(100000, 999999),
                        'status' => 'completed',
                        'client_id' => $user->mindbody_id,
                        'timestamp' => $paidAt?->toISOString()
                    ] : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt
                ]);

                // Create subscription for subscription payments
                if ($type === 'subscription' && $status === 'completed') {
                    $planName = match($amount) {
                        29.99 => 'Basic Monthly',
                        49.99 => 'Premium Monthly',
                        79.99 => 'VIP Monthly',
                        default => 'Basic Monthly'
                    };

                    $membershipType = match($amount) {
                        29.99 => 'basic',
                        49.99 => 'premium',
                        79.99 => 'vip',
                        default => 'basic'
                    };

                    $subscription = Subscription::create([
                        'user_id' => $user->id,
                        'plan_name' => $planName,
                        'membership_type' => $membershipType,
                        'amount' => $amount,
                        'status' => 'active',
                        'start_date' => $paidAt,
                        'end_date' => $paidAt?->copy()->addMonth(),
                        'auto_renew' => true,
                        'payment_method' => $method,
                        'external_id' => $mindBodySynced ? 'SUB_' . rand(100000, 999999) : null
                    ]);

                    $payment->update(['subscription_id' => $subscription->id]);
                }
            }
        }

        $this->command->info('Payment seeder completed successfully!');
        $this->command->info('Created payments for ' . $users->count() . ' users');
    }

    private function getPaymentDescription(string $type, float $amount): string
    {
        return match($type) {
            'subscription' => match($amount) {
                29.99 => 'Basic Monthly Membership - Full gym access',
                49.99 => 'Premium Monthly Membership - Gym + classes',
                79.99 => 'VIP Monthly Membership - All access + personal training',
                default => 'Monthly Membership'
            },
            'day_pass' => 'Single day gym access pass',
            'registration' => 'Annual membership registration fee',
            'late_fee' => 'Late payment penalty fee',
            default => ucfirst($type) . ' payment'
        };
    }
}
