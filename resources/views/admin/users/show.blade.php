@extends('layouts.admin')

@section('title', 'User Details - SimDive Admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Back Button -->
            <div class="mb-4">
                <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Users
                </a>
            </div>

            <!-- User Details Card -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-user me-2"></i>User Details
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3">Basic Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Name:</th>
                                    <td>{{ $user->name }}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td>{{ $user->email }}</td>
                                </tr>
                                <tr>
                                    <th>User ID:</th>
                                    <td>{{ $user->id }}</td>
                                </tr>
                                <tr>
                                    <th>Role:</th>
                                    <td>
                                        @if($user->is_admin)
                                            <span class="badge bg-danger">Admin</span>
                                        @else
                                            <span class="badge bg-secondary">User</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if($user->is_active ?? true)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-warning">Suspended</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Email Verified:</th>
                                    <td>
                                        @if($user->email_verified_at)
                                            <span class="badge bg-success">
                                                <i class="fas fa-check me-1"></i>Verified
                                            </span>
                                            <small class="text-muted d-block">{{ $user->email_verified_at->format('M d, Y H:i') }}</small>
                                        @else
                                            <span class="badge bg-warning">
                                                <i class="fas fa-times me-1"></i>Unverified
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div class="col-md-6">
                            <h5 class="mb-3">Account Activity</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">Joined:</th>
                                    <td>{{ $user->created_at->format('M d, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Last Updated:</th>
                                    <td>{{ $user->updated_at->format('M d, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>Last Login:</th>
                                    <td>{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}</td>
                                </tr>
                                <tr>
                                    <th>Interview Sessions:</th>
                                    <td>
                                        <span class="badge bg-info">{{ $user->interview_sessions_count ?? 0 }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Actions -->
                    @if(!$user->is_admin)
                    <div class="mt-4 pt-4 border-top">
                        <h5 class="mb-3">Actions</h5>
                        <div class="btn-group" role="group">
                            <button class="btn btn-warning suspend-user" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" data-is-active="{{ $user->is_active ?? 1 }}">
                                <i class="fas fa-{{ ($user->is_active ?? 1) ? 'ban' : 'check' }} me-2"></i>
                                {{ ($user->is_active ?? 1) ? 'Suspend User' : 'Activate User' }}
                            </button>
                            <button class="btn btn-danger delete-user" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}">
                                <i class="fas fa-trash me-2"></i>Delete User
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Delete user
    $('.delete-user').on('click', function() {
        const userId = $(this).data('user-id');
        const userName = $(this).data('user-name');
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone.`)) {
            return;
        }

        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Deleting...');

        $.ajax({
            url: `/admin/users/${userId}`,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    alert('User deleted successfully!');
                    window.location.href = '/admin/users';
                } else {
                    alert('Error: ' + (response.message || 'Failed to delete user'));
                    $button.prop('disabled', false).html('<i class="fas fa-trash me-2"></i>Delete User');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to delete user';
                alert('Error: ' + message);
                $button.prop('disabled', false).html('<i class="fas fa-trash me-2"></i>Delete User');
            }
        });
    });

    // Suspend/Activate user
    $('.suspend-user').on('click', function() {
        const userId = $(this).data('user-id');
        const userName = $(this).data('user-name');
        const isActive = $(this).data('is-active');
        const action = isActive ? 'suspend' : 'activate';
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to ${action} user "${userName}"?`)) {
            return;
        }

        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');

        $.ajax({
            url: `/admin/users/${userId}/toggle-status`,
            type: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    alert(`User ${action}d successfully!`);
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || `Failed to ${action} user`));
                    $button.prop('disabled', false);
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || `Failed to ${action} user`;
                alert('Error: ' + message);
                $button.prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
