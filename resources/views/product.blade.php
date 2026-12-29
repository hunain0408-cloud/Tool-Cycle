@extends('layouts.app')
@section('title', $product->title)
@section('content')
    @php
        $whatsappUrl = $product->whatsappLink('Hello, I am interested in "'.$product->title.'" on ToolCycle: '.route('products.show', $product));
        $isSaved = in_array($product->id, $savedIds ?? [], true);
        $canChat = ! $product->isStoreProduct() && $product->status === 'available' && auth()->id() !== $product->seller_id;
    @endphp
    <div class="row g-4">
        <div class="col-md-6">
            @if ($product->images->count() > 1)
                <div id="gallery" class="carousel slide carousel-dark">
                    <div class="carousel-inner">
                        @foreach ($product->images as $image)
                            <div class="carousel-item {{ $loop->first ? 'active' : '' }}"><img src="{{ $image->url() }}" alt="{{ $product->title }}" class="product-photo large" loading="{{ $loop->first ? 'eager' : 'lazy' }}"></div>
                        @endforeach
                    </div>
                    <button class="carousel-control-prev" data-bs-target="#gallery" data-bs-slide="prev" aria-label="Previous"><span class="carousel-control-prev-icon"></span></button>
                    <button class="carousel-control-next" data-bs-target="#gallery" data-bs-slide="next" aria-label="Next"><span class="carousel-control-next-icon"></span></button>
                </div>
            @else
                <x-photo :product="$product" large />
            @endif
        </div>
        <div class="col-md-6">
            <span class="badge text-bg-light border">{{ $product->category->name }}</span>
            <span class="badge {{ $product->status === 'available' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $product::STATUSES[$product->status] }}</span>
            @if (! $product->isStoreProduct() && $product->approval_status !== 'approved')
                <span class="badge text-bg-warning text-dark">{{ $product::APPROVAL_STATUSES[$product->approval_status] ?? ucfirst($product->approval_status) }}</span>
            @endif
            <h1 class="h2 mt-2">{{ $product->title }}</h1>
            <p class="price fs-3 mb-3">Rs. {{ number_format($product->price) }}</p>
            <dl class="row mb-2">
                <dt class="col-4">Condition</dt><dd class="col-8">{{ $product::CONDITIONS[$product->condition] }}</dd>
                <dt class="col-4">In stock</dt><dd class="col-8">{{ $product->quantity }}</dd>
                <dt class="col-4">Location</dt><dd class="col-8">{{ $product->area ? $product->area.', ' : '' }}{{ $product->city }}</dd>
                <dt class="col-4">Sold by</dt><dd class="col-8">{{ $product->sellerDisplayName() }}</dd>
            </dl>
            <p style="white-space: pre-line">{{ $product->description }}</p>
            <div class="d-flex flex-wrap gap-2 mb-3">
                @if ($product->canBeOrdered())
                    <form method="POST" action="{{ route('cart.store', $product) }}" data-cart-form>@csrf<button class="btn btn-accent btn-lg"><i class="bi bi-cart-plus"></i> Add to cart</button></form>
                @elseif (! $product->isStoreProduct() && $product->status === 'available')
                    @if ($canChat)
                        <button class="btn btn-accent btn-lg" data-bs-toggle="modal" data-bs-target="#warning" data-warning-action="chat"><i class="bi bi-chat-dots"></i> Chat with seller</button>
                    @endif
                    @if ($whatsappUrl)
                        <button class="btn btn-success btn-lg" data-bs-toggle="modal" data-bs-target="#warning" data-warning-action="whatsapp"><i class="bi bi-whatsapp"></i> WhatsApp seller</button>
                    @endif
                @endif
                <form method="POST" action="{{ route('products.save', $product) }}">@csrf<button class="btn btn-outline-secondary btn-lg"><i class="bi {{ $isSaved ? 'bi-heart-fill text-accent' : 'bi-heart' }}"></i> {{ $isSaved ? 'Saved' : 'Save' }}</button></form>
            </div>
            @if ($product->isStoreProduct())
                <p class="note"><i class="bi bi-patch-check-fill text-accent"></i> Verified by ToolCycle. Pay cash on delivery.</p>
            @else
                <a class="small" href="{{ route('contact', ['type' => 'seller_report', 'seller' => $product->seller_id]) }}">Report this seller</a>
            @endif
            <p class="small text-muted mt-2">Posted {{ $product->created_at->format('d M Y') }} &middot; Updated {{ $product->updated_at->format('d M Y') }}</p>
        </div>
    </div>
    @if (! $product->isStoreProduct() && $product->status === 'available' && ($whatsappUrl || $canChat))
        <div class="modal fade" id="warning" tabindex="-1" aria-labelledby="warningTitle" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header"><h2 class="modal-title h5" id="warningTitle">Before you deal with a seller</h2></div>
                <div class="modal-body">Please check the tool and the seller carefully before paying. You can report a seller to us and we may take action, but ToolCycle is not responsible for losses in deals made with sellers.</div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    @if ($canChat)
                        <form id="warningChatForm" method="POST" action="{{ route('chats.start', $product) }}" class="d-inline @if($whatsappUrl) d-none @endif">
                            @csrf
                            <button class="btn btn-accent">I understand, start chat</button>
                        </form>
                    @endif
                    @if ($whatsappUrl)
                        <a id="warningWhatsappLink" class="btn btn-success" target="_blank" rel="noopener" href="{{ $whatsappUrl }}">I understand, continue</a>
                    @endif
                </div>
            </div></div>
        </div>
    @endif
    @if ($related->isNotEmpty())
        <section class="section"><h2 class="h4 mb-3">Similar tools</h2><x-product-grid :products="$related" /></section>
    @endif
@endsection
@push('scripts')
<script>
    const warningModal = document.getElementById('warning');
    const chatConfirm = document.getElementById('warningChatForm');
    const waConfirm = document.getElementById('warningWhatsappLink');
    warningModal?.addEventListener('show.bs.modal', (event) => {
        const mode = event.relatedTarget?.dataset.warningAction || 'whatsapp';
        if (chatConfirm) chatConfirm.classList.toggle('d-none', mode !== 'chat');
        if (waConfirm) waConfirm.classList.toggle('d-none', mode !== 'whatsapp');
    });
</script>
@endpush
