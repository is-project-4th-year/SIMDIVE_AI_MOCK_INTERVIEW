@extends('layouts.admin')

@section('title', 'Session Details - SimDive Admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Back Button -->
            <div class="mb-4">
                <a href="{{ route('admin.sessions') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Sessions
                a>
            </div>

            <!-- Session Details Card -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-code me-2"></i>Session Details
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="session-details-section">
                                <h5>Basic Information</h5>
                                <table class="session-info-table">
                                    <tr>
                                        <th>Session ID:</th>
                                        <td>{{ $session->id }}</td>
                                    </tr>
                                    <tr>
                                        <th>Title:</th>
                                        <td>{{ $session->title ?? 'Untitled Session' }}</td>
                                    </tr>
                                    <tr>
                                        <th>User:</th>
                                        <td>
                                            <div>{{ $session->user->name }}</div>
                                            <small class="text-muted">{{ $session->user->email }}</small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Type:</th>
                                        <td><span class="badge bg-info">{{ ucfirst($session->type ?? 'N/A') }}</span></td>
                                    </tr>
                                    <tr>
                                        <th>Difficulty:</th>
                                        <td>
                                            @if($session->difficulty)
                                                <span class="badge bg-warning">{{ ucfirst($session->difficulty) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Language:</th>
                                        <td>{{ $session->programming_language ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status:</th>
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
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="session-details-section">
                                <h5>Performance & Timing</h5>
                                <table class="session-info-table">
                                    <tr>
                                        <th>Score:</th>
                                        <td>
                                            @if($session->score)
                                                <span class="badge bg-success fs-6">{{ $session->score }}%</span>
                                            @else
                                                <span class="text-muted">Not scored yet</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Duration:</th>
                                        <td>{{ $session->duration_minutes ?? 0 }} minutes</td>
                                    </tr>
                                    <tr>
                                        <th>Time Limit:</th>
                                        <td>{{ $session->time_limit_minutes ?? 0 }} minutes</td>
                                    </tr>
                                    <tr>
                                        <th>Started At:</th>
                                        <td>{{ $session->started_at ? $session->started_at->format('M d, Y H:i') : 'Not started' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Completed At:</th>
                                        <td>{{ $session->completed_at ? $session->completed_at->format('M d, Y H:i') : 'Not completed' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Created:</th>
                                        <td>{{ $session->created_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Last Updated:</th>
                                        <td>{{ $session->updated_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    @if($session->company_name || $session->position_title || $session->job_description)
                    <hr class="session-divider">
                    <div class="session-details-section">
                        <h5>Job Details</h5>
                        <table class="session-info-table">
                            @if($session->company_name)
                            <tr>
                                <th>Company:</th>
                                <td>{{ $session->company_name }}</td>
                            </tr>
                            @endif
                            @if($session->position_title)
                            <tr>
                                <th>Position:</th>
                                <td>{{ $session->position_title }}</td>
                            </tr>
                            @endif
                            @if($session->job_description)
                            <tr>
                                <th>Description:</th>
                                <td>{{ $session->job_description }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    @endif

                    @if($session->problem_statement)
                    <hr class="session-divider">
                    <div class="session-details-section">
                        <h5>Problem Statement</h5>
                        <div class="session-content-box">
                            <pre>{{ $session->problem_statement }}</pre>
                        </div>
                    </div>
                    @endif

                    @if($session->feedback)
                    <hr class="session-divider">
                    <div class="session-details-section">
                        <h5>Feedback</h5>
                        <div class="session-content-box">
                            {{ $session->feedback }}
                        </div>
                    </div>
                    @endif

                    @if($session->notes)
                    <hr class="session-divider">
                    <div class="session-details-section">
                        <h5>Notes</h5>
                        <div class="session-content-box">
                            {{ $session->notes }}
                        </div>
                    </div>
                    @endif

                    <!-- Actions -->
                    <hr class="session-divider">
                    <div class="session-details-section">
                        <h5>Actions</h5>
                        <div class="session-actions-group">
                            <button class="btn btn-warning reset-session" data-session-id="{{ $session->id }}" data-session-title="{{ $session->title }}">
                                <i class="fas fa-redo me-2"></i>Reset Session
                            </button>
                            <button class="btn btn-danger delete-session" data-session-id="{{ $session->id }}" data-session-title="{{ $session->title }}">
                                <i class="fas fa-trash me-2"></i>Delete Session
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Reset session
    $('.reset-session').on('click', function() {
        const sessionId = $(this).data('session-id');
        const sessionTitle = $(this).data('session-title');
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to reset session "${sessionTitle}"? This will clear all progress and scores.`)) {
            return;
        }

        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Resetting...');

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
                    $button.prop('disabled', false).html('<i class="fas fa-redo me-2"></i>Reset Session');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to reset session';
                alert('Error: ' + message);
                $button.prop('disabled', false).html('<i class="fas fa-redo me-2"></i>Reset Session');
            }
        });
    });

    // Delete session
    $('.delete-session').on('click', function() {
        const sessionId = $(this).data('session-id');
        const sessionTitle = $(this).data('session-title');
        const $button = $(this);
        
        if (!confirm(`Are you sure you want to delete session "${sessionTitle}"? This action cannot be undone.`)) {
            return;
        }

        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Deleting...');

        $.ajax({
            url: `/admin/sessions/${sessionId}`,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    alert('Session deleted successfully!');
                    window.location.href = '/admin/sessions';
                } else {
                    alert('Error: ' + (response.message || 'Failed to delete session'));
                    $button.prop('disabled', false).html('<i class="fas fa-trash me-2"></i>Delete Session');
                }
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'Failed to delete session';
                alert('Error: ' + message);
                $button.prop('disabled', false).html('<i class="fas fa-trash me-2"></i>Delete Session');
            }
        });
    });
});
</script>
@endpush
