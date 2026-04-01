@extends('layouts.admin')

@section('title', 'Sessions Management - SimDive Admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Interview Sessions</h1>
                <div class="btn-group" role="group">
                    <button class="btn btn-outline-primary">
                        <i class="fas fa-download me-2"></i>Export
                    </button>
                    <button class="btn btn-outline-secondary">
                        <i class="fas fa-filter me-2"></i>Advanced Filters
                    </button>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-left-primary">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Sessions
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total'] ?? 0 }}</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-code fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-success">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Completed
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['completed'] ?? 0 }}</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-info">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Active
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['active'] ?? 0 }}</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-play-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-warning">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Avg. Score
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($stats['avg_score'] ?? 0, 1) }}%</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" placeholder="Search sessions..." id="searchInput">
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="statusFilter">
                                <option value="all">All Status</option>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                                <option value="draft">Draft</option>
                                <option value="abandoned">Abandoned</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="difficultyFilter">
                                <option value="all">All Difficulties</option>
                                <option value="easy">Easy</option>
                                <option value="medium">Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="date" class="form-control" id="dateFilter" placeholder="Filter by date">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-secondary w-100" id="clearFilters">
                                Clear
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sessions Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="sessionsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Title</th>
                                    <th>User</th>
                                    <th>Status</th>
                                    <th>Difficulty</th>
                                    <th>Language</th>
                                    <th>Score</th>
                                    <th>Duration</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sessions as $session)
                                <tr>
                                    <td>
                                        <div>
                                            <div class="fw-bold">{{ $session->title ?? 'Untitled Session' }}</div>
                                            <small class="text-muted">ID: {{ $session->id }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle me-2">
                                                {{ strtoupper(substr($session->user->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold">{{ $session->user->name }}</div>
                                                <small class="text-muted">{{ $session->user->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @switch($session->status)
                                            @case('active')
                                                <span class="badge bg-success">Active</span>
                                                @break
                                            @case('completed')
                                                <span class="badge bg-primary">Completed</span>
                                                @break
                                            @case('draft')
                                                <span class="badge bg-secondary">Draft</span>
                                                @break
                                            @case('abandoned')
                                                <span class="badge bg-warning">Abandoned</span>
                                                @break
                                            @default
                                                <span class="badge bg-light text-dark">{{ ucfirst($session->status) }}</span>
                                        @endswitch
                                    </td>
                                    <td>
                                        @if($session->difficulty)
                                            <span class="badge bg-info">{{ ucfirst($session->difficulty) }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($session->language)
                                            <span class="badge bg-light text-dark">{{ $session->language }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($session->score)
                                            <span class="badge bg-success">{{ $session->score }}%</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($session->duration_minutes)
                                            {{ $session->duration_minutes }}m
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $session->created_at->format('M d, Y H:i') }}</td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary view-session" data-session-id="{{ $session->id }}" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-warning reset-session" data-session-id="{{ $session->id }}" data-session-title="{{ $session->title }}" title="Reset Session">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger delete-session" data-session-id="{{ $session->id }}" data-session-title="{{ $session->title }}" title="Delete Session">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($sessions->hasPages())
                    <div class="d-flex justify-content-center mt-4">
                        {{ $sessions->links() }}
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
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 12px;
}

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}

.text-primary {
    color: #5a5c69 !important;
}

.text-success {
    color: #1cc88a !important;
}

.text-info {
    color: #36b9cc !important;
}

.text-warning {
    color: #f6c23e !important;
}

.text-gray-800 {
    color: #5a5c69 !important;
}

.text-gray-300 {
    color: #dddfeb !important;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('#sessionsTable').DataTable({
        "pageLength": 25,
        "order": [[ 7, "desc" ]],
        "columnDefs": [
            { "orderable": false, "targets": [8] }
        ]
    });

    // Search functionality
    $('#searchInput').on('keyup', function() {
        $('#sessionsTable').DataTable().search($(this).val()).draw();
    });

    // Status filter
    $('#statusFilter').on('change', function() {
        const value = $(this).val();
        $('#sessionsTable').DataTable().column(2).search(value === 'all' ? '' : value, true, false).draw();
    });

    // Difficulty filter
    $('#difficultyFilter').on('change', function() {
        const value = $(this).val();
        $('#sessionsTable').DataTable().column(3).search(value === 'all' ? '' : value, true, false).draw();
    });

    // Date filter
    $('#dateFilter').on('change', function() {
        const value = $(this).val();
        $('#sessionsTable').DataTable().column(7).search(value, true, false).draw();
    });

    // Clear filters
    $('#clearFilters').on('click', function() {
        $('#searchInput').val('');
        $('#statusFilter').val('all');
        $('#difficultyFilter').val('all');
        $('#dateFilter').val('');
        $('#sessionsTable').DataTable().search('').columns().search('').draw();
    });

    // View session details
    $(document).on('click', '.view-session', function() {
        const sessionId = $(this).data('session-id');
        window.location.href = `/admin/sessions/${sessionId}`;
    });

    // Reset session
    $(document).on('click', '.reset-session', function() {
        const sessionId = $(this).data('session-id');
        const sessionTitle = $(this).data('session-title');
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to reset session "${sessionTitle}"? This will clear all progress and scores.`)) {
            return;
        }

        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: `/admin/sessions/${sessionId}/reset`,
            type: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    alert('Session reset successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to reset session'));
                    $button.prop('disabled', false).html('<i class="fas fa-redo"></i>');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to reset session';
                alert('Error: ' + message);
                $button.prop('disabled', false).html('<i class="fas fa-redo"></i>');
            }
        });
    });

    // Delete session
    $(document).on('click', '.delete-session', function() {
        const sessionId = $(this).data('session-id');
        const sessionTitle = $(this).data('session-title');
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to delete session "${sessionTitle}"? This action cannot be undone.`)) {
            return;
        }

        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: `/admin/sessions/${sessionId}`,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    alert('Session deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (response.message || 'Failed to delete session'));
                    $button.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to delete session';
                alert('Error: ' + message);
                $button.prop('disabled', false).html('<i class="fas fa-trash"></i>');
            }
        });
    });
});
</script>
@endpush
