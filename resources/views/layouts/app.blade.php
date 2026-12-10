<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pre-Owned Tools') | ToolCycle</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body>
@php
    $me = auth()->user();
    $cartCount = $me ? $me->cartItems()->sum('quantity') : 0;
    $savedCount = count($savedIds ?? []);
    $unread = $me ? $me->unreadNotifications()->count() : 0;
    $unreadChats = ($me && ! $me->isAdmin()) ? $me->unreadMessagesCount() : 0;
    $sellUrl = match (true) {
        ! $me => route('register'),
        $me->canListProducts() => route('manage.products.create'),
        default => route('dashboard'),
    };
@endphp
<header class="site-header">
    <nav class="navbar navbar-expand-lg py-2">
        <div class="container">
            <a class="logo" href="{{ route('home') }}"><span class="logo-mark"><i class="bi bi-tools"></i></span>ToolCycle</a>
            <div class="d-flex align-items-center gap-1 order-lg-3">
                <a class="icon-btn" href="{{ route('saved') }}" aria-label="Wishlist" title="Saved tools (Wishlist)">
                    <i class="bi bi-heart"></i>@if ($savedCount)<span class="count">{{ $savedCount }}</span>@endif
                </a>
                @auth
                    <button type="button" class="icon-btn" data-open-cart aria-label="Cart" title="Cart">
                        <i class="bi bi-cart3"></i><span class="count {{ $cartCount ? '' : 'd-none' }}" id="cartBadge">{{ $cartCount }}</span>
                    </button>
                    @unless ($me->isAdmin())
                        <a class="icon-btn" href="{{ route('chats.index') }}" aria-label="Messages" title="Messages">
                            <i class="bi bi-chat-dots"></i>@if ($unreadChats)<span class="count">{{ $unreadChats }}</span>@endif
                        </a>
                    @endunless
                    <a class="icon-btn" href="{{ route('notifications') }}" aria-label="Notifications" title="Notifications">
                        <i class="bi bi-bell"></i>@if ($unread)<span class="count">{{ $unread }}</span>@endif
                    </a>
                @else
                    <a class="icon-btn" href="{{ route('cart') }}" aria-label="Cart" title="Cart"><i class="bi bi-cart3"></i></a>
                @endauth
                <div class="dropdown">
                    <button class="icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        @auth<span class="avatar">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>@else<i class="bi bi-person-circle"></i>@endauth
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @guest
                            <li><a class="dropdown-item" href="{{ route('login') }}">Login</a></li>
                            <li><a class="dropdown-item" href="{{ route('register') }}">Create an account</a></li>
                        @else
                            <li><span class="dropdown-item-text fw-bold">{{ $me->name }}</span></li>
                            @if ($me->isAdmin())
                                <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Admin panel</a></li>
                            @else
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">Dashboard</a></li>
                                @if ($me->canListProducts())
                                    <li><a class="dropdown-item" href="{{ route('manage.products.index') }}">My products</a></li>
                                @endif
                                <li><a class="dropdown-item" href="{{ route('chats.index') }}">Messages @if($unreadChats)<span class="badge text-bg-danger ms-1">{{ $unreadChats }}</span>@endif</a></li>
                                <li><a class="dropdown-item" href="{{ route('orders.index') }}">My orders</a></li>
                                <li><a class="dropdown-item" href="{{ route('saved') }}">Saved tools</a></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item">Logout</button></form></li>
                        @endguest
                    </ul>
                </div>
                <button class="navbar-toggler border-0" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Toggle menu"><span class="navbar-toggler-icon"></span></button>
            </div>
            <div class="collapse navbar-collapse order-lg-2" id="menu">
                <ul class="navbar-nav mx-auto gap-lg-2">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('shop') ? 'active' : '' }}" href="{{ route('shop') }}">Shop</a></li>
                    @if (! $me || ! $me->isAdmin())<li class="nav-item"><a class="nav-link" href="{{ $sellUrl }}">Sell</a></li>@endif
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>
</header>
<main>
    @yield('hero')
    <div class="container py-4">
        @unless (request()->routeIs('home'))
            <a class="back-link" href="@yield('back', route('home'))" @hasSection('back') data-fixed @endif><i class="bi bi-arrow-left"></i> Back</a>
        @endunless
        @foreach (['success' => 'success', 'error' => 'danger'] as $key => $colour)
            @if (session($key))<div class="alert alert-{{ $colour }}" role="status">{{ session($key) }}</div>@endif
        @endforeach
        @yield('content')
    </div>
