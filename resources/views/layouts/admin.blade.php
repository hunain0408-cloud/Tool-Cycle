<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | ToolCycle Admin</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="admin-body">
@php
    $me = auth()->user();
    $unread = $me ? $me->unreadNotifications()->count() : 0;
    $adminNav = [
        'admin.dashboard' => ['Overview', 'speedometer2'],
        'admin.orders' => ['Orders', 'bag-check'],
        'manage.products.index' => ['Products', 'box-seam'],
        'admin.categories.index' => ['Categories', 'tags'],
        'admin.sellers' => ['Sellers', 'shop'],
        'admin.customers' => ['Users', 'people'],
        'admin.tickets' => ['Tickets', 'ticket'],
    ];
@endphp
<header class="admin-header">
    <nav class="navbar navbar-expand-lg navbar-dark py-2">
        <div class="container-fluid px-lg-4">
            <a class="logo text-white" href="{{ route('admin.dashboard') }}"><span class="logo-mark"><i class="bi bi-shield-lock"></i></span>ToolCycle Admin</a>
            <div class="d-flex align-items-center gap-2 order-lg-3">
                <a class="icon-btn text-white" href="{{ route('notifications') }}" aria-label="Notifications">
                    <i class="bi bi-bell"></i>@if ($unread)<span class="count">{{ $unread }}</span>@endif
                </a>
                <div class="dropdown">
                    <button class="icon-btn text-white" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Admin account menu">
                        <span class="avatar bg-warning text-dark">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text fw-bold">{{ $me->name }}</span></li>
                        <li><span class="dropdown-item-text small text-muted">Administrator</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Overview</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item">Logout</button></form></li>
                    </ul>
                </div>
                <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#adminMenu" aria-label="Toggle admin menu"><span class="navbar-toggler-icon"></span></button>
            </div>
            <div class="collapse navbar-collapse order-lg-2" id="adminMenu">
                <ul class="navbar-nav mx-auto gap-lg-1">
                    @foreach ($adminNav as $name => [$label, $icon])
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs($name, $name.'.*') ? 'active text-warning fw-bold' : 'text-white-50' }}" href="{{ route($name) }}">
                                <i class="bi bi-{{ $icon }} me-1"></i>{{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </nav>
</header>
<main class="container-fluid px-lg-4 py-4">
    <div class="row g-4">
        <aside class="col-lg-2 d-none d-lg-block">
            <nav class="nav nav-pills flex-column card card-body p-2 gap-1">
                @foreach ($adminNav as $name => [$label, $icon])
                    <a class="nav-link {{ request()->routeIs($name, $name.'.*') ? 'btn-navy text-white' : 'text-dark' }}" href="{{ route($name) }}">
                        <i class="bi bi-{{ $icon }} me-2"></i>{{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>
        <div class="col-lg-10">
            @unless (request()->routeIs('admin.dashboard'))
                <a class="back-link" href="@yield('back', route('admin.dashboard'))" @hasSection('back') data-fixed @endif><i class="bi bi-arrow-left"></i> Back</a>
            @endunless
            @foreach (['success' => 'success', 'error' => 'danger'] as $key => $colour)
                @if (session($key))<div class="alert alert-{{ $colour }}" role="status">{{ session($key) }}</div>@endif
            @endforeach
            @yield('admin')
        </div>
    </div>
</main>
@include('partials.admin-notifications-modal')
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
@stack('scripts')
</body>
</html>
