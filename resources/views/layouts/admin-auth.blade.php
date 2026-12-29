<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | ToolCycle Admin</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="admin-body d-flex flex-column min-vh-100">
<header class="admin-header py-3">
    <div class="container text-center">
        <span class="logo text-white"><span class="logo-mark"><i class="bi bi-shield-lock"></i></span>ToolCycle Admin Portal</span>
    </div>
</header>
<main class="container py-5 my-auto">
    <div class="card card-body auth-card mx-auto shadow-sm">
        @yield('content')
    </div>
</main>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
</body>
</html>
