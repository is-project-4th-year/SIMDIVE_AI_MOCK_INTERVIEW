@extends('layouts.admin')

@section('title', 'Users Management - SimDive Admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Users Management</h1>
                <button class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add User
                </button>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" placeholder="Search users..." id="searchInput">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="roleFilter">
                                <option value="all">All Roles</option>
                                <option value="admin">Admin</option>
                                <option value="user">User</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="statusFilter">
                                <option value="all">All Status</option>
                                <option value="verified">Verified</option>
                                <option value="unverified">Unverified</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-secondary w-100" id="clearFilters">
                                Clear
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Users Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="usersTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Last Login</th>
                                    <th>Sessions</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $user)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle me-3">
                                                {{ strtoupper(substr($user->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold">{{ $user->name }}</div>
                                                <small class="text-muted">ID: {{ $user->id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @if($user->is_admin)
                                            <span class="badge bg-danger">Admin</span>
                                        @else
                                            <span class="badge bg-secondary">User</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($user->email_verified_at)
                                            <span class="badge bg-success">Verified</span>
                                        @else
                                            <span class="badge bg-warning">Unverified</span>
                                        @endif
                                    </td>
                                    <td>{{ $user->created_at->format('M d, Y') }}</td>
                                    <td>{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}</td>
                                    <td>
                                        <span class="badge bg-info">{{ $user->interview_sessions_count ?? 0 }}</span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary view-user" data-user-id="{{ $user->id }}" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            @if(!$user->is_admin)
                                            <button class="btn btn-sm btn-outline-warning suspend-user" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" data-is-active="{{ $user->is_active ?? 1 }}" title="{{ ($user->is_active ?? 1) ? 'Suspend User' : 'Activate User' }}">
                                                <i class="fas fa-{{ ($user->is_active ?? 1) ? 'ban' : 'check' }}"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger delete-user" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" title="Delete User">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <p class="text-muted mb-0">No users found</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($users->hasPages())
                    <div class="d-flex justify-content-center mt-4">
                        {{ $users->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 16px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('#usersTable').DataTable({
        "pageLength": 25,
        "order": [[ 4, "desc" ]],
        "columnDefs": [
            { "orderable": false, "targets": [7] }
        ]
    });

    // Search functionality
    $('#searchInput').on('keyup', function() {
        $('#usersTable').DataTable().search($(this).val()).draw();
    });

    // Role filter
    $('#roleFilter').on('change', function() {
        const value = $(this).val();
        if (value === 'all') {
            $('#usersTable').DataTable().column(2).search('').draw();
        } else {
            $('#usersTable').DataTable().column(2).search(value === 'admin' ? 'Admin' : 'User', true, false).draw();
        }
    });

    // Status filter
    $('#statusFilter').on('change', function() {
        const value = $(this).val();
        if (value === 'all') {
            $('#usersTable').DataTable().column(3).search('').draw();
        } else {
            $('#usersTable').DataTable().column(3).search(value === 'verified' ? 'Verified' : 'Unverified', true, false).draw();
        }
    });

    // Clear filters
    $('#clearFilters').on('click', function() {
        $('#searchInput').val('');
        $('#roleFilter').val('all');
        $('#statusFilter').val('all');
        $('#usersTable').DataTable().search('').columns().search('').draw();
    });

    // Delete user
    $(document).on('click', '.delete-user', function() {
        const userId = $(this).data('user-id');
        const userName = $(this).data('user-name');
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone.`)) {
            return;
        }

        // Disable button and show loading
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: `/admin/users/${userId}`,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    alert('User deleted successfully!');
                    // Reload page to refresh table
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to delete user'));
                    $button.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to delete user';
                alert('Error: ' + message);
                $button.prop('disabled', false).html('<i class="fas fa-trash"></i>');
            }
        });
    });

    // Suspend/Activate user
    $(document).on('click', '.suspend-user', function() {
        const userId = $(this).data('user-id');
        const userName = $(this).data('user-name');
        const isActive = $(this).data('is-active');
        const action = isActive ? 'suspend' : 'activate';
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to ${action} user "${userName}"?`)) {
            return;
        }

        // Disable button and show loading
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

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

    // View user details
    $(document).on('click', '.view-user', function() {
        const userId = $(this).data('user-id');
        // Navigate to user details page (implement as needed)
        window.location.href = `/admin/users/${userId}`;
    });
});
</script>
@endpush
