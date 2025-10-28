<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Subscription;
use App\Models\Payment;
use App\Models\AccessLog;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create test users
        $users = [
            [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'password' => bcrypt('password'),
                'phone' => '+1234567890',
                'membership_id' => 'GYM001',
                'member_id' => 'GYM001',
                'mindbody_id' => 'MB_001',
                'openpath_user_id' => '123456', // This matches our test webhook
                'access_card_id' => '8055368', // This matches test proximityOtp
                'face_recognition_id' => 'FACE_001',
                'membership_type' => 'premium',
                'status' => 'active',
                'is_active' => true,
                'is_admin' => false,
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'jane@example.com',
                'password' => bcrypt('password'),
                'phone' => '+1234567891',
                'membership_id' => 'GYM002',
                'member_id' => 'GYM002',
                'mindbody_id' => 'MB_002',
                'openpath_user_id' => 'OP_002',
                'access_card_id' => 'CARD_002',
                'face_recognition_id' => 'FACE_002',
                'membership_type' => 'basic',
                'status' => 'active',
                'is_active' => true,
                'is_admin' => false,
            ],
            [
                'name' => 'Mike Johnson',
                'email' => 'mike@example.com',
                'password' => bcrypt('password'),
                'phone' => '+1234567892',
                'membership_id' => 'GYM003',
                'member_id' => 'GYM003',
                'mindbody_id' => 'MB_003',
                'openpath_user_id' => 'OP_003',
                'access_card_id' => 'CARD_003',
                'membership_type' => 'vip',
                'status' => 'inactive',
                'is_active' => false,
                'is_admin' => false,
            ],
            [
                'name' => 'Sarah Wilson',
                'email' => 'sarah@example.com',
                'password' => bcrypt('password'),
                'phone' => '+1234567893',
                'membership_id' => 'GYM004',
                'member_id' => 'GYM004',
                'mindbody_id' => 'MB_004',
                'access_card_id' => 'CARD_004',
                'membership_type' => 'basic',
                'status' => 'active',
                'is_active' => true,
                'is_admin' => false,
            ],
            [
                'name' => 'Admin User',
                'email' => 'admin@gym.local',
                'password' => bcrypt('admin123'),
                'phone' => '+1234567899',
                'membership_id' => 'ADMIN001',
                'member_id' => 'ADMIN001',
                'membership_type' => 'vip',
                'status' => 'active',
                'is_active' => true,
                'is_admin' => true,
            ],
        ];

        foreach ($users as $userData) {
            $user = User::create($userData);

            // Create subscriptions for active users (except admin)
            if ($user->status === 'active' && !$user->is_admin) {
                $subscription = Subscription::create([
                    'user_id' => $user->id,
                    'mindbody_subscription_id' => 'SUB_' . $user->id,
                    'membership_type' => $user->id <= 2 ? 'monthly' : 'student',
                    'status' => $user->id === 4 ? 'expired' : 'active',
                    'monthly_fee' => $user->id <= 2 ? 99.99 : 69.99,
                    'start_date' => now()->subDays(30),
                    'end_date' => $user->id === 4 ? now()->subDays(5) : now()->addDays(30),
                    'next_billing_date' => now()->addDays(30),
                    'billing_day' => 1,
                    'auto_renew' => true,
                    'payment_method' => 'skipcash',
                    'last_synced_at' => now(),
                ]);

                // Create payment records
                Payment::create([
                    'user_id' => $user->id,
                    'subscription_id' => $subscription->id,
                    'skipcash_transaction_id' => 'SC_' . time() . '_' . $user->id,
                    'amount' => $subscription->monthly_fee,
                    'currency' => 'USD',
                    'type' => 'subscription',
                    'status' => 'completed',
                    'payment_method' => 'skipcash',
                    'paid_at' => now()->subDays(30),
                    'description' => 'Monthly gym subscription',
                ]);
            }

            // Create access logs for active users
            if ($user->status === 'active' && !$user->is_admin) {
                $accessMethods = ['openpath', 'face_recognition'];
                $accessTypes = ['punch_in', 'punch_out'];
                $locations = ['main_entrance', 'gym_floor', 'locker_room'];

                // Create random access logs for the past 7 days
                for ($i = 0; $i < rand(10, 30); $i++) {
                    $createdAt = now()->subDays(rand(0, 7))->subHours(rand(0, 23))->subMinutes(rand(0, 59));
                    $method = $accessMethods[array_rand($accessMethods)];
                    $type = $accessTypes[array_rand($accessTypes)];
                    $location = $locations[array_rand($locations)];
                    
                    // 90% success rate for active users with valid subscriptions
                    $hasValidSubscription = $user->subscription && $user->subscription->isActive();
                    $status = ($hasValidSubscription && rand(1, 100) <= 90) ? 'granted' : 'denied';
                    
                    AccessLog::create([
                        'user_id' => $user->id,
                        'membership_id' => $user->membership_id,
                        'access_type' => $type,
                        'access_method' => $method,
                        'status' => $status,
                        'reason' => $status === 'granted' ? 'Valid subscription' : 'Subscription expired',
                        'device_id' => $method === 'openpath' ? 'openpath_main' : 'dahua_main',
                        'location' => $location,
                        'subscription_valid' => $hasValidSubscription,
                        'mindbody_check_result' => $hasValidSubscription ? 'active' : 'expired',
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);
                }
            }
        }

        // Create some payment records for revenue data
        $revenueUsers = User::where('is_admin', false)->get();
        foreach ($revenueUsers as $user) {
            // Create additional payments for the last 30 days
            for ($i = 0; $i < rand(1, 3); $i++) {
                $createdAt = now()->subDays(rand(0, 30));
                $types = ['subscription', 'day_pass'];
                $type = $types[array_rand($types)];
                $amount = $type === 'subscription' ? 99.99 : 15.99;
                
                Payment::create([
                    'user_id' => $user->id,
                    'subscription_id' => $user->subscription?->id,
                    'skipcash_transaction_id' => 'SC_' . time() . '_' . $user->id . '_' . $i,
                    'amount' => $amount,
                    'currency' => 'USD',
                    'type' => $type,
                    'status' => rand(1, 100) <= 95 ? 'completed' : 'failed',
                    'payment_method' => 'skipcash',
                    'paid_at' => $createdAt,
                    'description' => $type === 'subscription' ? 'Monthly subscription' : 'Day pass',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }

        $this->command->info('Test data created successfully!');
        $this->command->info('Users: ' . User::count());
        $this->command->info('Subscriptions: ' . Subscription::count());
        $this->command->info('Payments: ' . Payment::count());
        $this->command->info('Access Logs: ' . AccessLog::count());
    }
}
