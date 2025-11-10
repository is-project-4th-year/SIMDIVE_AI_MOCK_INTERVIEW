<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Bootstrap 5.3 CSS (loaded locally via React build) -->
    <!-- Bootstrap Icons (loaded locally via React build) -->
    <!-- Note: Bootstrap CSS and Icons are now bundled with the React app to avoid tracking prevention issues -->

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/css/bootstrap-overrides.css'])
</head>
<body class="antialiased">
    <div id="app">
        @include('components.navbar')

        <main>
            @yield('content')
        </main>

        @include('components.footer')
    </div>

    <!-- Bootstrap 5.3 JS (loaded locally via React build) -->
    <!-- Note: Bootstrap JS is now bundled with the React app to avoid tracking prevention issues -->
</body>
</html>
