@extends('layouts.app')
@section('title', 'Home')
@section('hero')
    <section class="hero">
        <div class="container">
            <h1>Good tools deserve a <span>second life</span></h1>
            <p class="lead mb-4" style="max-width: 46ch">Quality used tools at honest prices, from our verified store and approved sellers across Pakistan.</p>
            <form action="{{ route('shop') }}" class="hero-search">
                <input name="q" class="form-control" placeholder="Search drills, wrenches, saws..." aria-label="Search tools">
                <button class="btn btn-accent px-4">Search</button>
            </form>
        </div>
    </section>
@endsection
@section('content')
    <button class="ai-banner" data-assistant>
        <span class="logo-mark"><i class="bi bi-stars"></i></span>
        <span class="flex-grow-1"><strong>Not sure which tool you need?</strong><br><small>Ask in English or Roman Urdu, for example "drill under 10k"</small></span>
        <i class="bi bi-chevron-right"></i>
    </button>

    <section class="section pb-2">
        <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h4 mb-0">Tool categories</h2><a href="{{ route('shop') }}" class="fw-bold text-decoration-none">See all</a></div>
        <div class="cat-slider">
            <button type="button" class="cat-arrow cat-prev" aria-label="Previous categories"><i class="bi bi-chevron-left"></i></button>
            <div class="cat-row" tabindex="0" aria-label="Tool categories">
                @foreach ($categories as $category)
                    <a class="cat-box" href="{{ route('shop', ['category' => $category->slug]) }}">
                        <span class="cat-icon"><i class="bi bi-{{ $category->icon() }}"></i></span>
                        <strong>{{ str_replace(' Tools', '', $category->name) }}</strong><br><small class="text-muted">{{ $category->products_count }} {{ Str::plural('tool', $category->products_count) }}</small>
                    </a>
                @endforeach
            </div>
            <button type="button" class="cat-arrow cat-next" aria-label="Next categories"><i class="bi bi-chevron-right"></i></button>
        </div>
    </section>

    <section>
        <div class="source-tabs mb-3" style="grid-template-columns: repeat({{ isset($tabs['yours']) ? 3 : 2 }}, 1fr); max-width: {{ isset($tabs['yours']) ? '720px' : '520px' }};" role="tablist">
            <button class="tab active" role="tab" aria-selected="true" data-tab="store"><i class="bi bi-shop"></i> Our Store ({{ $counts['store'] }})</button>
            <button class="tab" role="tab" aria-selected="false" data-tab="sellers"><i class="bi bi-people"></i> Sellers ({{ $counts['sellers'] }})</button>
            @if (isset($tabs['yours']))
                <button class="tab" role="tab" aria-selected="false" data-tab="yours"><i class="bi bi-box-seam"></i> Your Products ({{ $counts['yours'] }})</button>
            @endif
        </div>
        @foreach ([
            'store' => ['patch-check-fill', 'Verified tools sold by us, with Cash on Delivery.'],
            'sellers' => ['shield-check', 'Listed by approved shop owners and verified members. Check the tool carefully before you pay.'],
        ] as $source => [$icon, $text])
            <div data-panel="{{ $source }}" @if ($source === 'sellers') hidden @endif>
                <p class="note"><i class="bi bi-{{ $icon }} text-accent"></i> {{ $text }}</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button class="chip active" data-chip="all">All</button>
                    @if ($source === 'store')<button class="chip" data-chip="featured">Featured</button>@endif
                    <button class="chip" data-chip="cheap">Under Rs. 5k</button>
                </div>
                <x-product-grid :products="$tabs[$source]" />
                <p class="text-muted" data-empty hidden>No tools in this group yet.</p>
                <div class="text-center mt-4"><a class="btn btn-navy px-4" href="{{ route('shop', ['source' => $source]) }}">View all</a></div>
            </div>
        @endforeach
        @if (isset($tabs['yours']))
            <div data-panel="yours" hidden>
                <p class="note"><i class="bi bi-person-badge text-accent"></i> Tools you have listed on ToolCycle.</p>
                <x-product-grid :products="$tabs['yours']" :showApproval="true" />
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <a class="btn btn-accent px-4" href="{{ route('manage.products.create') }}"><i class="bi bi-plus-lg"></i> Add product</a>
                    <a class="btn btn-navy px-4" href="{{ route('dashboard') }}">Open Dashboard</a>
                </div>
            </div>
        @endif
    </section>

    <section class="section">
        <h2 class="h3 text-center mb-4">How it works</h2>
        <div class="row g-3">
            @foreach ([
                ['Find your tool', 'Search, filter by city and price, or ask the assistant.'],
                ['Order or contact', 'Order from our store online, or contact a seller on WhatsApp.'],
                ['Get to work', 'Pay cash when your store order arrives, or meet the seller and check the tool.'],
            ] as [$title, $text])
                <div class="col-md-4"><div class="card card-body h-100"><span class="step-no">{{ $loop->iteration }}</span><h3 class="h5">{{ $title }}</h3><p class="mb-0 text-muted">{{ $text }}</p></div></div>
            @endforeach
        </div>
    </section>

    @guest
        <section class="sell-band d-md-flex justify-content-between align-items-center">
            <div><h2>Have tools you no longer use?</h2><p class="mb-md-0">Shop owners can register a shop account, and customers can also list used tools after quick admin approval.</p></div>
            <a class="btn btn-light btn-lg fw-bold flex-shrink-0" href="{{ route('register', ['type' => 'seller']) }}">Register as shop owner</a>
        </section>
    @endguest
@endsection
