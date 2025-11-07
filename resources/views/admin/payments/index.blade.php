@extends('layouts.admin')

@section('title', 'Payments Management')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="text-primary">Payments Management</h1>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" onclick="window.location.reload()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#syncMindBodyModal">
                        <i class="fas fa-cloud-upload-alt"></i> Sync All to MindBody
                    </button>
                    <a href="{{ route('admin.payments.create') }}" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add Payment
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">${{ number_format($totalRevenue, 2) }}</h4>
                                    <p class="card-text">Total Revenue</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-dollar-sign fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">{{ $completedPayments }}</h4>
                                    <p class="card-text">Completed Payments</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">{{ $mindBodySynced }}</h4>
                                    <p class="card-text">MindBody Synced</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-cloud-upload-alt fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">{{ $pendingSync }}</h4>
                                    <p class="card-text">Pending Sync</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                                <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>Refunded</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="type" class="form-label">Type</label>
                            <select class="form-select" id="type" name="type">
                                <option value="">All Types</option>
                                <option value="subscription" {{ request('type') === 'subscription' ? 'selected' : '' }}>Subscription</option>
                                <option value="day_pass" {{ request('type') === 'day_pass' ? 'selected' : '' }}>Day Pass</option>
                                <option value="membership" {{ request('type') === 'membership' ? 'selected' : '' }}>Membership</option>
                                <option value="late_fee" {{ request('type') === 'late_fee' ? 'selected' : '' }}>Late Fee</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="mindbody_sync" class="form-label">MindBody Sync</label>
                            <select class="form-select" id="mindbody_sync" name="mindbody_sync">
                                <option value="">All</option>
                                <option value="synced" {{ request('mindbody_sync') === 'synced' ? 'selected' : '' }}>Synced</option>
                                <option value="pending" {{ request('mindbody_sync') === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="failed" {{ request('mindbody_sync') === 'failed' ? 'selected' : '' }}>Failed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="User email, transaction ID..." value="{{ request('search') }}">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Payments Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payments List</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Payment Method</th>
                                    <th>MindBody Sync</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                <tr>
                                    <td><strong>#{{ $payment->id }}</strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center me-2">
                                                <span class="text-white small">{{ strtoupper(substr($payment->user->name, 0, 2)) }}</span>
                                            </div>
                                            <div>
                                                <div class="fw-bold">{{ $payment->user->name }}</div>
                                                <small class="text-muted">{{ $payment->user->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-bold">${{ number_format($payment->amount, 2) }}</span>
                                        <br><small class="text-muted">{{ strtoupper($payment->currency) }}</small>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill bg-info">
                                            {{ ucfirst(str_replace('_', ' ', $payment->type)) }}
                                        </span>
                                    </td>
                                    <td>
                                        @switch($payment->status)
                                            @case('completed')
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check"></i> Completed
                                                </span>
                                                @break
                                            @case('pending')
                                                <span class="badge bg-warning">
                                                    <i class="fas fa-clock"></i> Pending
                                                </span>
                                                @break
                                            @case('failed')
                                                <span class="badge bg-danger">
                                                    <i class="fas fa-times"></i> Failed
                                                </span>
                                                @break
                                            @case('refunded')
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-undo"></i> Refunded
                                                </span>
                                                @break
                                            @default
                                                <span class="badge bg-light text-dark">{{ ucfirst($payment->status) }}</span>
                                        @endswitch
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ ucfirst($payment->payment_method) }}</span>
                                    </td>
                                    <td>
                                        @if($payment->mindbody_synced)
                                            <span class="badge bg-success">
                                                <i class="fas fa-check"></i> Synced
                                            </span>
                                            @if($payment->mindbody_synced_at)
                                                <br><small class="text-muted">{{ $payment->mindbody_synced_at->format('M j, Y H:i') }}</small>
                                            @endif
                                        @elseif($payment->mindbody_error)
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle"></i> Failed
                                            </span>
                                            <br><small class="text-danger">{{ Str::limit($payment->mindbody_error, 30) }}</small>
                                        @else
                                            <span class="badge bg-warning">
                                                <i class="fas fa-clock"></i> Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $payment->created_at->format('M j, Y') }}</div>
                                        <small class="text-muted">{{ $payment->created_at->format('H:i:s') }}</small>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="viewPayment({{ $payment->id }})" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            @if(!$payment->mindbody_synced && $payment->user->mindbody_id)
                                                <button type="button" class="btn btn-sm btn-outline-warning" 
                                                        onclick="syncToMindBody({{ $payment->id }})" title="Sync to MindBody">
                                                    <i class="fas fa-sync-alt"></i>
                                                </button>
                                            @endif
                                            @if($payment->status === 'completed' && !$payment->refunded_at)
                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                        onclick="refundPayment({{ $payment->id }})" title="Refund">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4">
                                        <div class="text-muted">
                                            <i class="fas fa-credit-card fa-3x mb-3"></i>
                                            <h5>No payments found</h5>
                                            <p>No payments match your current filters.</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($payments->hasPages())
                <div class="card-footer">
                    {{ $payments->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Payment Details Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="paymentModalLabel">Payment Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="paymentModalBody">
                <!-- Payment details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<!-- Sync to MindBody Modal -->
<div class="modal fade" id="syncMindBodyModal" tabindex="-1" aria-labelledby="syncMindBodyModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="syncMindBodyModalLabel">Sync to MindBody</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>This will sync all unsynced payments to MindBody. This process may take a few minutes.</p>
                <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> Only payments for users with MindBody IDs will be synced.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="syncAllToMindBody()">
                    <i class="fas fa-cloud-upload-alt"></i> Start Sync
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function viewPayment(paymentId) {
    fetch(`/admin/payments/${paymentId}`)
        .then(response => response.json())
        .then(data => {
            document.getElementById('paymentModalBody').innerHTML = data.html;
            new bootstrap.Modal(document.getElementById('paymentModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading payment details');
        });
}


function syncToMindBody(paymentId) {
    if (confirm('Are you sure you want to sync this payment to MindBody?')) {
        fetch(`/admin/payments/${paymentId}/sync-mindbody`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Payment synced successfully');
                window.location.reload();
            } else {
                alert('Sync failed: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error syncing payment');
        });
    }
}

function syncAllToMindBody() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('syncMindBodyModal'));
    modal.hide();
    
    // Show loading indicator
    const button = event.target;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
    button.disabled = true;
    
    fetch('/admin/payments/sync-all-mindbody', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        alert(`Sync completed. ${data.synced} payments synced, ${data.errors} errors.`);
        window.location.reload();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error during bulk sync');
    })
    .finally(() => {
        button.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> Start Sync';
        button.disabled = false;
    });
}

function refundPayment(paymentId) {
    if (confirm('Are you sure you want to refund this payment?')) {
        const amount = prompt('Enter refund amount (leave empty for full refund):');
        if (amount !== null) {
            fetch(`/admin/payments/${paymentId}/refund`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ amount: amount || null })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Payment refunded successfully');
                    window.location.reload();
                } else {
                    alert('Refund failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error processing refund');
            });
        }
    }
}
</script>

<style>
.avatar-sm {
    width: 40px;
    height: 40px;
    font-size: 14px;
}

.table-responsive {
    max-height: 600px;
}

.badge {
    font-size: 0.75em;
}

.btn-group .btn {
    margin-right: 2px;
}
</style>
@endsection