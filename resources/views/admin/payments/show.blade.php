@extends('layouts.admin')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow border-0 mb-4">
                <div class="card-header bg-primary text-white d-flex align-items-center justify-content-between">
                    <div>
                        <i class="fas fa-money-bill-wave fa-lg me-2"></i>
                        <span class="fs-5">Payment Details</span>
                    </div>
                    <span class="badge bg-secondary">#{{ $payment->id }}</span>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6 mb-2">
                            <h6 class="text-muted mb-1">User</h6>
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width:40px;height:40px;">
                                    <span class="text-white fw-bold">{{ strtoupper(substr($payment->user->name, 0, 2)) }}</span>
                                </div>
                                <div>
                                    <div class="fw-bold">{{ $payment->user->name }}</div>
                                    <small class="text-muted">{{ $payment->user->email }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <h6 class="text-muted mb-1">Amount</h6>
                            <span class="fs-4 fw-bold text-success">${{ number_format($payment->amount, 2) }}</span>
                            <span class="badge bg-light text-dark ms-2">{{ strtoupper($payment->currency) }}</span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <h6 class="text-muted mb-1">Type</h6>
                            <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $payment->type)) }}</span>
                        </div>
                        <div class="col-md-4 mb-2">
                            <h6 class="text-muted mb-1">Status</h6>
                            @switch($payment->status)
                                @case('completed')
                                    <span class="badge bg-success"><i class="fas fa-check"></i> Completed</span>
                                    @break
                                @case('pending')
                                    <span class="badge bg-warning"><i class="fas fa-clock"></i> Pending</span>
                                    @break
                                @case('failed')
                                    <span class="badge bg-danger"><i class="fas fa-times"></i> Failed</span>
                                    @break
                                @case('refunded')
                                    <span class="badge bg-secondary"><i class="fas fa-undo"></i> Refunded</span>
                                    @break
                                @default
                                    <span class="badge bg-light text-dark">{{ ucfirst($payment->status) }}</span>
                            @endswitch
                        </div>
                        <div class="col-md-4 mb-2">
                            <h6 class="text-muted mb-1">Payment Method</h6>
                            <span class="badge bg-primary">{{ ucfirst($payment->payment_method) }}</span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <h6 class="text-muted mb-1">MindBody Sync</h6>
                            @if($payment->mindbody_synced)
                                <span class="badge bg-success"><i class="fas fa-check"></i> Synced</span>
                                @if($payment->mindbody_synced_at)
                                    <br><small class="text-muted">{{ $payment->mindbody_synced_at->format('M j, Y H:i') }}</small>
                                @endif
                            @elseif($payment->mindbody_error)
                                <span class="badge bg-danger"><i class="fas fa-exclamation-triangle"></i> Failed</span>
                                <br><small class="text-danger">{{ Str::limit($payment->mindbody_error, 30) }}</small>
                            @else
                                <span class="badge bg-warning"><i class="fas fa-clock"></i> Pending</span>
                            @endif
                        </div>
                        <div class="col-md-4 mb-2">
                            <h6 class="text-muted mb-1">Date</h6>
                            <span class="fw-bold">{{ $payment->created_at->format('M j, Y H:i') }}</span>
                        </div>
                        <div class="col-md-4 mb-2">
                            <h6 class="text-muted mb-1">Subscription</h6>
                            @if($payment->subscription)
                                <span class="badge bg-info">{{ $payment->subscription->plan_name }}</span>
                            @else
                                <span class="text-muted">None</span>
                            @endif
                        </div>
                    </div>
                    @if($payment->description)
                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Description</h6>
                        <div class="border rounded p-2 bg-light">{{ $payment->description }}</div>
                    </div>
                    @endif
                </div>
                <div class="card-footer bg-light d-flex justify-content-between align-items-center">
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Payments
                    </a>
                    <span class="text-muted small">Payment ID: #{{ $payment->id }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
