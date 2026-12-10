@props(['products', 'showApproval' => false])
@php($savedLookup = array_flip($savedIds ?? []))
<div class="row g-3">
    @foreach ($products as $product)
        @php($isSaved = isset($savedLookup[$product->id]))
        <div class="col-6 col-md-4 col-lg-3" data-price="{{ $product->price }}" data-featured="{{ (int) $product->is_featured }}">
            <article class="product-card">
                @if ($showApproval && ! $product->isStoreProduct())
                    @php($badge = match($product->approval_status) { 'approved' => 'success', 'rejected' => 'danger', default => 'warning text-dark' })
                    <span class="tag text-bg-{{ $badge }}">{{ $product::APPROVAL_STATUSES[$product->approval_status] ?? ucfirst($product->approval_status) }}</span>
                @else
                    <span class="tag">{{ $product->status === 'available' ? $product::CONDITIONS[$product->condition] : $product::STATUSES[$product->status] }}</span>
                @endif
                <form class="save-form" method="POST" action="{{ route('products.save', $product) }}">@csrf<button class="save-btn" aria-label="Save {{ $product->title }}" title="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}"><i class="bi {{ $isSaved ? 'bi-heart-fill text-accent' : 'bi-heart' }}"></i></button></form>
                <x-photo :product="$product" />
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <h3 class="h6 mb-1"><a class="stretched-link text-decoration-none" style="color: inherit" href="{{ route('products.show', $product) }}">{{ $product->title }}</a></h3>
                    <div class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> {{ $product->city }}</div>
                    <div class="d-flex justify-content-between align-items-center mt-auto">
                        <span class="price">Rs. {{ number_format($product->price) }}</span>
                        @if ($product->canBeOrdered())
                            <form method="POST" action="{{ route('cart.store', $product) }}" data-cart-form style="position: relative; z-index: 3">@csrf<button class="btn btn-sm btn-navy" aria-label="Add {{ $product->title }} to cart"><i class="bi bi-cart-plus"></i></button></form>
                        @endif
                    </div>
                </div>
            </article>
        </div>
    @endforeach
</div>
@if ($products->isEmpty())<p class="text-muted">No tools found.</p>@endif
