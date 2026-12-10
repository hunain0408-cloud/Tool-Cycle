@extends('layouts.app')
@section('title', 'Shop')
@section('content')
    <h1 class="h3 mb-3">Shop used tools</h1>
    <div class="source-tabs mb-4" style="grid-template-columns: repeat(3, 1fr)">
        @foreach (['' => 'All', 'store' => 'Our Store', 'sellers' => 'Sellers'] as $key => $label)
            <a class="tab {{ (string) request('source') === $key ? 'active' : '' }}" href="{{ route('shop', array_filter([...request()->except('page', 'source'), 'source' => $key])) }}">{{ $label }}</a>
        @endforeach
    </div>
    <form class="card card-body mb-4">
        @if (request('source'))<input type="hidden" name="source" value="{{ request('source') }}">@endif
        <div class="row g-2">
            <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search" aria-label="Search"></div>
            @foreach ([
                'category' => ['All categories', $categories->pluck('name', 'slug')],
                'condition' => ['Any condition', App\Models\Product::CONDITIONS],
                'city' => ['All cities', array_combine(config('toolcycle.cities'), config('toolcycle.cities'))],
                'sort' => ['Newest first', ['price_low' => 'Price: low to high', 'price_high' => 'Price: high to low']],
            ] as $name => [$all, $options])
                <div class="col-6 col-md-2"><select name="{{ $name }}" class="form-select" aria-label="{{ $all }}">
                    <option value="">{{ $all }}</option>
                    @foreach ($options as $key => $text)<option value="{{ $key }}" @selected(request($name) === (string) $key)>{{ $text }}</option>@endforeach
                </select></div>
            @endforeach
            <div class="col-6 col-md-2"><input name="min" type="number" min="0" value="{{ request('min') }}" class="form-control" placeholder="Min Rs." aria-label="Minimum price"></div>
            <div class="col-6 col-md-2"><input name="max" type="number" min="0" value="{{ request('max') }}" class="form-control" placeholder="Max Rs." aria-label="Maximum price"></div>
            <div class="col-md-2"><button class="btn btn-accent w-100">Apply filters</button></div>
            <div class="col-md-2"><a class="btn btn-outline-secondary w-100" href="{{ route('shop') }}">Clear</a></div>
        </div>
    </form>
    <x-product-grid :products="$products" />
    @if ($products->isEmpty())
        <a class="btn btn-accent" href="{{ route('contact', ['type' => 'product_request', 'subject' => request('q')]) }}">Submit a request for this product</a>
    @endif
    <div class="mt-4">{{ $products->links() }}</div>
@endsection
