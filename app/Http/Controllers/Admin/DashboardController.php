<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\DahuaService;
use App\Services\MindBodyService;
use App\Services\OpenPathService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    protected $dahuaService;
    protected $mindBodyService;
    protected $openPathService;

    public function __construct(
        DahuaService $dahuaService,
        MindBodyService $mindBodyService,
        OpenPathService $openPathService
    ) {
        $this->dahuaService = $dahuaService;
        $this->mindBodyService = $mindBodyService;
        $this->openPathService = $openPathService;
    }

    /**
     * Display the admin dashboard.
     */
    public function index()
    {
        $stats = $this->getDashboardStats();
        $deviceStatus = $this->getDeviceStatus();
        $revenueData = $this->getRevenueData();

        // Search for Access Logs
        $accessLogSearch = request('accesslog_search');
        $recentAccessQuery = AccessLog::with('user')->orderBy('created_at', 'desc');
        if ($accessLogSearch) {
            $recentAccessQuery->where(function($q) use ($accessLogSearch) {
                $q->whereHas('user', function($uq) use ($accessLogSearch) {
                        $uq->where('name', 'like', "%$accessLogSearch%")
                            ->orWhere('email', 'like', "%$accessLogSearch%")
                            ->orWhere('membership_id', 'like', "%$accessLogSearch%")
                            ;
                    })
                  ->orWhere('access_type', 'like', "%$accessLogSearch%")
                  ->orWhere('access_method', 'like', "%$accessLogSearch%")
                  ->orWhere('location', 'like', "%$accessLogSearch%")
                  ->orWhere('status', 'like', "%$accessLogSearch%")
                  ->orWhere('reason', 'like', "%$accessLogSearch%")
                  ;
            });
        }
        $recentAccess = $recentAccessQuery->paginate(5, ['*'], 'accesslogs');

        // Search for Pending/Expired Users
        $pendingUserSearch = request('pendinguser_search');
        $pendingUsersQuery = User::where(function($q) {
                $q->whereDoesntHave('subscription')
                  ->orWhereHas('subscription', function($q2) {
                      $q2->where('status', '!=', 'active');
                  });
            })
            ->where('is_admin', false)
            ->orderBy('created_at', 'desc');
        if ($pendingUserSearch) {
            $pendingUsersQuery->where(function($q) use ($pendingUserSearch) {
                $q->where('name', 'like', "%$pendingUserSearch%")
                  ->orWhere('email', 'like', "%$pendingUserSearch%")
                  ->orWhere('membership_id', 'like', "%$pendingUserSearch%")
                  ;
            });
        }
        $pendingUsers = $pendingUsersQuery->paginate(5, ['*'], 'pendingusers');

        return view('admin.dashboard', compact('stats', 'recentAccess', 'deviceStatus', 'revenueData', 'pendingUsers'));
    }

    /**
     * Get dashboard statistics.
     */
    protected function getDashboardStats(): array
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();

        return [
            'total_users' => User::count(),
            'active_users' => User::where('status', 'active')->count(),
            'active_subscriptions' => Subscription::active()->count(),
            'expired_subscriptions' => Subscription::expired()->count(),
            
            // Today's stats
            'todays_entries' => AccessLog::whereDate('created_at', $today)
                ->where('status', 'granted')
                ->count(),
            'todays_denials' => AccessLog::whereDate('created_at', $today)
                ->where('status', 'denied')
                ->count(),
            'todays_revenue' => Payment::whereDate('created_at', $today)
                ->where('status', 'completed')
                ->sum('amount'),
            
            // This month's stats
            'monthly_entries' => AccessLog::where('created_at', '>=', $thisMonth)
                ->where('status', 'granted')
                ->count(),
            'monthly_revenue' => Payment::where('created_at', '>=', $thisMonth)
                ->where('status', 'completed')
                ->sum('amount'),
            'new_users_this_month' => User::where('created_at', '>=', $thisMonth)->count(),
            
            // Growth percentages
            'user_growth' => $this->calculateGrowthPercentage(
                User::where('created_at', '>=', $thisMonth)->count(),
                User::whereBetween('created_at', [$lastMonth, $thisMonth])->count()
            ),
            'revenue_growth' => $this->calculateGrowthPercentage(
                Payment::where('created_at', '>=', $thisMonth)->where('status', 'completed')->sum('amount'),
                Payment::whereBetween('created_at', [$lastMonth, $thisMonth])->where('status', 'completed')->sum('amount')
            ),
        ];
    }

    /**
     * Get recent access logs.
     */
    protected function getRecentAccessLogs(int $limit = 20): array
    {
        return AccessLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'user_name' => $log->user?->name ?? 'Unknown',
                    'membership_id' => $log->membership_id,
                    'access_type' => $log->access_type,
                    'access_method' => $log->access_method,
                    'status' => $log->status,
                    'reason' => $log->reason,
                    'location' => $log->location,
                    'created_at' => $log->created_at->format('Y-m-d H:i:s'),
                    'time_ago' => $log->created_at->diffForHumans(),
                ];
            })
            ->toArray();
    }

    /**
     * Get device status information.
     */
    protected function getDeviceStatus(): array
    {
        $openPathDevices = $this->openPathService->getDevices();
        $dahuaStatus = $this->dahuaService->getDeviceStatus();

        return [
            'openpath' => [
                'status' => $openPathDevices['success'] ? 'online' : 'offline',
                'devices' => $openPathDevices['devices'] ?? [],
                'total_devices' => count($openPathDevices['devices'] ?? []),
                'online_devices' => collect($openPathDevices['devices'] ?? [])
                    ->where('status', 'online')->count(),
            ],
            'dahua' => [
                'status' => $dahuaStatus['success'] ? 'online' : 'offline',
                'device_info' => $dahuaStatus['device_info'] ?? [],
                'capabilities' => $dahuaStatus['capabilities'] ?? [],
                'statistics' => $dahuaStatus['statistics'] ?? [],
            ],
        ];
    }

    /**
     * Get revenue data for charts.
     */
    protected function getRevenueData(): array
    {
        $last30Days = Carbon::now()->subDays(30);
        
        // Daily revenue for the last 30 days
        $dailyRevenue = Payment::where('created_at', '>=', $last30Days)
            ->where('status', 'completed')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->pluck('total', 'date')
            ->toArray();

        // Fill missing dates with 0
        $revenueChart = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $revenueChart[$date] = $dailyRevenue[$date] ?? 0;
        }

        // Revenue by payment type
        $revenueByType = Payment::where('created_at', '>=', $last30Days)
            ->where('status', 'completed')
            ->select('type', DB::raw('SUM(amount) as total'))
            ->groupBy('type')
            ->get()
            ->pluck('total', 'type')
            ->toArray();

        return [
            'daily_revenue' => $revenueChart,
            'revenue_by_type' => $revenueByType,
            'total_30_days' => array_sum($revenueChart),
            'average_daily' => count($revenueChart) > 0 ? array_sum($revenueChart) / count($revenueChart) : 0,
        ];
    }

    /**
     * Calculate growth percentage.
     */
    protected function calculateGrowthPercentage($current, $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }

        return round((($current - $previous) / $previous) * 100, 2);
    }

    /**
     * Display user management page.
     */
    public function users(Request $request)
    {
        $query = User::with(['subscription', 'accessLogs' => function ($q) {
            $q->latest()->limit(5);
        }]);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('subscription_status')) {
            if ($request->subscription_status === 'active') {
                $query->whereHas('subscription', function ($q) {
                    $q->where('status', 'active');
                });
            } elseif ($request->subscription_status === 'expired') {
                $query->whereDoesntHave('subscription')
                    ->orWhereHas('subscription', function ($q) {
                        $q->where('status', '!=', 'active');
                    });
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('membership_id', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(25);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function createUser()
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created user in storage.
     */
    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:20',
            'membership_id' => 'nullable|string|unique:users',
            'membership_type' => 'nullable|in:basic,premium,vip',
            'status' => 'required|in:active,inactive,suspended',
            'member_id' => 'nullable|string',
            'openpath_user_id' => 'nullable|string',
            'access_card_id' => 'nullable|string',
            'mindbody_id' => 'nullable|string',
            'face_recognition_id' => 'nullable|string',
            'emergency_contact' => 'nullable|string',
            'medical_notes' => 'nullable|string',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $userData = $request->all();
        $userData['password'] = bcrypt($request->password);
        
        // Auto-generate membership ID if not provided
        if (empty($userData['membership_id'])) {
            $userData['membership_id'] = $this->generateMembershipId($request->name);
        }
        
        // Set email verification if requested
        if ($request->email_verified) {
            $userData['email_verified_at'] = now();
        }

        $user = User::create($userData);

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'User created successfully!');
    }

    /**
     * Display the specified user.
     */
    public function showUser(User $user)
    {
        $user->load(['accessLogs', 'payments', 'subscriptions']);
        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function editUser(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified user in storage.
     */
    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:20',
            'membership_id' => 'nullable|string|unique:users,membership_id,' . $user->id,
            'membership_type' => 'nullable|in:basic,premium,vip',
            'status' => 'required|in:active,inactive,suspended',
            'member_id' => 'nullable|string',
            'openpath_user_id' => 'nullable|string',
            'access_card_id' => 'nullable|string',
            'mindbody_id' => 'nullable|string',
            'face_recognition_id' => 'nullable|string',
            'emergency_contact' => 'nullable|string',
            'medical_notes' => 'nullable|string',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $userData = $request->except(['password']);
        
        // Only update password if provided
        if ($request->filled('password')) {
            $userData['password'] = bcrypt($request->password);
        }
        
        // Handle email verification
        if ($request->email_verified && !$user->email_verified_at) {
            $userData['email_verified_at'] = now();
        } elseif (!$request->email_verified) {
            $userData['email_verified_at'] = null;
        }

        $user->update($userData);

        $message = 'User updated successfully!';
        $redirect = $request->action === 'save_continue' 
            ? route('admin.users.edit', $user) 
            : route('admin.users.show', $user);

        return redirect($redirect)->with('success', $message);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroyUser(User $user)
    {
        if ($user->is_admin) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Admin users cannot be deleted.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "User '{$userName}' has been deleted successfully.");
    }

    /**
     * Update user status (AJAX endpoint).
     */
    public function updateUserStatus(Request $request, User $user)
    {
        $request->validate([
            'status' => 'required|in:active,inactive,suspended',
        ]);

        $user->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'User status updated successfully.',
        ]);
    }

    /**
     * Generate a unique membership ID.
     */
    private function generateMembershipId(string $name): string
    {
        $prefix = 'GYM';
        $timestamp = substr((string) time(), -6);
        $initials = collect(explode(' ', $name))
            ->map(fn($word) => strtoupper(substr($word, 0, 1)))
            ->join('');
        
        $membershipId = $prefix . $initials . $timestamp;
        
        // Ensure uniqueness
        $counter = 1;
        $originalId = $membershipId;
        while (User::where('membership_id', $membershipId)->exists()) {
            $membershipId = $originalId . $counter;
            $counter++;
        }
        
        return $membershipId;
    }

    /**
     * Display access logs page.
     */
    public function accessLogs(Request $request)
    {
        $query = AccessLog::with('user')->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('access_method')) {
            $query->where('access_method', $request->access_method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('user_search')) {
            $search = $request->user_search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('membership_id', 'like', "%{$search}%");
            });
        }

        $accessLogs = $query->paginate(50);

        return view('admin.access-logs.index', compact('accessLogs'));
    }

    /**
     * Display subscriptions page.
     */
    public function subscriptions(Request $request)
    {
        $query = Subscription::with('user', 'payments')->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('membership_type')) {
            $query->where('membership_type', $request->membership_type);
        }

        if ($request->filled('expiring_soon')) {
            $query->where('end_date', '<=', Carbon::now()->addDays(7))
                ->where('status', 'active');
        }

        $subscriptions = $query->paginate(25);

        return view('admin.subscriptions.index', compact('subscriptions'));
    }

    /**
     * Display payments management page.
     */
    public function payments(Request $request)
    {
        $query = Payment::with(['user', 'subscription']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('mindbody_sync')) {
            switch ($request->mindbody_sync) {
                case 'synced':
                    $query->where('mindbody_synced', true);
                    break;
                case 'pending':
                    $query->where('mindbody_synced', false)
                          ->whereNull('mindbody_error');
                    break;
                case 'failed':
                    $query->where('mindbody_synced', false)
                          ->whereNotNull('mindbody_error');
                    break;
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            })->orWhere('skipcash_transaction_id', 'like', "%{$search}%")
              ->orWhere('mindbody_sale_id', 'like', "%{$search}%");
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(20);

        // Calculate statistics
        $totalRevenue = Payment::where('status', 'completed')->sum('amount');
        $completedPayments = Payment::where('status', 'completed')->count();
        $mindBodySynced = Payment::where('mindbody_synced', true)->count();
        $pendingSync = Payment::where('mindbody_synced', false)
                              ->whereNull('mindbody_error')
                              ->count();

        return view('admin.payments.index', compact(
            'payments',
            'totalRevenue',
            'completedPayments',
            'mindBodySynced',
            'pendingSync'
        ));
    }

    /**
     * Display system settings page.
     */
    public function settings()
    {
        $config = [
            'gym' => config('gym'),
            'services' => [
                'mindbody' => config('services.mindbody'),
                'skipcash' => config('services.skipcash'),
                'openpath' => config('services.openpath'),
                'dahua' => config('services.dahua'),
            ],
        ];

        $deviceStatus = $this->getDeviceStatus();

        return view('admin.settings.index', compact('config', 'deviceStatus'));
    }

    /**
     * Display reports page.
     */
    public function reports()
    {
        $revenueData = $this->getRevenueData();
        $accessStats = $this->getAccessStats();
        $membershipStats = $this->getMembershipStats();

        return view('admin.reports.index', compact('revenueData', 'accessStats', 'membershipStats'));
    }

    /**
     * Get access statistics for reports.
     */
    protected function getAccessStats(): array
    {
        $last30Days = Carbon::now()->subDays(30);

        return [
            'total_accesses' => AccessLog::where('created_at', '>=', $last30Days)->count(),
            'granted_accesses' => AccessLog::where('created_at', '>=', $last30Days)->where('status', 'granted')->count(),
            'denied_accesses' => AccessLog::where('created_at', '>=', $last30Days)->where('status', 'denied')->count(),
            'by_method' => AccessLog::where('created_at', '>=', $last30Days)
                ->select('access_method', DB::raw('count(*) as total'))
                ->groupBy('access_method')
                ->get()
                ->pluck('total', 'access_method')
                ->toArray(),
            'by_location' => AccessLog::where('created_at', '>=', $last30Days)
                ->select('location', DB::raw('count(*) as total'))
                ->groupBy('location')
                ->get()
                ->pluck('total', 'location')
                ->toArray(),
        ];
    }

    /**
     * Get membership statistics for reports.
     */
    protected function getMembershipStats(): array
    {
        return [
            'total_memberships' => Subscription::count(),
            'active_memberships' => Subscription::active()->count(),
            'expired_memberships' => Subscription::expired()->count(),
            'by_type' => Subscription::select('membership_type', DB::raw('count(*) as total'))
                ->groupBy('membership_type')
                ->get()
                ->pluck('total', 'membership_type')
                ->toArray(),
            'expiring_soon' => Subscription::where('end_date', '<=', Carbon::now()->addDays(7))
                ->where('status', 'active')
                ->count(),
            'average_monthly_revenue' => Subscription::active()->avg('monthly_fee'),
        ];
    }

    /**
     * Show payment details.
     */
    public function showPayment(Payment $payment)
    {
        $payment->load(['user', 'subscription']);
        
        if (request()->wantsJson()) {
            $html = view('admin.payments.show-modal', compact('payment'))->render();
            return response()->json(['html' => $html]);
        }

        return view('admin.payments.show', compact('payment'));
    }

    /**
     * Sync a payment to MindBody.
     */
    public function syncPaymentToMindBody(Payment $payment)
    {
        try {
            if (!$payment->user->mindbody_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User does not have a MindBody ID'
                ]);
            }

            $paymentData = [
                'client_id' => $payment->user->mindbody_id,
                'amount' => $payment->amount,
                'payment_method' => $payment->payment_method,
                'transaction_id' => $payment->skipcash_transaction_id,
                'description' => $payment->description,
                'payment_date' => $payment->created_at->toISOString()
            ];

            $result = $this->mindBodyService->recordPayment($paymentData);

            if ($result['success']) {
                $payment->update([
                    'mindbody_sale_id' => $result['mindbody_sale_id'],
                    'mindbody_receipt_id' => $result['mindbody_receipt_id'],
                    'mindbody_synced' => true,
                    'mindbody_synced_at' => now(),
                    'mindbody_response' => $result,
                    'mindbody_error' => null
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment synced to MindBody successfully'
                ]);
            } else {
                $payment->update([
                    'mindbody_synced' => false,
                    'mindbody_error' => $result['error'] ?? 'Sync failed',
                    'mindbody_response' => $result
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Failed to sync to MindBody'
                ]);
            }

        } catch (\Exception $e) {
            $payment->update([
                'mindbody_synced' => false,
                'mindbody_error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Sync all unsynced payments to MindBody.
     */
    public function syncAllPaymentsToMindBody()
    {
        try {
            $unsyncedPayments = Payment::where('mindbody_synced', false)
                ->whereHas('user', function ($query) {
                    $query->whereNotNull('mindbody_id');
                })
                ->get();

            $synced = 0;
            $errors = 0;

            foreach ($unsyncedPayments as $payment) {
                try {
                    $paymentData = [
                        'client_id' => $payment->user->mindbody_id,
                        'amount' => $payment->amount,
                        'payment_method' => $payment->payment_method,
                        'transaction_id' => $payment->skipcash_transaction_id,
                        'description' => $payment->description,
                        'payment_date' => $payment->created_at->toISOString()
                    ];

                    $result = $this->mindBodyService->recordPayment($paymentData);

                    if ($result['success']) {
                        $payment->update([
                            'mindbody_sale_id' => $result['mindbody_sale_id'],
                            'mindbody_receipt_id' => $result['mindbody_receipt_id'],
                            'mindbody_synced' => true,
                            'mindbody_synced_at' => now(),
                            'mindbody_response' => $result,
                            'mindbody_error' => null
                        ]);
                        $synced++;
                    } else {
                        $payment->update([
                            'mindbody_error' => $result['error'] ?? 'Sync failed',
                            'mindbody_response' => $result
                        ]);
                        $errors++;
                    }

                } catch (\Exception $e) {
                    $payment->update([
                        'mindbody_error' => $e->getMessage()
                    ]);
                    $errors++;
                }
            }

            return response()->json([
                'success' => true,
                'synced' => $synced,
                'errors' => $errors,
                'message' => "Sync completed. {$synced} payments synced, {$errors} errors."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error during bulk sync: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Refund a payment.
     */
    public function refundPayment(Payment $payment, Request $request)
    {
        try {
            $refundAmount = $request->input('amount') ? 
                floatval($request->input('amount')) : 
                $payment->amount;

            // Use SkipCash service to process refund
            $skipCashService = app(\App\Services\SkipCashService::class);
            $result = $skipCashService->refundPayment($payment, $refundAmount);

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment refunded successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'] ?? 'Failed to process refund'
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Show the form for creating a new payment.
     */
    public function createPayment()
    {
        $users = User::orderBy('name')->get();
        $subscriptionOptions = Subscription::select('id', 'plan_name', 'user_id')->get();
        $paymentTypes = ['subscription', 'day_pass', 'late_fee', 'registration'];
        $paymentMethods = ['skipcash', 'credit_card', 'cash'];
        return view('admin.payments.create', compact('users', 'subscriptionOptions', 'paymentTypes', 'paymentMethods'));
    }

    /**
     * Store a newly created payment in storage.
     */
    public function storePayment(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|size:3',
            'type' => 'required|in:subscription,day_pass,late_fee,registration',
            'status' => 'required|in:pending,processing,completed,failed,cancelled,refunded',
            'payment_method' => 'required|in:skipcash,credit_card,cash',
            'description' => 'nullable|string',
            'subscription_id' => 'nullable|exists:subscriptions,id',
        ]);

        $payment = Payment::create([
            'user_id' => $request->user_id,
            'subscription_id' => $request->subscription_id,
            'amount' => $request->amount,
            'currency' => strtoupper($request->currency),
            'type' => $request->type,
            'status' => $request->status,
            'payment_method' => $request->payment_method,
            'description' => $request->description,
            'skipcash_transaction_id' => 'TXN_' . time() . '_' . rand(1000,9999),
        ]);

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Payment created successfully!');
    }
}
