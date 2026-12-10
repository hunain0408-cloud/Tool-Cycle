@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Welcome, {{ $user->name }}</h1>
            <small class="text-muted">{{ $user->isSeller() ? ($user->sellerProfile?->shop_name ?: 'Shop Owner') : ($user->isAdmin() ? 'Administrator' : 'Customer Account') }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($user->canListProducts())
                <a class="btn btn-accent" href="{{ route('manage.products.create') }}"><i class="bi bi-plus-lg"></i> Add product</a>
            @endif
            @if ($user->isAdmin())
                <a class="btn btn-accent" href="{{ route('admin.dashboard') }}">Open Admin Panel</a>
            @else
                <a class="btn btn-outline-secondary" href="{{ route('chats.index') }}">Messages</a>
                <a class="btn btn-outline-secondary" href="{{ route('orders.index') }}">My orders</a>
                <a class="btn btn-outline-secondary" href="{{ route('saved') }}">Saved tools</a>
            @endif
            <a class="btn btn-navy" href="{{ route('shop') }}">Browse Tools</a>
        </div>
    </div>

    @if ($user->isSeller())
        @switch($user->sellerProfile?->status)
            @case('approved')
                <div class="alert alert-success"><i class="bi bi-patch-check-fill me-1"></i> Your shop account is approved. Your listed tools go live immediately.</div>
                @break
            @case('pending')
                <div class="alert alert-warning"><strong>Confirmation Pending.</strong> Our team is reviewing your shop details. You can list products once you are approved.</div>
                @break
            @default
                <div class="alert alert-danger">Your seller account is {{ $user->sellerProfile?->status }}. {{ $user->sellerProfile?->admin_note }}</div>
        @endswitch
    @elseif ($user->isCustomer())
        <div class="note mb-3"><i class="bi bi-info-circle text-accent"></i> You can order from Our Store, save tools, and list your own used tools for sale (reviewed by our team before going live).</div>
    @endif

    @if (! $user->isAdmin() && $user->canListProducts())
        <div class="row g-3 mb-4">
            <div class="col-4"><div class="card card-body"><div class="small text-muted">Your products</div><div class="h3 mb-0">{{ $stats['total'] }}</div></div></div>
            <div class="col-4"><div class="card card-body"><div class="small text-muted">Live</div><div class="h3 mb-0 text-success">{{ $stats['live'] }}</div></div></div>
            <div class="col-4"><div class="card card-body"><div class="small text-muted">Pending approval</div><div class="h3 mb-0 text-warning">{{ $stats['pending'] }}</div></div></div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h4 mb-0">Your listed products</h2>
            <a href="{{ route('manage.products.index') }}" class="text-decoration-none fw-semibold">Manage all</a>
        </div>
        <div class="table-responsive"><table class="table bg-white align-middle">
            <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th><th>Approval</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <x-thumb :product="$product" />
                            <div>
                                <a class="fw-semibold text-decoration-none" href="{{ route('products.show', $product) }}">{{ $product->title }}</a>
                                <div class="small text-muted">{{ $product->category?->name }}</div>
                            </div>
                        </div>
                    </td>
                    <td>Rs. {{ number_format($product->price) }}</td>
                    <td>{{ $product->quantity }}</td>
                    <td><form method="POST" action="{{ route('manage.products.status', $product) }}">
                        @csrf @method('PATCH')
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Status of {{ $product->title }}">
                            @foreach ($product::STATUSES as $key => $text)<option value="{{ $key }}" @selected($product->status === $key)>{{ $text }}</option>@endforeach
                        </select>
                    </form></td>
                    <td>
                        @php($badge = match($product->approval_status) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning text-dark' })
                        <span class="badge text-bg-{{ $badge }}">{{ $product::APPROVAL_STATUSES[$product->approval_status] ?? ucfirst($product->approval_status) }}</span>
                        @if ($product->approval_note)<div class="small text-muted mt-1">{{ $product->approval_note }}</div>@endif
                    </td>
                    <td class="text-nowrap">
                        <form class="d-inline" method="POST" action="{{ route('manage.products.sold-one', $product) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success" @disabled($product->quantity === 0)>Sold 1</button></form>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('manage.products.edit', $product) }}">Edit</a>
                        <form class="d-inline" method="POST" action="{{ route('manage.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted py-4 text-center">You have not listed any tools yet. <a href="{{ route('manage.products.create') }}">List your first tool</a></td></tr>
            @endforelse
            </tbody>
        </table></div>
    @endif
@endsection
