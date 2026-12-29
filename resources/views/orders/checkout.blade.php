@extends('layouts.app')
@section('title', 'Checkout')
@section('back', route('cart'))
@section('content')
    <h1 class="h3 mb-3">Checkout</h1>
    @error('cart')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="row g-4">
        <div class="col-lg-7"><form method="POST" action="{{ route('checkout.store') }}" class="card card-body" data-submit-once>
            @csrf
            <input type="hidden" name="checkout_token" value="{{ old('checkout_token', Str::uuid()) }}">
            <x-field name="name" label="Full name" :value="auth()->user()->name" required />
            <x-field name="phone" label="Mobile number" :value="auth()->user()->phone" placeholder="03001234567" required />
            <x-choice name="city" label="City" :options="array_combine(config('toolcycle.cities'), config('toolcycle.cities'))" required />
            <x-field name="address" label="Delivery address" required />
            <x-field name="notes" label="Notes (optional)" />
            <p class="note">Payment: <strong>Cash on Delivery</strong></p>
            <button class="btn btn-accent btn-lg">Place order</button>
        </form></div>
        <div class="col-lg-5"><div class="card card-body"><h2 class="h5">Your order</h2>
            @foreach ($items as $item)<div class="d-flex justify-content-between"><span>{{ $item->product->title }} x {{ $item->quantity }}</span><span>Rs. {{ number_format($item->product->price * $item->quantity) }}</span></div>@endforeach
            <hr><div class="d-flex justify-content-between fw-bold"><span>Total</span><span class="price">Rs. {{ number_format($total) }}</span></div>
        </div></div>
    </div>
@endsection
