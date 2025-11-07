@extends('layouts.admin')

@section('content')
<div class="container">
    <h2 class="mb-4">Add Payment</h2>
    <form method="POST" action="{{ route('admin.payments.store') }}">
        @csrf
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label for="user_id" class="form-label">User</label>
                <select class="form-select" id="user_id" name="user_id" required>
                    <option value="">Select User</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="amount" class="form-label">Amount</label>
                <input type="number" step="0.01" class="form-control" id="amount" name="amount" required>
            </div>
            <div class="col-md-2">
                <label for="currency" class="form-label">Currency</label>
                <input type="text" class="form-control" id="currency" name="currency" value="USD" maxlength="3" required>
            </div>
            <div class="col-md-2">
                <label for="type" class="form-label">Type</label>
                <select class="form-select" id="type" name="type" required>
                    @foreach($paymentTypes as $type)
                        <option value="{{ $type }}">{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status" required>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="completed">Completed</option>
                    <option value="failed">Failed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label for="payment_method" class="form-label">Payment Method</label>
                <select class="form-select" id="payment_method" name="payment_method" required>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method }}">{{ ucfirst($method) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="subscription_id" class="form-label">Subscription (optional)</label>
                <select class="form-select" id="subscription_id" name="subscription_id">
                    <option value="">None</option>
                    @foreach($subscriptionOptions as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->plan_name }} (User #{{ $sub->user_id }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="1"></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Add Payment</button>
        <a href="{{ route('admin.payments.index') }}" class="btn btn-secondary ms-2">Cancel</a>
    </form>
</div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <style>
        /* Use only Bootstrap 5 theme for Select2 */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px !important;
            height: 38px !important;
            padding: 0.375rem 0.75rem !important;
            border-radius: 0.375rem !important;
            border: 1px solid #ced4da !important;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            background-color: #fff !important;
            box-shadow: none !important;
            display: flex;
            align-items: center;
        }
        .select2-container--bootstrap-5 .select2-selection__rendered {
            line-height: 1.5 !important;
            padding-left: 0 !important;
        }
        .select2-container--bootstrap-5 .select2-selection__arrow {
            height: 38px !important;
            right: 10px !important;
        }
        .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: #86b7fe !important;
            box-shadow: 0 0 0 0.25rem rgba(13,110,253,.25) !important;
        }
        .form-select, .form-control {
            border-radius: 0.375rem;
            border: 1px solid #ced4da;
            min-height: 38px;
        }
        /* Fix Select2 dropdown z-index and width */
        .select2-container {
            width: 100% !important;
            z-index: 9999 !important;
        }
        .select2-dropdown {
            z-index: 99999 !important;
        }
    </style>
@endpush
@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#user_id').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select User',
                allowClear: true,
                dropdownParent: $('#user_id').parent()
            });
        });
    </script>
@endpush
