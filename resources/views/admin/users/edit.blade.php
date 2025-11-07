@extends('layouts.admin')

@section('title', 'Edit User - ' . $user->name)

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
                            <li class="breadcrumb-item"><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></li>
                            <li class="breadcrumb-item active">Edit</li>
                        </ol>
                    </nav>
                    <h2 class="gym-title mb-0">Edit User</h2>
                </div>
                <div>
                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-info me-2">
                        <i class="fas fa-eye me-1"></i>View Details
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Back to Users
                    </a>
                </div>
            </div>

            <form action="{{ route('admin.users.update', $user) }}" method="POST" id="userForm">
                @csrf
                @method('PUT')
                <div class="row">
                    <!-- Basic Information -->
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-user me-2"></i>Basic Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                               id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                        @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" 
                                               id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                        @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" 
                                               id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
                                        @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">New Password</label>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" 
                                               id="password" name="password">
                                        <div class="form-text">Leave blank to keep current password</div>
                                        @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Membership Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-id-card me-2"></i>Membership Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="membership_id" class="form-label">Membership ID</label>
                                        <input type="text" class="form-control @error('membership_id') is-invalid @enderror" 
                                               id="membership_id" name="membership_id" value="{{ old('membership_id', $user->membership_id) }}">
                                        @error('membership_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="membership_type" class="form-label">Membership Type</label>
                                        <select class="form-select @error('membership_type') is-invalid @enderror" 
                                                id="membership_type" name="membership_type">
                                            <option value="">Select membership type</option>
                                            <option value="basic" {{ old('membership_type', $user->membership_type) == 'basic' ? 'selected' : '' }}>Basic</option>
                                            <option value="premium" {{ old('membership_type', $user->membership_type) == 'premium' ? 'selected' : '' }}>Premium</option>
                                            <option value="vip" {{ old('membership_type', $user->membership_type) == 'vip' ? 'selected' : '' }}>VIP</option>
                                        </select>
                                        @error('membership_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                                            <option value="active" {{ old('status', $user->status) == 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="inactive" {{ old('status', $user->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                            <option value="suspended" {{ old('status', $user->status) == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                        </select>
                                        @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="member_id" class="form-label">Internal Member ID</label>
                                        <input type="text" class="form-control @error('member_id') is-invalid @enderror" 
                                               id="member_id" name="member_id" value="{{ old('member_id', $user->member_id) }}">
                                        @error('member_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Access & Integration -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-key me-2"></i>Access & Integration</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="openpath_user_id" class="form-label">OpenPath User ID</label>
                                        <input type="text" class="form-control @error('openpath_user_id') is-invalid @enderror" 
                                               id="openpath_user_id" name="openpath_user_id" value="{{ old('openpath_user_id', $user->openpath_user_id) }}">
                                        <div class="form-text">Unique identifier from OpenPath system</div>
                                        @error('openpath_user_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="access_card_id" class="form-label">Access Card ID</label>
                                        <input type="text" class="form-control @error('access_card_id') is-invalid @enderror" 
                                               id="access_card_id" name="access_card_id" value="{{ old('access_card_id', $user->access_card_id) }}">
                                        <div class="form-text">Physical card or fob identifier</div>
                                        @error('access_card_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="mindbody_id" class="form-label">MindBody ID</label>
                                        <input type="text" class="form-control @error('mindbody_id') is-invalid @enderror" 
                                               id="mindbody_id" name="mindbody_id" value="{{ old('mindbody_id', $user->mindbody_id) }}">
                                        <div class="form-text">User ID from MindBody system</div>
                                        @error('mindbody_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="face_recognition_id" class="form-label">Face Recognition ID</label>
                                        <input type="text" class="form-control @error('face_recognition_id') is-invalid @enderror" 
                                               id="face_recognition_id" name="face_recognition_id" value="{{ old('face_recognition_id', $user->face_recognition_id) }}">
                                        <div class="form-text">Dahua face recognition identifier</div>
                                        @error('face_recognition_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Additional Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Additional Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="emergency_contact" class="form-label">Emergency Contact</label>
                                        <input type="text" class="form-control @error('emergency_contact') is-invalid @enderror" 
                                               id="emergency_contact" name="emergency_contact" value="{{ old('emergency_contact', $user->emergency_contact) }}">
                                        <div class="form-text">Name and phone number</div>
                                        @error('emergency_contact')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" id="is_admin" name="is_admin" 
                                                   value="1" {{ old('is_admin', $user->is_admin) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="is_admin">
                                                Grant Admin Access
                                            </label>
                                            <div class="form-text">User will have access to admin panel</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="medical_notes" class="form-label">Medical Notes</label>
                                    <textarea class="form-control @error('medical_notes') is-invalid @enderror" 
                                              id="medical_notes" name="medical_notes" rows="3">{{ old('medical_notes', $user->medical_notes) }}</textarea>
                                    <div class="form-text">Any medical conditions or notes</div>
                                    @error('medical_notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-cogs me-2"></i>Settings</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Account Settings</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                               value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">
                                            Account Active
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="email_verified" name="email_verified" 
                                               value="1" {{ old('email_verified', $user->email_verified_at ? true : false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="email_verified">
                                            Email Verified
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notifications</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="receive_notifications" 
                                               name="receive_notifications" value="1" {{ old('receive_notifications', $user->receive_notifications ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="receive_notifications">
                                            Email Notifications
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="receive_sms" 
                                               name="receive_sms" value="1" {{ old('receive_sms', $user->receive_sms ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="receive_sms">
                                            SMS Notifications
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-clock me-2"></i>Account Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-borderless table-sm">
                                    <tr>
                                        <td class="fw-bold">Created:</td>
                                        <td>{{ $user->created_at->format('M j, Y') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Last Updated:</td>
                                        <td>{{ $user->updated_at->format('M j, Y') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Last Login:</td>
                                        <td>{{ $user->last_access_at ? $user->last_access_at->format('M j, Y') : 'Never' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Total Access:</td>
                                        <td>{{ $user->accessLogs->count() }} times</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h6>
                            </div>
                            <div class="card-body">
                                @if(!$user->is_admin)
                                <div class="mb-3">
                                    <button type="button" class="btn btn-outline-warning btn-sm w-100" onclick="suspendUser()">
                                        <i class="fas fa-pause me-1"></i>Suspend Account
                                    </button>
                                </div>
                                <div class="mb-3">
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="deleteUser()">
                                        <i class="fas fa-trash me-1"></i>Delete Account
                                    </button>
                                </div>
                                @else
                                <p class="text-muted small">Admin accounts cannot be suspended or deleted.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Cancel
                                    </a>
                                    <div>
                                        <button type="submit" name="action" value="save_continue" class="btn btn-outline-primary me-2">
                                            <i class="fas fa-save me-1"></i>Save & Continue
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-check me-1"></i>Save Changes
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function suspendUser() {
    if (confirm('Are you sure you want to suspend this user account?')) {
        document.getElementById('status').value = 'suspended';
        document.getElementById('userForm').submit();
    }
}

function deleteUser() {
    if (confirm('Are you sure you want to delete this user account? This action cannot be undone.')) {
        const deleteForm = document.createElement('form');
        deleteForm.method = 'POST';
        deleteForm.action = '{{ route("admin.users.destroy", $user) }}';
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        deleteForm.appendChild(csrfToken);
        deleteForm.appendChild(methodField);
        document.body.appendChild(deleteForm);
        deleteForm.submit();
    }
}
</script>
@endsection