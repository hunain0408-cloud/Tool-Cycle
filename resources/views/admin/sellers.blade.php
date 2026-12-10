@extends('layouts.admin')
@section('title', 'Shop Owners')
@section('admin')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Shop Owners (Sellers)</h1>
        <div class="d-flex flex-wrap gap-1">
            @foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended'] as $key => $label)
                <a class="btn btn-sm {{ (string) ($status ?? '') === $key ? 'btn-navy' : 'btn-outline-secondary' }}" href="{{ route('admin.sellers', $key ? ['status' => $key] : []) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="table-responsive"><table class="table bg-white align-middle">
        <thead><tr><th>Name</th><th>Shop</th><th>City</th><th>Products</th><th>Email verified</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($sellers as $seller)
            <tr><td><a href="{{ route('admin.sellers.show', $seller) }}">{{ $seller->name }}</a></td>
                <td>{{ $seller->sellerProfile?->shop_name ?: 'Shop owner' }}</td><td>{{ $seller->sellerProfile?->city }}</td>
                <td>{{ $seller->products_count }}</td><td>{{ $seller->hasVerifiedEmail() ? 'Yes' : 'No' }}</td><td>{{ ucfirst($seller->sellerProfile?->status) }}</td></tr>
        @empty
            <tr><td colspan="6" class="text-muted">No shop owners found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $sellers->links() }}
@endsection
