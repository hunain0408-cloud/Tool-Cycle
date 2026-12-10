@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app')
@section('title', 'Order '.$order->order_number)
@section('back', auth()->user()->isAdmin() ? route('admin.orders') : route('orders.index'))
@section(auth()->user()->isAdmin() ? 'admin' : 'content')
    <h1 class="h3">Order {{ $order->order_number }} <span class="badge text-bg-secondary">{{ ucfirst($order->status) }}</span></h1>
    <p>{{ $order->name }}, {{ $order->phone }}<br>{{ $order->address }}, {{ $order->city }}@if ($order->notes)<br>Notes: {{ $order->notes }}@endif</p>
    <div class="card card-body">
        @foreach ($order->items as $item)
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <x-thumb :product="$item->product" size="40" />
                    <span>{{ $item->title }} &times; {{ $item->quantity }}</span>
                </div>
                <span>Rs. {{ number_format($item->price * $item->quantity) }}</span>
            </div>
        @endforeach
        <div class="d-flex justify-content-between fw-bold pt-3"><span>Total (Cash on Delivery)</span><span class="price">Rs. {{ number_format($order->total) }}</span></div>
    </div>
    @if (auth()->user()->isAdmin())<div class="mt-3"><x-order-actions :order="$order" /></div>@endif
@endsection
