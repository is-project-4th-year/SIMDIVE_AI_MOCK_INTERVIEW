@extends('layouts.admin')

@section('title', 'Analytics - SimDive Admin')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Analytics Dashboard</h1>
                <div class="btn-group" role="group">
                    <button class="btn btn-outline-primary" id="refreshData">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                    <button class="btn btn-outline-secondary">
                        <i class="fas fa-download me-2"></i>Export Report
                    </button>
                </div>
            </div>

            <!-- Date Range Picker -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Date Range</label>
                            <select class="form-select" id="dateRange">
                                <option value="7">Last 7 days</option>
                                <option value="30" selected>Last 30 days</option>
                                <option value="90">Last 90 days</option>
                                <option value="365">Last year</option>
                                <option value="custom">Custom range</option>
                            </select>
                        </div>
                        <div class="col-md-3" id="startDateContainer" style="display: none;">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="startDate">
                        </div>
                        <div class="col-md-3" id="endDateContainer" style="display: none;">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" id="endDate">
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary w-100" id="applyFilters">
                                Apply Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Users</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="totalUsers">{{ $stats['totalUsers'] ?? 0 }}</div>
                                    <div class="text-xs text-success" id="userGrowth">
                                        <i class="fas fa-arrow-up"></i> +{{ $stats['userGrowth'] ?? 0 }}% from last month
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Total Sessions</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="totalSessions">{{ $stats['totalSessions'] ?? 0 }}</div>
                                    <div class="text-xs text-success" id="sessionGrowth">
                                        <i class="fas fa-arrow-up"></i> +{{ $stats['sessionGrowth'] ?? 0 }}% from last month
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-code fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Active Sessions</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="activeSessions">{{ $stats['activeSessions'] ?? 0 }}</div>
                                    <div class="text-xs text-muted">Currently running</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-play-circle fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Avg. Score</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="avgScore">{{ number_format($stats['averageScore'] ?? 0, 1) }}%</div>
                                    <div class="text-xs text-muted">Across all sessions</div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">User Registration Trend</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="userGrowthChart" width="100%" height="300"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Session Status Distribution</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="sessionStatusChart" width="100%" height="300"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Charts -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Sessions by Difficulty</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="difficultyChart" width="100%" height="250"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Sessions by Programming Language</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="languageChart" width="100%" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Performers Table -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Top Performing Users</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="topPerformersTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Rank</th>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Sessions Completed</th>
                                    <th>Average Score</th>
                                    <th>Last Activity</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($topPerformers ?? [] as $index => $performer)
                                <tr>
                                    <td>
                                        @if($index === 0)
                                            <i class="fas fa-trophy text-warning"></i>
                                        @elseif($index === 1)
                                            <i class="fas fa-medal text-secondary"></i>
                                        @elseif($index === 2)
                                            <i class="fas fa-award text-danger"></i>
                                        @else
                                            {{ $index + 1 }}
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle me-2">
                                                {{ strtoupper(substr($performer['name'], 0, 1)) }}
                                            </div>
                                            <div class="fw-bold">{{ $performer['name'] }}</div>
                                        </div>
                                    </td>
                                    <td>{{ $performer['email'] }}</td>
                                    <td><span class="badge bg-primary">{{ $performer['sessions_count'] ?? 0 }}</span></td>
                                    <td><span class="badge bg-success">{{ number_format($performer['avgScore'], 1) }}%</span></td>
                                    <td>{{ $performer['last_activity'] ?? 'N/A' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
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

.shadow {
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important;
}
</style>
@endpush

@push('scripts')
<!-- Chart.js is now loaded via React bundle to avoid tracking prevention issues -->
<!-- For admin pages that still need Chart.js, we'll load it from a local copy -->
<script>
    // Temporary fallback: If Chart.js is not available, skip chart rendering
    if (typeof Chart === 'undefined') {
        console.warn('Chart.js not loaded. Charts will not be displayed. Please ensure Chart.js is bundled with the application.');
        // Skip chart initialization
    } else {
$(document).ready(function() {
    // Initialize charts
    initializeCharts();

    // Date range toggle
    $('#dateRange').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#startDateContainer, #endDateContainer').show();
        } else {
            $('#startDateContainer, #endDateContainer').hide();
        }
    });

    // Refresh data
    $('#refreshData').on('click', function() {
        location.reload();
    });

    // Apply filters
    $('#applyFilters').on('click', function() {
        // In a real implementation, this would make an AJAX call to update the data
        alert('Filters applied! (This would update the charts and data in a real implementation)');
    });
});

function initializeCharts() {
    // User Growth Chart
    const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
    new Chart(userGrowthCtx, {
        type: 'line',
        data: {
            labels: {{ Js::from(collect($userGrowthData)->pluck('date')) }},
            datasets: [{
                label: 'New Users',
                data: {{ Js::from(collect($userGrowthData)->pluck('users')) }},
                borderColor: '#4e73df',
                backgroundColor: 'rgba(78, 115, 223, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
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
            labels: ['Completed', 'Active', 'Draft', 'Abandoned'],
            datasets: [{
                data: [
                    {{ $sessionAnalytics['byStatus']['completed'] ?? 0 }},
                    {{ $sessionAnalytics['byStatus']['active'] ?? 0 }},
                    {{ $sessionAnalytics['byStatus']['draft'] ?? 0 }},
                    {{ $sessionAnalytics['byStatus']['abandoned'] ?? 0 }}
                ],
                backgroundColor: ['#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Difficulty Chart
    const difficultyCtx = document.getElementById('difficultyChart').getContext('2d');
    new Chart(difficultyCtx, {
        type: 'bar',
        data: {
            labels: ['Easy', 'Medium', 'Hard'],
            datasets: [{
                label: 'Sessions',
                data: [
                    {{ $sessionAnalytics['byDifficulty']['easy'] ?? 0 }},
                    {{ $sessionAnalytics['byDifficulty']['medium'] ?? 0 }},
                    {{ $sessionAnalytics['byDifficulty']['hard'] ?? 0 }}
                ],
                backgroundColor: ['#1cc88a', '#f6c23e', '#e74a3b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Language Chart
    const languageCtx = document.getElementById('languageChart').getContext('2d');
    const languageData = {{ Js::from($sessionAnalytics['byLanguage'] ?? []) }};
    new Chart(languageCtx, {
        type: 'pie',
        data: {
            labels: Object.keys(languageData),
            datasets: [{
                data: Object.values(languageData),
                backgroundColor: [
                    '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b',
                    '#6f42c1', '#20c997', '#17a2b8', '#ffc107', '#dc3545'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    } // End of Chart check
}
</script>
@endpush
