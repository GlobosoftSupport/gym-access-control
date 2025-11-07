@extends('layouts.admin')

@section('title', 'User Details - ' . $user->name)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
                            <li class="breadcrumb-item active">{{ $user->name }}</li>
                        </ol>
                    </nav>
                    <h2 class="gym-title mb-0">User Details</h2>
                </div>
                <div>
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary me-2">
                        <i class="fas fa-edit me-1"></i>Edit User
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Back to Users
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- User Profile Card -->
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <div class="avatar-circle-large mb-3 mx-auto">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                            <h4 class="card-title">{{ $user->name }}</h4>
                            <p class="text-muted">{{ $user->email }}</p>
                            
                            <div class="row text-center mb-3">
                                <div class="col-4">
                                    <div class="border-end">
                                        <h5 class="mb-0 text-primary">{{ $user->accessLogs->count() }}</h5>
                                        <small class="text-muted">Access Logs</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border-end">
                                        <h5 class="mb-0 text-success">{{ $user->payments->count() }}</h5>
                                        <small class="text-muted">Payments</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <h5 class="mb-0 text-info">{{ $user->subscriptions->count() }}</h5>
                                    <small class="text-muted">Subscriptions</small>
                                </div>
                            </div>

                            <span class="badge bg-{{ $user->status == 'active' ? 'success' : ($user->status == 'inactive' ? 'secondary' : 'danger') }} fs-6 px-3 py-2">
                                {{ ucfirst($user->status ?? 'Unknown') }}
                            </span>
                            @if($user->is_admin)
                            <span class="badge bg-dark fs-6 px-3 py-2 ms-2">Admin</span>
                            @endif
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6 class="mb-0">Quick Actions</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                @if($user->status == 'active')
                                <button class="btn btn-outline-warning" onclick="changeStatus('inactive')">
                                    <i class="fas fa-pause me-1"></i>Deactivate User
                                </button>
                                @else
                                <button class="btn btn-outline-success" onclick="changeStatus('active')">
                                    <i class="fas fa-play me-1"></i>Activate User
                                </button>
                                @endif
                                <button class="btn btn-outline-info" onclick="resetAccess()">
                                    <i class="fas fa-key me-1"></i>Reset Access Cards
                                </button>
                                <button class="btn btn-outline-primary" onclick="sendNotification()">
                                    <i class="fas fa-bell me-1"></i>Send Notification
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="col-lg-8">
                    <!-- Personal Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">Personal Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td class="fw-bold">Full Name:</td>
                                            <td>{{ $user->name }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Email:</td>
                                            <td>{{ $user->email }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Phone:</td>
                                            <td>{{ $user->phone ?? 'Not provided' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Member Since:</td>
                                            <td>{{ $user->created_at->format('M j, Y') }}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td class="fw-bold">Membership ID:</td>
                                            <td>{{ $user->membership_id ?? 'Not assigned' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Membership Type:</td>
                                            <td>
                                                @if($user->membership_type)
                                                <span class="badge bg-{{ $user->membership_type == 'vip' ? 'warning' : ($user->membership_type == 'premium' ? 'info' : 'secondary') }}">
                                                    {{ ucfirst($user->membership_type) }}
                                                </span>
                                                @else
                                                Not assigned
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Status:</td>
                                            <td>
                                                <span class="badge bg-{{ $user->status == 'active' ? 'success' : ($user->status == 'inactive' ? 'secondary' : 'danger') }}">
                                                    {{ ucfirst($user->status ?? 'Unknown') }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Last Activity:</td>
                                            <td>{{ $user->last_access_at ? $user->last_access_at->format('M j, Y g:i A') : 'Never' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Access & Integration Details -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">Access & Integration Details</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary"><i class="fas fa-key me-2"></i>OpenPath Integration</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <td class="fw-bold">User ID:</td>
                                            <td>{{ $user->openpath_user_id ?? 'Not configured' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Access Card ID:</td>
                                            <td>{{ $user->access_card_id ?? 'Not assigned' }}</td>
                                        </tr>
                                    </table>

                                    <h6 class="text-success mt-3"><i class="fas fa-user-circle me-2"></i>Face Recognition</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <td class="fw-bold">Face ID:</td>
                                            <td>{{ $user->face_recognition_id ?? 'Not enrolled' }}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-info"><i class="fas fa-dumbbell me-2"></i>MindBody Integration</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <td class="fw-bold">MindBody ID:</td>
                                            <td>{{ $user->mindbody_id ?? 'Not synced' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Member ID:</td>
                                            <td>{{ $user->member_id ?? 'Not assigned' }}</td>
                                        </tr>
                                    </table>

                                    <h6 class="text-warning mt-3"><i class="fas fa-heartbeat me-2"></i>Health Status</h6>
                                    <table class="table table-borderless table-sm">
                                        <tr>
                                            <td class="fw-bold">Emergency Contact:</td>
                                            <td>{{ $user->emergency_contact ?? 'Not provided' }}</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Medical Notes:</td>
                                            <td>{{ $user->medical_notes ?? 'None' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs for detailed sections -->
                    <div class="card">
                        <div class="card-header">
                            <ul class="nav nav-tabs card-header-tabs" id="userDetailTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="access-logs-tab" data-bs-toggle="tab" data-bs-target="#access-logs" type="button">
                                        <i class="fas fa-door-open me-1"></i>Access Logs
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="payments-tab" data-bs-toggle="tab" data-bs-target="#payments" type="button">
                                        <i class="fas fa-credit-card me-1"></i>Payments
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="subscriptions-tab" data-bs-toggle="tab" data-bs-target="#subscriptions" type="button">
                                        <i class="fas fa-calendar-alt me-1"></i>Subscriptions
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button">
                                        <i class="fas fa-chart-line me-1"></i>Activity
                                    </button>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="tab-content" id="userDetailTabsContent">
                                <!-- Access Logs Tab -->
                                <div class="tab-pane fade show active" id="access-logs" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date & Time</th>
                                                    <th>Entry Point</th>
                                                    <th>Access Method</th>
                                                    <th>Status</th>
                                                    <th>Details</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($user->accessLogs()->latest()->limit(20)->get() as $log)
                                                <tr>
                                                    <td>
                                                        <div>{{ $log->created_at->format('M j, Y') }}</div>
                                                        <small class="text-muted">{{ $log->created_at->format('g:i A') }}</small>
                                                    </td>
                                                    <td>{{ $log->entry_point ?? 'Main Entrance' }}</td>
                                                    <td>
                                                        <span class="badge bg-info">
                                                            {{ ucfirst($log->access_method ?? 'Card') }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-{{ $log->access_granted ? 'success' : 'danger' }}">
                                                            {{ $log->access_granted ? 'Granted' : 'Denied' }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if($log->failure_reason)
                                                        <small class="text-danger">{{ $log->failure_reason }}</small>
                                                        @else
                                                        <small class="text-muted">Normal access</small>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-3">
                                                        No access logs found
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Payments Tab -->
                                <div class="tab-pane fade" id="payments" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Type</th>
                                                    <th>Status</th>
                                                    <th>Method</th>
                                                    <th>Reference</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($user->payments()->latest()->get() as $payment)
                                                <tr>
                                                    <td>
                                                        <div>{{ $payment->created_at->format('M j, Y') }}</div>
                                                        <small class="text-muted">{{ $payment->created_at->format('g:i A') }}</small>
                                                    </td>
                                                    <td class="fw-bold">${{ number_format($payment->amount, 2) }}</td>
                                                    <td>{{ ucfirst($payment->type ?? 'membership') }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ $payment->status == 'completed' ? 'success' : ($payment->status == 'pending' ? 'warning' : 'danger') }}">
                                                            {{ ucfirst($payment->status) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ ucfirst($payment->payment_method ?? 'card') }}</td>
                                                    <td>
                                                        <small class="text-muted">{{ $payment->transaction_id ?? 'N/A' }}</small>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-3">
                                                        No payments found
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Subscriptions Tab -->
                                <div class="tab-pane fade" id="subscriptions" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Plan</th>
                                                    <th>Status</th>
                                                    <th>Start Date</th>
                                                    <th>End Date</th>
                                                    <th>Auto Renew</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($user->subscriptions as $subscription)
                                                <tr>
                                                    <td>
                                                        <div class="fw-bold">{{ $subscription->plan_name ?? 'Standard Plan' }}</div>
                                                        <small class="text-muted">${{ number_format($subscription->amount, 2) }}/month</small>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-{{ $subscription->status == 'active' ? 'success' : ($subscription->status == 'cancelled' ? 'danger' : 'warning') }}">
                                                            {{ ucfirst($subscription->status) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $subscription->start_date ? $subscription->start_date->format('M j, Y') : 'N/A' }}</td>
                                                    <td>{{ $subscription->end_date ? $subscription->end_date->format('M j, Y') : 'Ongoing' }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ $subscription->auto_renew ? 'success' : 'secondary' }}">
                                                            {{ $subscription->auto_renew ? 'Yes' : 'No' }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        @if($subscription->status == 'active')
                                                        <button class="btn btn-sm btn-outline-danger" onclick="cancelSubscription({{ $subscription->id }})">
                                                            Cancel
                                                        </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-3">
                                                        No subscriptions found
                                                    </td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Activity Tab -->
                                <div class="tab-pane fade" id="activity" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Monthly Access Pattern</h6>
                                            <canvas id="accessChart" height="200"></canvas>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Recent Activity</h6>
                                            <div class="activity-feed">
                                                @foreach($user->accessLogs()->latest()->limit(5)->get() as $log)
                                                <div class="activity-item">
                                                    <div class="activity-icon bg-{{ $log->access_granted ? 'success' : 'danger' }}">
                                                        <i class="fas fa-{{ $log->access_granted ? 'check' : 'times' }}"></i>
                                                    </div>
                                                    <div class="activity-content">
                                                        <div class="fw-bold">{{ $log->access_granted ? 'Access Granted' : 'Access Denied' }}</div>
                                                        <div class="text-muted small">{{ $log->created_at->diffForHumans() }}</div>
                                                        @if($log->failure_reason)
                                                        <div class="text-danger small">{{ $log->failure_reason }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle-large {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 24px;
}

.activity-feed {
    max-height: 300px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    color: white;
}

.activity-content {
    flex: 1;
}

.nav-tabs .nav-link {
    color: #6c757d;
}

.nav-tabs .nav-link.active {
    color: #495057;
}
</style>

<script>
function changeStatus(newStatus) {
    if (confirm(`Are you sure you want to ${newStatus === 'active' ? 'activate' : 'deactivate'} this user?`)) {
        // Send AJAX request to update status
        fetch(`/admin/users/{{ $user->id }}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ status: newStatus })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error updating status');
            }
        });
    }
}

function resetAccess() {
    if (confirm('This will reset all access cards and require re-enrollment. Continue?')) {
        // Implementation for resetting access
        alert('Access reset functionality coming soon');
    }
}

function sendNotification() {
    const message = prompt('Enter notification message:');
    if (message) {
        // Implementation for sending notification
        alert('Notification sent: ' + message);
    }
}

function cancelSubscription(subscriptionId) {
    if (confirm('Are you sure you want to cancel this subscription?')) {
        // Implementation for canceling subscription
        alert('Subscription cancellation functionality coming soon');
    }
}

// Chart for activity (if Chart.js is loaded)
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('accessChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Access Count',
                    data: [12, 19, 8, 15, 25, 18],
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
});
</script>
@endsection