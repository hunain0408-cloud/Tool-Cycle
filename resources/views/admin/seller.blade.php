@extends('layouts.admin')
@section('back', route('admin.sellers'))
@section('title', $seller->name)
@section('admin')
    @php($profile = $seller->sellerProfile)
    <h1 class="h3">{{ $seller->name }} <span class="badge text-bg-secondary">{{ ucfirst($profile->status) }}</span></h1>
    <p>{{ $seller->email }} ({{ $seller->hasVerifiedEmail() ? 'verified' : 'not verified' }})<br>
        Shop owner{{ $profile->shop_name ? ': '.$profile->shop_name : '' }}<br>
        WhatsApp: {{ $profile->whatsapp }}<br>{{ $profile->address }}, {{ $profile->city }}</p>
    <form method="POST" action="{{ route('admin.sellers.review', $seller) }}" class="mb-3">
        @csrf @method('PATCH')
        <input name="admin_note" class="form-control mb-2" placeholder="Reason (sent to the seller when rejecting or suspending)" aria-label="Reason">
        <button name="status" value="approved" class="btn btn-success">Approve</button>
        <button name="status" value="rejected" class="btn btn-outline-danger">Reject</button>
        <button name="status" value="suspended" class="btn btn-outline-warning">Suspend</button>
    </form>
    <form method="POST" action="{{ route('admin.users.block', $seller) }}" class="mb-4">@csrf @method('PATCH')<button class="btn btn-sm btn-danger">{{ $seller->is_blocked ? 'Unblock account' : 'Block account' }}</button></form>
    <h2 class="h5">Products, newest first</h2>
    <ul class="list-group">
        @forelse ($products as $product)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <x-thumb :product="$product" />
                    <div>
                        <a class="fw-semibold text-decoration-none" href="{{ route('products.show', $product) }}">{{ $product->title }}</a>
                        <div class="small text-muted">Rs. {{ number_format($product->price) }} &middot; {{ $product::STATUSES[$product->status] }} &middot; {{ $product->created_at->diffForHumans() }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('manage.products.destroy', $product) }}" onsubmit="return confirm('Remove this product?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form>
            </li>
        @empty
            <li class="list-group-item text-muted">No products listed.</li>
        @endforelse
    </ul>
    {{ $products->links() }}
@endsection
