@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.app')
@section('title', 'Products')
@section(auth()->user()->isAdmin() ? 'admin' : 'content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">{{ auth()->user()->isAdmin() ? 'All Products' : 'My Products' }}</h1>
        <a class="btn btn-accent" href="{{ route('manage.products.create') }}"><i class="bi bi-plus-lg"></i> Add {{ auth()->user()->isAdmin() ? 'Our Store product' : 'product' }}</a>
    </div>
    @if (auth()->user()->isAdmin())
        <div class="d-flex flex-wrap gap-1 mb-3">
            <a class="btn btn-sm {{ ! request('source') && ! request('approval') && ! request('seller') ? 'btn-navy' : 'btn-outline-secondary' }}" href="{{ route('manage.products.index') }}">All</a>
            <a class="btn btn-sm {{ request('approval') === 'pending' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark' }}" href="{{ route('manage.products.index', ['approval' => 'pending']) }}">Pending Approvals ({{ $pendingCount }})</a>
            <a class="btn btn-sm {{ request('source') === 'store' ? 'btn-navy' : 'btn-outline-secondary' }}" href="{{ route('manage.products.index', ['source' => 'store']) }}">Our Store</a>
            <a class="btn btn-sm {{ request('source') === 'sellers' ? 'btn-navy' : 'btn-outline-secondary' }}" href="{{ route('manage.products.index', ['source' => 'sellers']) }}">Sellers & Customers</a>
        </div>
    @elseif (auth()->user()->isCustomer())
        <div class="note mb-3"><i class="bi bi-info-circle text-accent"></i> Customer listings go live once approved by ToolCycle Admin.</div>
    @endif
    <div class="table-responsive"><table class="table bg-white align-middle">
        <thead><tr><th>Product</th><th>Owner</th><th>Price</th><th>Stock</th><th>Status</th><th>Approval</th><th>Actions</th></tr></thead>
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
                <td>
                    @if ($product->isStoreProduct())
                        Our Store
                    @elseif ($product->seller?->isSeller())
                        <a href="{{ route('admin.sellers.show', $product->seller) }}">{{ $product->sellerDisplayName() }}</a>
                        <div class="small text-muted">Shop owner</div>
                    @else
                        {{ $product->seller?->name }}
                        <div class="small text-muted">Customer</div>
                    @endif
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
                    @if (auth()->user()->isAdmin() && ! $product->isStoreProduct() && $product->approval_status !== 'approved')
                        <form class="d-inline" method="POST" action="{{ route('admin.products.review', $product) }}">@csrf @method('PATCH')<input type="hidden" name="approval_status" value="approved"><button class="btn btn-sm btn-success">Approve</button></form>
                    @endif
                    @if (auth()->user()->isAdmin() && ! $product->isStoreProduct() && $product->approval_status === 'pending')
                        <form class="d-inline" method="POST" action="{{ route('admin.products.review', $product) }}">@csrf @method('PATCH')<input type="hidden" name="approval_status" value="rejected"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
                    @endif
                    <form class="d-inline" method="POST" action="{{ route('manage.products.sold-one', $product) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success" @disabled($product->quantity === 0)>Sold 1</button></form>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('manage.products.edit', $product) }}">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route('manage.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted">No products yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $products->links() }}
@endsection