</main>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="logo mb-3" href="{{ route('home') }}"><span class="logo-mark"><i class="bi bi-tools"></i></span>ToolCycle</a>
                <p>Pakistan's marketplace for pre-owned tools. Buy verified tools from our store or deal directly with approved sellers.</p>
            </div>
            <div class="col-6 col-lg-2"><h2>Shop</h2><ul class="list-unstyled">
                <li><a href="{{ route('shop', ['source' => 'store']) }}">Our Store</a></li>
                <li><a href="{{ route('shop', ['source' => 'sellers']) }}">Sellers</a></li>
                @unless ($me?->isAdmin())<li><a href="{{ $sellUrl }}">Sell tools</a></li>@endunless
            </ul></div>
            <div class="col-6 col-lg-3"><h2>Useful links</h2><ul class="list-unstyled">
                <li><a href="{{ route('about') }}">About us</a></li>
                <li><a href="{{ route('faq') }}">FAQ</a></li>
                <li><a href="{{ route('privacy') }}">Privacy policy</a></li>
                <li><a href="{{ route('terms') }}">Terms and conditions</a></li>
                <li><a href="{{ route('credits') }}">Photo credits</a></li>
            </ul></div>
            <div class="col-lg-3"><h2>Contact</h2><ul class="list-unstyled">
                @if (config('toolcycle.contact_email'))<li><i class="bi bi-envelope"></i> <a href="mailto:{{ config('toolcycle.contact_email') }}">{{ config('toolcycle.contact_email') }}</a></li>@endif
                <li><i class="bi bi-chat-dots"></i> <a href="{{ route('contact') }}">Send us a message</a></li>
                <li><i class="bi bi-flag"></i> <a href="{{ route('contact', ['type' => 'seller_report']) }}">Report a seller</a></li>
            </ul></div>
        </div>
        <hr>
        <div class="small text-center">&copy; {{ date('Y') }} ToolCycle. All rights reserved.</div>
    </div>
</footer>
<nav class="bottom-nav" aria-label="Quick links">
    <a href="{{ route('home') }}"><i class="bi bi-house-door"></i>Home</a>
    <a href="{{ route('shop') }}"><i class="bi bi-grid"></i>Shop</a>
    <button data-assistant><i class="bi bi-stars"></i>AI Help</button>
    <a href="{{ route('saved') }}"><i class="bi bi-heart"></i>Wishlist</a>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"><i class="bi bi-person-circle"></i>Account</a>
</nav>
<button class="assistant-fab" data-assistant><i class="bi bi-stars"></i> Ask AI</button>
<section class="assistant" id="assistant" aria-label="Assistant" hidden>
    <header><strong><i class="bi bi-stars"></i> ToolCycle Assistant</strong><button class="btn-close btn-close-white" data-assistant aria-label="Close"></button></header>
    <div class="assistant-log" id="assistantLog" aria-live="polite"><div class="bubble">Which tool do you need? Ask in English or Roman Urdu, for example "drill under 10k" or "mujhe hathori chahiye".</div></div>
    <form id="assistantForm" action="{{ route('assistant') }}" class="d-flex gap-2 p-2">
        <input id="question" class="form-control" maxlength="200" placeholder="Type your question" aria-label="Your question">
        <button class="btn btn-accent" aria-label="Send"><i class="bi bi-send"></i></button>
    </form>
</section>
@auth
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerLabel" data-summary-url="{{ route('cart.summary') }}">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h5 mb-0" id="cartDrawerLabel"><i class="bi bi-cart3 text-accent me-2"></i>Your Cart</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div id="cartDrawerAlert" class="alert alert-warning py-2 small d-none"></div>
        <div id="cartDrawerBody" class="flex-grow-1 overflow-auto">
            <p class="text-muted">Loading cart...</p>
        </div>
        <div id="cartDrawerFooter" class="border-top pt-3 mt-3 d-none">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-semibold">Subtotal</span>
                <span class="price fs-5" id="cartDrawerTotal">Rs. 0</span>
            </div>
            <p class="small text-muted mb-3">Cash on Delivery across Pakistan</p>
            <div class="d-grid gap-2">
                <a class="btn btn-accent btn-lg" href="{{ route('checkout') }}">Proceed to Checkout</a>
                <a class="btn btn-outline-secondary" href="{{ route('cart') }}">View Full Cart</a>
            </div>
        </div>
    </div>
</div>
@endauth
@include('partials.whats-new-modal')
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}"></script>
@stack('scripts')
</body>
</html>
