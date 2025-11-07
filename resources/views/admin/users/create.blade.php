@extends('layouts.admin')

@section('title', 'Add New User')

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
                            <li class="breadcrumb-item active">Add New User</li>
                        </ol>
                    </nav>
                    <h2 class="gym-title mb-0">Add New User</h2>
                </div>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Back to Users
                </a>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST" id="userForm">
                @csrf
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
                                               id="name" name="name" value="{{ old('name') }}" required>
                                        @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" 
                                               id="email" name="email" value="{{ old('email') }}" required>
                                        @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" 
                                               id="phone" name="phone" value="{{ old('phone') }}">
                                        @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" 
                                               id="password" name="password" required>
                                        <div class="form-text">Minimum 8 characters</div>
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
                                               id="membership_id" name="membership_id" value="{{ old('membership_id') }}">
                                        <div class="form-text">Auto-generated if left empty</div>
                                        @error('membership_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="membership_type" class="form-label">Membership Type</label>
                                        <select class="form-select @error('membership_type') is-invalid @enderror" 
                                                id="membership_type" name="membership_type">
                                            <option value="">Select membership type</option>
                                            <option value="basic" {{ old('membership_type') == 'basic' ? 'selected' : '' }}>Basic</option>
                                            <option value="premium" {{ old('membership_type') == 'premium' ? 'selected' : '' }}>Premium</option>
                                            <option value="vip" {{ old('membership_type') == 'vip' ? 'selected' : '' }}>VIP</option>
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
                                            <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                            <option value="suspended" {{ old('status') == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                        </select>
                                        @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="member_id" class="form-label">Internal Member ID</label>
                                        <input type="text" class="form-control @error('member_id') is-invalid @enderror" 
                                               id="member_id" name="member_id" value="{{ old('member_id') }}">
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
                                               id="openpath_user_id" name="openpath_user_id" value="{{ old('openpath_user_id') }}">
                                        <div class="form-text">Unique identifier from OpenPath system</div>
                                        @error('openpath_user_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="access_card_id" class="form-label">Access Card ID</label>
                                        <input type="text" class="form-control @error('access_card_id') is-invalid @enderror" 
                                               id="access_card_id" name="access_card_id" value="{{ old('access_card_id') }}">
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
                                               id="mindbody_id" name="mindbody_id" value="{{ old('mindbody_id') }}">
                                        <div class="form-text">User ID from MindBody system</div>
                                        @error('mindbody_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="face_recognition_id" class="form-label">Face Recognition ID</label>
                                        <input type="text" class="form-control @error('face_recognition_id') is-invalid @enderror" 
                                               id="face_recognition_id" name="face_recognition_id" value="{{ old('face_recognition_id') }}">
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
                                               id="emergency_contact" name="emergency_contact" value="{{ old('emergency_contact') }}">
                                        <div class="form-text">Name and phone number</div>
                                        @error('emergency_contact')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check mt-4">
                                            <input class="form-check-input" type="checkbox" id="is_admin" name="is_admin" 
                                                   value="1" {{ old('is_admin') ? 'checked' : '' }}>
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
                                              id="medical_notes" name="medical_notes" rows="3">{{ old('medical_notes') }}</textarea>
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
                                               value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">
                                            Account Active
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="email_verified" name="email_verified" 
                                               value="1" {{ old('email_verified') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="email_verified">
                                            Email Verified
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Notifications</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="receive_notifications" 
                                               name="receive_notifications" value="1" {{ old('receive_notifications', true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="receive_notifications">
                                            Email Notifications
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="receive_sms" 
                                               name="receive_sms" value="1" {{ old('receive_sms') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="receive_sms">
                                            SMS Notifications
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info me-2"></i>Help</h6>
                            </div>
                            <div class="card-body">
                                <ul class="list-unstyled small">
                                    <li class="mb-2"><strong>Membership ID:</strong> Will be auto-generated if not provided</li>
                                    <li class="mb-2"><strong>OpenPath ID:</strong> Required for door access integration</li>
                                    <li class="mb-2"><strong>MindBody ID:</strong> Syncs with existing membership system</li>
                                    <li class="mb-2"><strong>Face Recognition:</strong> Set up after user enrollment</li>
                                </ul>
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
                                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i>Cancel
                                    </a>
                                    <div>
                                        <button type="button" class="btn btn-outline-primary me-2" onclick="saveAsDraft()">
                                            <i class="fas fa-save me-1"></i>Save as Draft
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-plus me-1"></i>Create User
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
function saveAsDraft() {
    const form = document.getElementById('userForm');
    const statusField = document.getElementById('status');
    statusField.value = 'inactive';
    form.submit();
}

// Auto-generate membership ID if not provided
document.getElementById('name').addEventListener('blur', function() {
    const membershipId = document.getElementById('membership_id');
    if (!membershipId.value && this.value) {
        const prefix = 'GYM';
        const timestamp = Date.now().toString().slice(-6);
        const initials = this.value.split(' ').map(word => word.charAt(0)).join('').toUpperCase();
        membershipId.value = prefix + initials + timestamp;
    }
});

// Auto-generate member ID based on membership ID
document.getElementById('membership_id').addEventListener('blur', function() {
    const memberId = document.getElementById('member_id');
    if (!memberId.value && this.value) {
        memberId.value = this.value;
    }
});
</script>
@endsection