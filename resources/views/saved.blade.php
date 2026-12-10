@extends('layouts.app')
@section('title', 'Saved tools')
@section('content')
    <h1 class="h3 mb-3">Saved tools (Wishlist)</h1>
    <p class="text-muted">Press the heart icon again to remove a tool from your wishlist.</p>
    <x-product-grid :products="$products" />
@endsection
