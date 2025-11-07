<div class="row">
    <div class="col-md-6">
        <h6 class="text-muted mb-3">Payment Information</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Payment ID:</strong></td>
                <td>#{{ $payment->id }}</td>
            </tr>
            <tr>
                <td><strong>Transaction ID:</strong></td>
                <td><code>{{ $payment->skipcash_transaction_id }}</code></td>
            </tr>
            <tr>
                <td><strong>Amount:</strong></td>
                <td><span class="text-success fw-bold">${{ number_format($payment->amount, 2) }}</span></td>
            </tr>
            <tr>
                <td><strong>Currency:</strong></td>
                <td>{{ strtoupper($payment->currency) }}</td>
            </tr>
            <tr>
                <td><strong>Type:</strong></td>
                <td>
                    <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $payment->type)) }}</span>
                </td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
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
            </tr>
            <tr>
                <td><strong>Payment Method:</strong></td>
                <td><span class="badge bg-primary">{{ ucfirst($payment->payment_method) }}</span></td>
            </tr>
            <tr>
                <td><strong>Created:</strong></td>
                <td>{{ $payment->created_at->format('M j, Y H:i:s') }}</td>
            </tr>
            @if($payment->paid_at)
            <tr>
                <td><strong>Paid At:</strong></td>
                <td>{{ $payment->paid_at->format('M j, Y H:i:s') }}</td>
            </tr>
            @endif
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="text-muted mb-3">User Information</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Name:</strong></td>
                <td>{{ $payment->user->name }}</td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td>{{ $payment->user->email }}</td>
            </tr>
            <tr>
                <td><strong>Phone:</strong></td>
                <td>{{ $payment->user->phone ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>MindBody ID:</strong></td>
                <td>{{ $payment->user->mindbody_id ?? 'Not linked' }}</td>
            </tr>
            <tr>
                <td><strong>Member ID:</strong></td>
                <td>{{ $payment->user->member_id ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>
                    @if($payment->user->is_active)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-secondary">Inactive</span>
                    @endif
                </td>
            </tr>
        </table>

        @if($payment->subscription)
        <h6 class="text-muted mb-3 mt-4">Subscription Details</h6>
        <table class="table table-sm">
            <tr>
                <td><strong>Plan:</strong></td>
                <td>{{ $payment->subscription->plan_name }}</td>
            </tr>
            <tr>
                <td><strong>Type:</strong></td>
                <td>{{ ucfirst($payment->subscription->membership_type) }}</td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>
                    @if($payment->subscription->status === 'active')
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-secondary">{{ ucfirst($payment->subscription->status) }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>Start Date:</strong></td>
                <td>{{ $payment->subscription->start_date?->format('M j, Y') ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>End Date:</strong></td>
                <td>{{ $payment->subscription->end_date?->format('M j, Y') ?? 'N/A' }}</td>
            </tr>
        </table>
        @endif
    </div>
</div>

<!-- MindBody Sync Status -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-cloud-upload-alt"></i> MindBody Sync Status
                </h6>
            </div>
            <div class="card-body">
                @if($payment->mindbody_synced)
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Successfully Synced</strong>
                        @if($payment->mindbody_synced_at)
                            <br><small>Synced on {{ $payment->mindbody_synced_at->format('M j, Y H:i:s') }}</small>
                        @endif
                    </div>
                    
                    @if($payment->mindbody_sale_id)
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Sale ID:</strong> {{ $payment->mindbody_sale_id }}
                        </div>
                        @if($payment->mindbody_receipt_id)
                        <div class="col-md-6">
                            <strong>Receipt ID:</strong> {{ $payment->mindbody_receipt_id }}
                        </div>
                        @endif
                    </div>
                    @endif
                @elseif($payment->mindbody_error)
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Sync Failed</strong>
                        <br><small>{{ $payment->mindbody_error }}</small>
                    </div>
                    
                    @if($payment->user->mindbody_id)
                    <button type="button" class="btn btn-warning btn-sm" onclick="syncToMindBody({{ $payment->id }})">
                        <i class="fas fa-sync-alt"></i> Retry Sync
                    </button>
                    @else
                    <div class="text-muted">
                        <i class="fas fa-info-circle"></i> User does not have MindBody ID - sync not available
                    </div>
                    @endif
                @else
                    <div class="alert alert-warning">
                        <i class="fas fa-clock"></i>
                        <strong>Pending Sync</strong>
                        <br><small>Payment has not been synced to MindBody yet</small>
                    </div>
                    
                    @if($payment->user->mindbody_id)
                    <button type="button" class="btn btn-primary btn-sm" onclick="syncToMindBody({{ $payment->id }})">
                        <i class="fas fa-cloud-upload-alt"></i> Sync to MindBody
                    </button>
                    @else
                    <div class="text-muted">
                        <i class="fas fa-info-circle"></i> User does not have MindBody ID - sync not available
                    </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Raw Data -->
@if($payment->skipcash_response || $payment->mindbody_response)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-code"></i> Raw Response Data
                </h6>
            </div>
            <div class="card-body">
                @if($payment->skipcash_response)
                <div class="mb-3">
                    <h6 class="text-muted">SkipCash Response:</h6>
                    <pre class="bg-light p-2 small">{{ json_encode($payment->skipcash_response, JSON_PRETTY_PRINT) }}</pre>
                </div>
                @endif
                
                @if($payment->mindbody_response)
                <div class="mb-3">
                    <h6 class="text-muted">MindBody Response:</h6>
                    <pre class="bg-light p-2 small">{{ json_encode($payment->mindbody_response, JSON_PRETTY_PRINT) }}</pre>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

@if($payment->description)
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h6 class="card-title mb-0">
                    <i class="fas fa-sticky-note"></i> Description
                </h6>
            </div>
            <div class="card-body">
                {{ $payment->description }}
            </div>
        </div>
    </div>
</div>
@endif