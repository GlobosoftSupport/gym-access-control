@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('page-actions')
    <div class="btn-group" role="group">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="refreshData()">
            <i class="fas fa-sync-alt"></i> Refresh
        </button>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#exportModal">
            <i class="fas fa-download"></i> Export
        </button>
    </div>
@endsection

@section('content')
<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card text-center">
            <div class="stat-number text-primary">{{ number_format($stats['total_users']) }}</div>
            <div class="text-muted">Total Users</div>
            <small class="text-success">
                <i class="fas fa-arrow-up"></i> {{ $stats['user_growth'] }}% this month
            </small>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card text-center">
            <div class="stat-number text-success">{{ number_format($stats['active_subscriptions']) }}</div>
            <div class="text-muted">Active Subscriptions</div>
            <small class="text-danger">{{ number_format($stats['expired_subscriptions']) }} expired</small>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card text-center">
            <div class="stat-number text-info">{{ number_format($stats['todays_entries']) }}</div>
            <div class="text-muted">Today's Entries</div>
            <small class="text-warning">{{ number_format($stats['todays_denials']) }} denied</small>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card text-center">
            <div class="stat-number text-warning">${{ number_format($stats['todays_revenue'], 2) }}</div>
            <div class="text-muted">Today's Revenue</div>
            <small class="text-success">
                <i class="fas fa-arrow-up"></i> {{ $stats['revenue_growth'] }}% this month
            </small>
        </div>
    </div>
</div>

<!-- Charts and Recent Activity -->
<div class="row">
    <!-- Revenue Chart -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Revenue Trend (Last 30 Days)</h5>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Device Status -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Device Status</h5>
            </div>
            <div class="card-body">
                <!-- OpenPath Devices -->
                <div class="mb-3">
                    <h6>OpenPath Access Control</h6>
                    <div class="d-flex justify-content-between">
                        <span>
                            <span class="device-status {{ $deviceStatus['openpath']['status'] }}"></span>
                            {{ ucfirst($deviceStatus['openpath']['status']) }}
                        </span>
                        <span class="badge bg-secondary">
                            {{ $deviceStatus['openpath']['online_devices'] }}/{{ $deviceStatus['openpath']['total_devices'] }} online
                        </span>
                    </div>
                </div>
                
                <!-- Dahua Face Recognition -->
                <div class="mb-3">
                    <h6>Dahua Face Recognition</h6>
                    <div class="d-flex justify-content-between">
                        <span>
                            <span class="device-status {{ $deviceStatus['dahua']['status'] }}"></span>
                            {{ ucfirst($deviceStatus['dahua']['status']) }}
                        </span>
                        @if(isset($deviceStatus['dahua']['statistics']['registered_faces']))
                        <span class="badge bg-info">
                            {{ $deviceStatus['dahua']['statistics']['registered_faces'] }} faces
                        </span>
                        @endif
                    </div>
                </div>
                
                <!-- Statistics -->
                @if(isset($deviceStatus['dahua']['statistics']))
                <div class="border-top pt-3">
                    <small class="text-muted">Today's Activity</small>
                    <div class="d-flex justify-content-between">
                        <span>Total Recognitions:</span>
                        <span>{{ $deviceStatus['dahua']['statistics']['total_recognitions_today'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Successful:</span>
                        <span class="text-success">{{ $deviceStatus['dahua']['statistics']['successful_recognitions_today'] ?? 0 }}</span>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Recent Access Logs -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Recent Access Logs</h5>
                <a href="{{ route('admin.access-logs.index') }}" class="btn btn-sm btn-outline-primary">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>User</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentAccess as $log)
                            <tr>
                                <td>
                                    <span data-time="{{ $log['created_at'] }}">{{ $log['time_ago'] }}</span>
                                </td>
                                <td>
                                    <strong>{{ $log['user_name'] }}</strong>
                                    @if($log['membership_id'])
                                    <br><small class="text-muted">{{ $log['membership_id'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $log['access_type'] === 'punch_in' ? 'success' : 'warning' }}">
                                        {{ ucfirst(str_replace('_', ' ', $log['access_type'])) }}
                                    </span>
                                </td>
                                <td>
                                    <i class="fas fa-{{ $log['access_method'] === 'face_recognition' ? 'user' : ($log['access_method'] === 'openpath' ? 'id-card' : 'hand-paper') }}"></i>
                                    {{ ucfirst(str_replace('_', ' ', $log['access_method'])) }}
                                </td>
                                <td>{{ ucfirst(str_replace('_', ' ', $log['location'])) }}</td>
                                <td>
                                    <span class="badge badge-{{ $log['status'] }}">
                                        {{ ucfirst($log['status']) }}
                                    </span>
                                </td>
                                <td>
                                    @if($log['reason'])
                                    <small class="text-muted">{{ $log['reason'] }}</small>
                                    @else
                                    -
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No recent access logs</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Export Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form>
                    <div class="mb-3">
                        <label class="form-label">Export Type</label>
                        <select class="form-select">
                            <option value="access_logs">Access Logs</option>
                            <option value="users">User List</option>
                            <option value="payments">Payment History</option>
                            <option value="subscriptions">Subscriptions</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date Range</label>
                        <div class="row">
                            <div class="col">
                                <input type="date" class="form-control" placeholder="From">
                            </div>
                            <div class="col">
                                <input type="date" class="form-control" placeholder="To">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Format</label>
                        <select class="form-select">
                            <option value="csv">CSV</option>
                            <option value="excel">Excel</option>
                            <option value="pdf">PDF</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary">Export</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const revenueData = @json($revenueData['daily_revenue']);
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: Object.keys(revenueData),
            datasets: [{
                label: 'Daily Revenue',
                data: Object.values(revenueData),
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toFixed(2);
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Revenue: $' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush