<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | ToolCycle</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
{{-- This page does not use the normal layout, because that layout needs the database. --}}
<body class="d-flex flex-column min-vh-100 pb-0">
<main class="container my-auto py-5 text-center" style="max-width: 560px">
    <span class="cat-icon mx-auto mb-3"><i class="bi bi-@yield('icon', 'tools')"></i></span>
    <p class="text-muted mb-1">Error @yield('code')</p>
    <h1 class="h3">@yield('title')</h1>
    <p class="mb-4">@yield('message')</p>
    <a class="btn btn-accent" href="{{ url('/') }}">Go to the home page</a>
</main>
</body>
</html>
