<!-- Sidebar -->
<div id="adminSidebar" class="admin-sidebar bg-white border-end">
    <div class="p-4 border-bottom">
        <div class="d-flex align-items-center">
            <div class="sidebar-logo bg-primary text-white rounded d-flex align-items-center justify-content-center me-3">
                <i class="bi bi-rocket-takeoff"></i>
            </div>
            <div>
                <h6 class="mb-0 fw-bold text-primary">SimDive</h6>
                <small class="text-muted">Admin Panel</small>
            </div>
        </div>
    </div>

    <nav class="p-3">
        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a href="{{ route('admin.dashboard') }}"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded {{ request()->routeIs('admin.dashboard') ? 'bg-primary text-white' : 'text-dark' }}">
                    <i class="bi bi-house-door me-3"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="{{ route('admin.users') }}"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded {{ request()->routeIs('admin.users') ? 'bg-primary text-white' : 'text-dark' }}">
                    <i class="bi bi-people me-3"></i>
                    <span>Users</span>
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="{{ route('admin.sessions') }}"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded {{ request()->routeIs('admin.sessions') ? 'bg-primary text-white' : 'text-dark' }}">
                    <i class="bi bi-play-circle me-3"></i>
                    <span>Sessions</span>
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="{{ route('admin.analytics') }}"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded {{ request()->routeIs('admin.analytics') ? 'bg-primary text-white' : 'text-dark' }}">
                    <i class="bi bi-graph-up me-3"></i>
                    <span>Analytics</span>
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="{{ route('admin.ml-performance') }}"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded {{ request()->routeIs('admin.ml-performance') ? 'bg-primary text-white' : 'text-dark' }}">
                    <i class="bi bi-cpu me-3"></i>
                    <span>ML Performance</span>
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="{{ route('admin.settings') }}"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded {{ request()->routeIs('admin.settings') ? 'bg-primary text-white' : 'text-dark' }}">
                    <i class="bi bi-gear me-3"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>

        <hr class="my-4">

        <div class="px-3">
            <small class="text-muted fw-bold text-uppercase">Quick Stats</small>
            <div class="mt-3" id="quick-stats">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">Active Users</small>
                    <span class="badge bg-success" id="active-users-count">Loading...</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">Active Sessions</small>
                    <span class="badge bg-info" id="active-sessions-count">Loading...</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Today's Sessions</small>
                    <span class="badge bg-warning" id="today-sessions-count">Loading...</span>
                </div>
            </div>
        </div>
    </nav>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to fetch and update quick stats
    function updateQuickStats() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        
        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken.getAttribute('content');
        }
        
        fetch('/admin/api/realtime-data', {
            method: 'GET',
            headers: headers,
            credentials: 'same-origin'
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            // Update the quick stats with live data
            const activeUsersEl = document.getElementById('active-users-count');
            const activeSessionsEl = document.getElementById('active-sessions-count');
            const todaySessionsEl = document.getElementById('today-sessions-count');
            
            if (activeUsersEl) activeUsersEl.textContent = data.activeUsers || 0;
            if (activeSessionsEl) activeSessionsEl.textContent = data.activeSessions || 0;
            if (todaySessionsEl) todaySessionsEl.textContent = data.todaySessions || 0;
        })
        .catch(error => {
            console.error('Error fetching quick stats:', error);
            // Show error state only if elements exist
            const activeUsersEl = document.getElementById('active-users-count');
            const activeSessionsEl = document.getElementById('active-sessions-count');
            const todaySessionsEl = document.getElementById('today-sessions-count');
            
            if (activeUsersEl) activeUsersEl.textContent = 'Error';
            if (activeSessionsEl) activeSessionsEl.textContent = 'Error';
            if (todaySessionsEl) todaySessionsEl.textContent = 'Error';
        });
    }

    // Update stats immediately and then every 30 seconds
    updateQuickStats();
    setInterval(updateQuickStats, 30000);
});
</script>
@endpush
