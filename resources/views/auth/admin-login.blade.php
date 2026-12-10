<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login | ToolCycle Admin</title>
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
        <h1 class="h3 mb-1">Administrator Sign In</h1>
        <p class="small text-muted mb-3">Authorized ToolCycle administrators only.</p>
        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <x-field name="email" label="Admin Email" type="email" required autofocus />
            <x-field name="password" label="Password" type="password" required />
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
            <button class="btn btn-navy w-100">Sign in to Admin Panel</button>
        </form>
        <div class="d-flex justify-content-between mt-3 small">
            <a href="{{ route('password.request') }}">Forgot password?</a>
            <a href="{{ config('app.url') }}">Back to Storefront</a>
        </div>
    </div>
</main>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
</body>
</html>
