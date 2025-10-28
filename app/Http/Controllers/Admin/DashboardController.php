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
        $recentAccess = $this->getRecentAccessLogs();
        $deviceStatus = $this->getDeviceStatus();
        $revenueData = $this->getRevenueData();

        return view('admin.dashboard', compact('stats', 'recentAccess', 'deviceStatus', 'revenueData'));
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
     * Display payments page.
     */
    public function payments(Request $request)
    {
        $query = Payment::with('user', 'subscription')->orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $payments = $query->paginate(25);

        // Calculate summary stats
        $stats = [
            'total_amount' => $query->where('status', 'completed')->sum('amount'),
            'pending_amount' => $query->where('status', 'pending')->sum('amount'),
            'failed_count' => $query->where('status', 'failed')->count(),
        ];

        return view('admin.payments.index', compact('payments', 'stats'));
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
}
