@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="container-fluid admin-dashboard-container">
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 text-primary rounded p-3">
                                <i class="bi bi-people-fill fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1 text-muted">Total Users</h6>
                            <h4 class="mb-0 fw-bold">{{ number_format($stats['totalUsers']) }}</h4>
                            <small class="text-success">
                                <i class="bi bi-arrow-up"></i> +{{ $stats['userGrowth'] }}%
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 text-success rounded p-3">
                                <i class="bi bi-play-circle-fill fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1 text-muted">Total Sessions</h6>
                            <h4 class="mb-0 fw-bold">{{ number_format($stats['totalSessions']) }}</h4>
                            <small class="text-success">
                                <i class="bi bi-arrow-up"></i> +{{ $stats['sessionGrowth'] }}%
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-info bg-opacity-10 text-info rounded p-3">
                                <i class="bi bi-activity fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1 text-muted">Active Sessions</h6>
                            <h4 class="mb-0 fw-bold">{{ number_format($stats['activeSessions']) }}</h4>
                            <small class="text-muted">Currently Running</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 text-warning rounded p-3">
                                <i class="bi bi-trophy-fill fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="card-title mb-1 text-muted">Average Score</h6>
                            <h4 class="mb-0 fw-bold">{{ round($stats['averageScore']) }}%</h4>
                            <small class="text-muted">Completion Rate</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h5 class="card-title mb-0 fw-bold">User Growth</h5>
                    <small class="text-muted">Last 30 days</small>
                </div>
                <div class="card-body">
                    <canvas id="userGrowthChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h5 class="card-title mb-0 fw-bold">Session Analytics</h5>
                    <small class="text-muted">By Status</small>
                </div>
                <div class="card-body">
                    <canvas id="sessionStatusChart" width="200" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0 fw-bold">Recent Sessions</h5>
                        <small class="text-muted">Latest interview sessions</small>
                    </div>
                    <a href="{{ route('admin.sessions') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="border-0 fw-semibold">Title</th>
                                    <th class="border-0 fw-semibold">User</th>
                                    <th class="border-0 fw-semibold">Status</th>
                                    <th class="border-0 fw-semibold">Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentSessions as $session)
                                <tr>
                                    <td class="fw-semibold">{{ Str::limit($session['title'], 30) }}</td>
                                    <td>{{ $session['user'] }}</td>
                                    <td>
                                        <span class="badge bg-{{ $session['status'] === 'completed' ? 'success' : ($session['status'] === 'active' ? 'info' : 'secondary') }}">
                                            {{ ucfirst($session['status']) }}
                                        </span>
                                    </td>
                                    <td>{{ $session['score'] ? $session['score'] . '%' : '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No recent sessions</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0 fw-bold">Top Performers</h5>
                        <small class="text-muted">Highest average scores</small>
                    </div>
                    <a href="{{ route('admin.users') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="border-0 fw-semibold">Name</th>
                                    <th class="border-0 fw-semibold">Email</th>
                                    <th class="border-0 fw-semibold">Avg Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topPerformers as $performer)
                                <tr>
                                    <td class="fw-semibold">{{ $performer['name'] }}</td>
                                    <td class="text-muted">{{ Str::limit($performer['email'], 25) }}</td>
                                    <td>
                                        <span class="badge bg-success">{{ round($performer['avgScore']) }}%</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">No performers yet</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h5 class="card-title mb-0 fw-bold">Recent Activity</h5>
                    <small class="text-muted">Live updates on user and session activity</small>
                </div>
                <div class="card-body">
                    <div class="row">
                        @forelse(array_merge($recentActivity['recentUsers'] ?? [], $recentActivity['recentSessions'] ?? []) as $activity)
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-center p-3 bg-light rounded">
                                <div class="flex-shrink-0 me-3">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded p-2">
                                        <i class="bi bi-{{ $activity['type'] === 'user_registered' ? 'person-plus' : 'play-circle' }}"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <p class="mb-0 fw-semibold">{{ $activity['message'] }}</p>
                                    <small class="text-muted">{{ $activity['time'] }}</small>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12 text-center text-muted py-4">
                            <i class="bi bi-activity display-4 mb-3"></i>
                            <p>No recent activity</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // User Growth Chart
    const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
    new Chart(userGrowthCtx, {
        type: 'line',
        data: {
            labels: {{ Js::from(collect($userGrowthData)->pluck('date')) }},
            datasets: [{
                label: 'New Users',
                data: {{ Js::from(collect($userGrowthData)->pluck('users')) }},
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        display: false
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Session Status Chart
    const sessionStatusCtx = document.getElementById('sessionStatusChart').getContext('2d');
    new Chart(sessionStatusCtx, {
        type: 'doughnut',
        data: {
            labels: {{ Js::from(collect($sessionAnalytics['byStatus'])->keys()) }},
            datasets: [{
                data: {{ Js::from(collect($sessionAnalytics['byStatus'])->values()) }},
                backgroundColor: [
                    '#198754', // completed
                    '#0dcaf0', // active
                    '#ffc107', // paused
                    '#6c757d', // draft
                    '#dc3545'  // abandoned
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>
@endpush
@endsection
