<?php

namespace App\Services;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class MindBodyService
{
    protected $baseUrl;
    protected $apiKey;
    protected $username;
    protected $password;
    protected $siteId;

    public function __construct()
    {
        $this->baseUrl = config('services.mindbody.base_url', 'https://api.mindbodyonline.com');
        $this->apiKey = config('services.mindbody.api_key');
        $this->username = config('services.mindbody.username');
        $this->password = config('services.mindbody.password');
        $this->siteId = config('services.mindbody.site_id');
    }

    /**
     * Check user subscription status in real-time
     */
    public function checkUserSubscription(string $mindBodyUserId): array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                throw new \Exception('Failed to get MindBody access token');
            }

            Log::info('Checking MindBody subscription', ['user_id' => $mindBodyUserId]);

            // Get client information
            $clientResponse = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->get($this->baseUrl . '/public/v6/client/clients', [
                'ClientIds' => [$mindBodyUserId],
                'CrossRegionalLookup' => true
            ]);

            if (!$clientResponse->successful()) {
                Log::error('MindBody client lookup failed', [
                    'user_id' => $mindBodyUserId,
                    'status' => $clientResponse->status(),
                    'response' => $clientResponse->body()
                ]);
                return $this->getMockSubscriptionStatus($mindBodyUserId, false);
            }

            $clientData = $clientResponse->json();
            $clients = $clientData['Clients'] ?? [];

            if (empty($clients)) {
                Log::warning('MindBody client not found', ['user_id' => $mindBodyUserId]);
                return [
                    'active' => false,
                    'expired' => true,
                    'reason' => 'Client not found in MindBody',
                    'renewal_amount' => 50.00
                ];
            }

            $client = $clients[0];
            $clientId = $client['Id'];

            // Check client contracts/memberships
            $contractsResponse = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->get($this->baseUrl . '/public/v6/client/clientcontracts', [
                'ClientId' => $clientId,
                'CrossRegionalLookup' => true
            ]);

            if (!$contractsResponse->successful()) {
                Log::error('MindBody contracts lookup failed', [
                    'client_id' => $clientId,
                    'status' => $contractsResponse->status()
                ]);
                return $this->getMockSubscriptionStatus($mindBodyUserId, false);
            }

            $contractsData = $contractsResponse->json();
            $contracts = $contractsData['Contracts'] ?? [];

            // Find active contracts
            $activeContracts = array_filter($contracts, function($contract) {
                $endDate = $contract['EndDate'] ?? null;
                $isActive = $contract['IsActive'] ?? false;
                
                if (!$isActive) {
                    return false;
                }

                if ($endDate) {
                    return Carbon::parse($endDate)->isFuture();
                }

                return true;
            });

            if (!empty($activeContracts)) {
                $activeContract = reset($activeContracts);
                
                Log::info('Active MindBody subscription found', [
                    'client_id' => $clientId,
                    'contract_id' => $activeContract['Id'],
                    'end_date' => $activeContract['EndDate'] ?? 'No end date'
                ]);

                return [
                    'active' => true,
                    'subscription_id' => $activeContract['Id'],
                    'plan' => $activeContract['ContractName'] ?? 'Standard Plan',
                    'start_date' => $activeContract['StartDate'] ? Carbon::parse($activeContract['StartDate']) : null,
                    'expires_at' => $activeContract['EndDate'] ? Carbon::parse($activeContract['EndDate']) : null,
                    'amount' => $activeContract['ContractPrice'] ?? 0,
                    'auto_renew' => $activeContract['AutoPay'] ?? false,
                    'remaining_sessions' => $activeContract['RemainingSessions'] ?? null,
                    'client_data' => $client
                ];
            }

            // Check for expired contracts
            $hasExpiredContracts = !empty(array_filter($contracts, function($contract) {
                $endDate = $contract['EndDate'] ?? null;
                return $endDate && Carbon::parse($endDate)->isPast();
            }));

            if ($hasExpiredContracts) {
                $expiredContract = array_filter($contracts, function($contract) {
                    $endDate = $contract['EndDate'] ?? null;
                    return $endDate && Carbon::parse($endDate)->isPast();
                });
                $lastExpired = reset($expiredContract);

                return [
                    'active' => false,
                    'expired' => true,
                    'reason' => 'Subscription expired on ' . Carbon::parse($lastExpired['EndDate'])->format('M j, Y'),
                    'renewal_amount' => $lastExpired['ContractPrice'] ?? 50.00,
                    'last_plan' => $lastExpired['ContractName'] ?? 'Standard Plan'
                ];
            }

            return [
                'active' => false,
                'expired' => false,
                'reason' => 'No active subscription found',
                'renewal_amount' => 50.00
            ];

        } catch (\Exception $e) {
            Log::error('Error checking MindBody subscription', [
                'user_id' => $mindBodyUserId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Return mock data for development
            return $this->getMockSubscriptionStatus($mindBodyUserId, true);
        }
    }

    /**
     * Get client visits for activity tracking
     */
    public function getClientVisits(string $mindBodyUserId, int $days = 30): array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                return [];
            }

            $startDate = Carbon::now()->subDays($days)->toISOString();
            $endDate = Carbon::now()->toISOString();

            $response = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->get($this->baseUrl . '/public/v6/client/visits', [
                'ClientId' => $mindBodyUserId,
                'StartDate' => $startDate,
                'EndDate' => $endDate
            ]);

            if ($response->successful()) {
                return $response->json()['Visits'] ?? [];
            }

            return [];

        } catch (\Exception $e) {
            Log::error('Error getting MindBody visits', [
                'user_id' => $mindBodyUserId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Sync user data from MindBody
     */
    public function syncUserData(string $mindBodyUserId): ?array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                return null;
            }

            $response = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->get($this->baseUrl . '/public/v6/client/clients', [
                'ClientIds' => [$mindBodyUserId]
            ]);

            if ($response->successful()) {
                $clients = $response->json()['Clients'] ?? [];
                return !empty($clients) ? $clients[0] : null;
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Error syncing MindBody user data', [
                'user_id' => $mindBodyUserId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Get mock subscription status for development/testing
     */
    private function getMockSubscriptionStatus(string $mindBodyUserId, bool $forceActive = false): array
    {
        // For development - return realistic mock data
        $mockStatuses = [
            'MB_001' => [
                'active' => true,
                'subscription_id' => 'CONTRACT_001',
                'plan' => 'Premium Monthly',
                'start_date' => Carbon::now()->subMonths(2),
                'expires_at' => Carbon::now()->addMonth(),
                'amount' => 79.99,
                'auto_renew' => true,
                'remaining_sessions' => null
            ],
            'MB_002' => [
                'active' => true,
                'subscription_id' => 'CONTRACT_002',
                'plan' => 'Basic Monthly',
                'start_date' => Carbon::now()->subMonth(),
                'expires_at' => Carbon::now()->addDays(15),
                'amount' => 49.99,
                'auto_renew' => false,
                'remaining_sessions' => null
            ],
            'MB_003' => [
                'active' => false,
                'expired' => true,
                'reason' => 'Subscription expired on ' . Carbon::now()->subDays(5)->format('M j, Y'),
                'renewal_amount' => 59.99,
                'last_plan' => 'VIP Monthly'
            ]
        ];

        if ($forceActive) {
            return [
                'active' => true,
                'subscription_id' => 'MOCK_' . $mindBodyUserId,
                'plan' => 'Development Plan',
                'start_date' => Carbon::now()->subMonth(),
                'expires_at' => Carbon::now()->addMonth(),
                'amount' => 50.00,
                'auto_renew' => false,
                'remaining_sessions' => null
            ];
        }

        return $mockStatuses[$mindBodyUserId] ?? [
            'active' => false,
            'expired' => false,
            'reason' => 'No subscription found',
            'renewal_amount' => 50.00
        ];
    }

    /**
     * Get access token for MindBody API.
     */
    protected function getAccessToken(): ?string
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'API-Key' => $this->apiKey,
            ])->post($this->baseUrl . '/public/v6/usertoken/issue', [
                'Username' => $this->username,
                'Password' => $this->password,
            ]);

            if ($response->successful()) {
                return $response->json()['AccessToken'] ?? null;
            }

            Log::error('MindBody token request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('MindBody token request exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check user's subscription status in MindBody.
     */
    public function checkSubscription(User $user): array
    {
        try {
            // For now, return mock data since we don't have real MindBody integration
            // In production, this would make actual API calls to MindBody
            
            // Check if user has an active subscription in our database
            $subscription = $user->subscription;
            
            if (!$subscription) {
                return [
                    'valid' => false,
                    'status' => 'no_subscription',
                    'reason' => 'No active subscription',
                    'expires_at' => null,
                    'mindbody_data' => null
                ];
            }

            if (!$subscription->isActive()) {
                return [
                    'valid' => false,
                    'status' => 'expired',
                    'reason' => 'Subscription expired',
                    'expires_at' => $subscription->end_date?->toISOString(),
                    'mindbody_data' => $subscription->mindbody_data
                ];
            }

            return [
                'valid' => true,
                'status' => 'active',
                'reason' => 'Active subscription',
                'expires_at' => $subscription->end_date?->toISOString(),
                'subscription_type' => $subscription->membership_type,
                'mindbody_data' => $subscription->mindbody_data
            ];

        } catch (\Exception $e) {
            Log::error('MindBody subscription check failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);

            return [
                'valid' => false,
                'status' => 'error',
                'reason' => 'System error during subscription check',
                'expires_at' => null,
                'mindbody_data' => null
            ];
        }
    }

    /**
     * Sync user subscription with MindBody (placeholder implementation).
     */
    public function syncUserSubscription(User $user): bool
    {
        // TODO: Implement actual MindBody API integration
        // This is a placeholder for real implementation
        
        try {
            $token = $this->getAccessToken();
            
            if (!$token) {
                return false;
            }

            // Mock API call - replace with actual MindBody endpoint
            $response = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->get($this->baseUrl . '/public/v6/client/clientcontracts', [
                'ClientId' => $user->mindbody_id,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                // Process subscription data and update local database
                $this->updateLocalSubscription($user, $data);
                
                return true;
            }

            return false;

        } catch (\Exception $e) {
            Log::error('MindBody sync failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'exception' => $e
            ]);

            return false;
        }
    }

    /**
     * Create a new subscription in MindBody.
     */
    public function createSubscription(User $user, array $subscriptionData): array
    {
        try {
            // TODO: Implement actual MindBody subscription creation
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'subscription_id' => 'MB_' . time() . '_' . $user->id,
                'contract_id' => 'CONTRACT_' . time(),
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonth()->toDateString(),
                'next_billing_date' => now()->addMonth()->toDateString(),
            ];

            // Create local subscription record
            $subscription = Subscription::create([
                'user_id' => $user->id,
                'mindbody_subscription_id' => $mockResponse['subscription_id'],
                'membership_type' => $subscriptionData['membership_type'] ?? 'monthly',
                'status' => 'active',
                'monthly_fee' => $subscriptionData['amount'] ?? 99.99,
                'start_date' => $mockResponse['start_date'],
                'end_date' => $mockResponse['end_date'],
                'next_billing_date' => $mockResponse['next_billing_date'],
                'mindbody_data' => $mockResponse,
                'payment_method' => $subscriptionData['payment_method'] ?? 'skipcash',
                'last_synced_at' => now(),
            ]);

            return [
                'success' => true,
                'subscription' => $subscription,
                'mindbody_response' => $mockResponse
            ];

        } catch (\Exception $e) {
            Log::error('MindBody subscription creation failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'subscription_data' => $subscriptionData,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Update local subscription with MindBody data.
     */
    protected function updateLocalSubscription(User $user, array $mindBodyData): void
    {
        // Extract subscription information from MindBody response
        // This is a placeholder implementation
        
        $subscription = $user->subscription ?? new Subscription(['user_id' => $user->id]);
        
        $subscription->fill([
            'mindbody_data' => $mindBodyData,
            'last_synced_at' => now(),
        ]);
        
        $subscription->save();
    }

    /**
     * Get client information from MindBody.
     */
    public function getClient(string $mindBodyId): ?array
    {
        // TODO: Implement actual MindBody client lookup
        // This is a placeholder implementation
        
        return [
            'id' => $mindBodyId,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john@example.com',
            'phone' => '+1234567890',
            'membership_id' => 'MB_' . $mindBodyId,
        ];
    }

    /**
     * Record payment in MindBody system
     */
    public function recordPayment(array $paymentData): array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                throw new \Exception('Failed to get MindBody access token');
            }

            Log::info('Recording payment in MindBody', [
                'client_id' => $paymentData['client_id'] ?? 'unknown',
                'amount' => $paymentData['amount'] ?? 0,
                'payment_method' => $paymentData['payment_method'] ?? 'unknown'
            ]);

            // Record payment in MindBody
            $paymentResponse = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->post($this->baseUrl . '/public/v6/sale/checkoutshoppingcart', [
                'ClientId' => $paymentData['client_id'],
                'Test' => config('app.env') === 'production' ? false : true,
                'Items' => [
                    [
                        'Item' => [
                            'Type' => 'Service',
                            'Metadata' => [
                                'Id' => $paymentData['service_id'] ?? null
                            ]
                        ],
                        'Quantity' => 1,
                        'UnitPrice' => $paymentData['amount']
                    ]
                ],
                'Payments' => [
                    [
                        'Type' => $this->mapPaymentMethod($paymentData['payment_method']),
                        'Metadata' => [
                            'Amount' => $paymentData['amount'],
                            'TransactionId' => $paymentData['transaction_id'] ?? null,
                            'Notes' => $paymentData['description'] ?? 'SkipCash Payment'
                        ]
                    ]
                ]
            ]);

            if ($paymentResponse->successful()) {
                $responseData = $paymentResponse->json();
                
                Log::info('Payment recorded successfully in MindBody', [
                    'sale_id' => $responseData['SaleId'] ?? null,
                    'receipt_id' => $responseData['ReceiptId'] ?? null
                ]);

                return [
                    'success' => true,
                    'mindbody_sale_id' => $responseData['SaleId'] ?? null,
                    'mindbody_receipt_id' => $responseData['ReceiptId'] ?? null,
                    'response_data' => $responseData
                ];
            } else {
                Log::error('MindBody payment recording failed', [
                    'status' => $paymentResponse->status(),
                    'response' => $paymentResponse->body()
                ]);

                return [
                    'success' => false,
                    'error' => 'MindBody API error: ' . $paymentResponse->status(),
                    'response' => $paymentResponse->body()
                ];
            }

        } catch (\Exception $e) {
            Log::error('Error recording payment in MindBody', [
                'error' => $e->getMessage(),
                'payment_data' => $paymentData
            ]);

            // Return mock success for development
            return $this->getMockPaymentRecording($paymentData);
        }
    }

    /**
     * Add payment to client account balance
     */
    public function addClientPayment(string $clientId, array $paymentData): array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                throw new \Exception('Failed to get MindBody access token');
            }

            // Add payment to client account
            $response = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->post($this->baseUrl . '/public/v6/client/addclienttoaccount', [
                'ClientId' => $clientId,
                'Amount' => $paymentData['amount'],
                'Method' => $this->mapPaymentMethod($paymentData['payment_method']),
                'Notes' => $paymentData['description'] ?? 'SkipCash Payment',
                'TransactionId' => $paymentData['transaction_id'] ?? null
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'account_balance' => $response->json()['AccountBalance'] ?? 0,
                    'transaction_id' => $response->json()['TransactionId'] ?? null
                ];
            }

            return [
                'success' => false,
                'error' => 'Failed to add payment to MindBody account',
                'response' => $response->body()
            ];

        } catch (\Exception $e) {
            Log::error('Error adding payment to MindBody client account', [
                'client_id' => $clientId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Purchase or renew subscription in MindBody
     */
    public function purchaseSubscription(string $clientId, array $subscriptionData): array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                throw new \Exception('Failed to get MindBody access token');
            }

            Log::info('Purchasing subscription in MindBody', [
                'client_id' => $clientId,
                'contract_id' => $subscriptionData['contract_id'] ?? null,
                'amount' => $subscriptionData['amount'] ?? 0
            ]);

            // Purchase contract/membership
            $response = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->post($this->baseUrl . '/public/v6/sale/purchasecontract', [
                'ClientId' => $clientId,
                'ContractId' => $subscriptionData['contract_id'],
                'StartDate' => $subscriptionData['start_date'] ?? now()->toISOString(),
                'PaymentInfo' => [
                    'Type' => $this->mapPaymentMethod($subscriptionData['payment_method']),
                    'Amount' => $subscriptionData['amount'],
                    'TransactionId' => $subscriptionData['transaction_id'] ?? null
                ]
            ]);

            if ($response->successful()) {
                $responseData = $response->json();
                
                Log::info('Subscription purchased successfully in MindBody', [
                    'contract_id' => $responseData['ContractId'] ?? null,
                    'sale_id' => $responseData['SaleId'] ?? null
                ]);

                return [
                    'success' => true,
                    'contract_id' => $responseData['ContractId'] ?? null,
                    'sale_id' => $responseData['SaleId'] ?? null,
                    'start_date' => $responseData['StartDate'] ?? null,
                    'end_date' => $responseData['EndDate'] ?? null,
                    'response_data' => $responseData
                ];
            }

            return [
                'success' => false,
                'error' => 'Failed to purchase subscription in MindBody',
                'response' => $response->body()
            ];

        } catch (\Exception $e) {
            Log::error('Error purchasing subscription in MindBody', [
                'client_id' => $clientId,
                'error' => $e->getMessage()
            ]);

            return $this->getMockSubscriptionPurchase($clientId, $subscriptionData);
        }
    }

    /**
     * Get payment history from MindBody
     */
    public function getPaymentHistory(string $clientId, int $days = 30): array
    {
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                return [];
            }

            $startDate = Carbon::now()->subDays($days)->toISOString();
            $endDate = Carbon::now()->toISOString();

            $response = Http::withHeaders([
                'Authorization' => $token,
                'API-Key' => $this->apiKey,
                'SiteId' => $this->siteId,
            ])->get($this->baseUrl . '/public/v6/sale/sales', [
                'ClientId' => $clientId,
                'StartSaleDateTime' => $startDate,
                'EndSaleDateTime' => $endDate
            ]);

            if ($response->successful()) {
                $sales = $response->json()['Sales'] ?? [];
                
                return array_map(function($sale) {
                    return [
                        'id' => $sale['Id'],
                        'sale_date' => $sale['SaleDate'],
                        'total' => $sale['Total'] ?? 0,
                        'payment_method' => $sale['Payments'][0]['Type'] ?? 'Unknown',
                        'description' => $sale['Description'] ?? '',
                        'items' => $sale['PurchasedItems'] ?? []
                    ];
                }, $sales);
            }

            return [];

        } catch (\Exception $e) {
            Log::error('Error getting MindBody payment history', [
                'client_id' => $clientId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Map payment method to MindBody format
     */
    private function mapPaymentMethod(string $paymentMethod): int
    {
        $methodMap = [
            'card' => 2,        // Credit Card
            'credit_card' => 2,
            'debit_card' => 2,
            'cash' => 1,        // Cash
            'check' => 3,       // Check
            'ach' => 4,         // ACH/Bank Transfer
            'paypal' => 5,      // PayPal
            'skipcash' => 2,    // Treat SkipCash as credit card
            'other' => 6        // Other
        ];

        return $methodMap[$paymentMethod] ?? 2; // Default to credit card
    }

    /**
     * Get mock payment recording response for development
     */
    private function getMockPaymentRecording(array $paymentData): array
    {
        return [
            'success' => true,
            'mindbody_sale_id' => 'MOCK_SALE_' . time(),
            'mindbody_receipt_id' => 'MOCK_RECEIPT_' . time(),
            'response_data' => [
                'SaleId' => 'MOCK_SALE_' . time(),
                'ReceiptId' => 'MOCK_RECEIPT_' . time(),
                'Total' => $paymentData['amount'],
                'SaleDate' => now()->toISOString(),
                'Client' => [
                    'Id' => $paymentData['client_id'] ?? 'MOCK_CLIENT'
                ]
            ]
        ];
    }

    /**
     * Get mock subscription purchase response for development
     */
    private function getMockSubscriptionPurchase(string $clientId, array $subscriptionData): array
    {
        return [
            'success' => true,
            'contract_id' => 'MOCK_CONTRACT_' . time(),
            'sale_id' => 'MOCK_SALE_' . time(),
            'start_date' => now()->toISOString(),
            'end_date' => now()->addMonth()->toISOString(),
            'response_data' => [
                'ContractId' => 'MOCK_CONTRACT_' . time(),
                'SaleId' => 'MOCK_SALE_' . time(),
                'StartDate' => now()->toISOString(),
                'EndDate' => now()->addMonth()->toISOString(),
                'ContractName' => $subscriptionData['plan_name'] ?? 'Standard Plan',
                'Price' => $subscriptionData['amount'] ?? 50.00
            ]
        ];
    }

    /**
     * Create a new client in MindBody.
     */
    public function createClient(array $clientData): array
    {
        try {
            // TODO: Implement actual MindBody client creation
            // This is a placeholder implementation
            
            $mockResponse = [
                'success' => true,
                'client_id' => 'MB_CLIENT_' . time(),
                'membership_id' => 'MB_MEMBER_' . time(),
            ];

            return $mockResponse;

        } catch (\Exception $e) {
            Log::error('MindBody client creation failed: ' . $e->getMessage(), [
                'client_data' => $clientData,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}