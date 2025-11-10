@extends('layouts.app')

@section('title', 'Dashboard - SimDive')

@section('content')
<div id="react-dashboard" class="min-h-screen">
    <!-- React app will mount here -->
    <div class="flex items-center justify-center min-h-screen">
        <div class="text-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500 mx-auto mb-4"></div>
            <p class="text-gray-600">Loading dashboard...</p>
        </div>
    </div>
</div>

<script type="module" src="{{ asset('react-frontend/dist/assets/index.js') }}"></script>
@endsection
