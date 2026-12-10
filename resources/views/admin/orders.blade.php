@extends('layouts.admin')
@section('title', 'Orders')
@section('admin')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Orders</h1>
        <div class="d-flex flex-wrap gap-1">
            @foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $key => $label)
                <a class="btn btn-sm {{ (string) ($status ?? '') === $key ? 'btn-navy' : 'btn-outline-secondary' }}" href="{{ route('admin.orders', $key ? ['status' => $key] : []) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="table-responsive"><table class="table bg-white align-middle">
        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($orders as $order)
            <tr><td><a href="{{ route('orders.show', $order) }}">{{ $order->order_number }}</a></td><td>{{ $order->name }}</td><td>Rs. {{ number_format($order->total) }}</td><td>{{ $order->created_at->format('d M Y') }}</td><td>{{ ucfirst($order->status) }}</td><td><x-order-actions :order="$order" /></td></tr>
        @empty
            <tr><td colspan="6" class="text-muted">No orders found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $orders->links() }}
@endsection
