@extends('layouts.app')
@section('title', 'My orders')
@section('content')
    <h1 class="h3 mb-3">My orders</h1>
    @forelse ($orders as $order)
        <a class="card card-body mb-2 text-decoration-none" href="{{ route('orders.show', $order) }}"><div class="d-flex justify-content-between"><strong>{{ $order->order_number }}</strong><span class="badge text-bg-secondary">{{ ucfirst($order->status) }}</span></div><span class="text-muted">{{ $order->created_at->format('d M Y') }} &middot; Rs. {{ number_format($order->total) }}</span></a>
    @empty
        <p class="text-muted">You have not ordered anything yet.</p>
    @endforelse
    {{ $orders->links() }}
@endsection
