@extends('layouts.app')
@section('title', 'Cart')
@section('content')
    <h1 class="h3 mb-3">Your cart</h1>
    @error('quantity')<div class="alert alert-danger">{{ $message }}</div>@enderror
    @if ($items->isEmpty())
        <div class="card card-body text-center py-5"><p>Your cart is empty.</p><div><a class="btn btn-accent" href="{{ route('shop', ['source' => 'store']) }}">Shop our store</a></div></div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                @foreach ($items as $item)
                    <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                        <div style="width: 96px"><x-photo :product="$item->product" /></div>
                        <div class="flex-grow-1"><a class="fw-bold text-decoration-none" href="{{ route('products.show', $item->product) }}">{{ $item->product->title }}</a><br><span class="price">Rs. {{ number_format($item->product->price) }}</span>
                            @if (! $item->product->canBeOrdered() || $item->product->quantity < $item->quantity)<div class="text-danger small">Not available in this quantity.</div>@endif</div>
                        <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex gap-2">@csrf @method('PATCH')
                            <input name="quantity" type="number" min="1" max="{{ $item->product->quantity }}" value="{{ $item->quantity }}" class="form-control" style="width: 80px" aria-label="Quantity"><button class="btn btn-outline-secondary">Update</button></form>
                        <form method="POST" action="{{ route('cart.destroy', $item) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger" aria-label="Remove"><i class="bi bi-trash"></i></button></form>
                    </div></div>
                @endforeach
            </div>
            <div class="col-lg-4"><div class="card card-body">
                <h2 class="h5">Total</h2><p class="price fs-4">Rs. {{ number_format($total) }}</p><p class="small text-muted">Cash on Delivery</p>
                <a class="btn btn-accent btn-lg" href="{{ route('checkout') }}">Checkout</a>
            </div></div>
        </div>
    @endif
@endsection
