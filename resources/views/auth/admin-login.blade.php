@extends('layouts.app')

@section('title', 'Admin Login - SimDive')

@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <h2 class="fw-bold">Admin Login</h2>
                        <p class="text-muted">Sign in to the admin dashboard</p>
                    </div>

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(session('status'))
                        <div class="alert alert-success">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.store') }}" id="adminLoginForm">
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Admin Email Address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror"
                                   id="email" name="email" value="{{ old('email') }}" required autofocus>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                   id="password" name="password" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-danger btn-lg">
                                Admin Sign In
                            </button>
                        </div>

                        <div class="text-center mt-4">
                            <a href="{{ route('login') }}" class="text-decoration-none">
                                Back to User Login
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('adminLoginForm');
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;
    
    // Refresh CSRF token on page load to prevent expiration
    fetch('/sanctum/csrf-cookie', {
        credentials: 'same-origin'
    }).catch(err => console.warn('Failed to refresh CSRF token on load:', err));
    
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Disable button and show loading
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Signing in...';
        
        try {
            // Always refresh CSRF token before submission
            await fetch('/sanctum/csrf-cookie', {
                credentials: 'same-origin'
            });
            
            // Small delay to ensure cookie is set
            await new Promise(resolve => setTimeout(resolve, 100));
            
            // Now submit the form normally
            form.submit();
        } catch (error) {
            console.error('Admin login error:', error);
            // Fallback to normal form submission
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
            form.submit();
        }
    });
});
</script>
@endpush
