<!-- Sidebar -->
<div class="bg-white border-end" style="width: 280px; min-height: 100vh;">
    <div class="p-4 border-bottom">
        <div class="d-flex align-items-center">
            <div class="bg-primary text-white rounded d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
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
                <a href="#"
                   class="nav-link d-flex align-items-center px-3 py-2 rounded text-dark">
                    <i class="bi bi-gear me-3"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>

        <hr class="my-4">

        <div class="px-3">
            <small class="text-muted fw-bold text-uppercase">Quick Stats</small>
            <div class="mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">Active Users</small>
                    <span class="badge bg-success">24</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <small class="text-muted">Active Sessions</small>
                    <span class="badge bg-info">12</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted">Today's Sessions</small>
                    <span class="badge bg-warning">8</span>
                </div>
            </div>
        </div>
    </nav>
</div>
