@if (! empty($whatsNew))
<div class="modal fade" id="whatsNewModal" tabindex="-1" aria-labelledby="whatsNewModalLabel" aria-hidden="true" data-auto-modal data-dismiss-url="{{ route('whats-new.dismiss') }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background: var(--navy);">
                <div>
                    <h2 class="modal-title h5 mb-0 text-white" id="whatsNewModalLabel">
                        <i class="bi bi-stars text-warning me-2"></i>New since your last visit
                    </h2>
                    <div class="small text-white-50">Added since {{ $whatsNew['since']->diffForHumans() }}</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if ($whatsNew['categories']->isNotEmpty())
                    <div class="mb-4">
                        <h3 class="h6 text-uppercase text-muted mb-2">
                            New {{ Str::plural('category', $whatsNew['categories_count']) }} ({{ $whatsNew['categories_count'] }})
                        </h3>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($whatsNew['categories'] as $category)
                                <a href="{{ route('shop', ['category' => $category->slug]) }}" class="whats-new-cat" data-dismiss-trigger>
                                    <i class="bi bi-{{ $category->icon() }} text-accent me-1"></i>{{ $category->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($whatsNew['products']->isNotEmpty())
                    <div>
                        <h3 class="h6 text-uppercase text-muted mb-2">
                            New {{ Str::plural('tool', $whatsNew['products_count']) }} ({{ $whatsNew['products_count'] }})
                        </h3>
                        <div class="row g-2">
                            @foreach ($whatsNew['products'] as $product)
                                <div class="col-md-6">
                                    <a href="{{ route('products.show', $product) }}" class="whats-new-item" data-dismiss-trigger>
                                        <x-thumb :product="$product" :size="54" />
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-semibold text-dark text-truncate">{{ $product->title }}</div>
                                            <div class="d-flex align-items-center gap-2 small">
                                                <span class="price" style="font-size: .92rem;">Rs. {{ number_format($product->price) }}</span>
                                                <span class="badge text-bg-light border text-dark">{{ $product->isStoreProduct() ? 'Our Store' : 'Seller' }}</span>
                                            </div>
                                            @if ($product->category)
                                                <div class="small text-muted text-truncate">{{ $product->category->name }}</div>
                                            @endif
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                        @if ($whatsNew['products_count'] > $whatsNew['products']->count())
                            <p class="small text-muted mt-2 mb-0">
                                Plus {{ $whatsNew['products_count'] - $whatsNew['products']->count() }} more new {{ Str::plural('tool', $whatsNew['products_count'] - $whatsNew['products']->count()) }} in the shop.
                            </p>
                        @endif
                    </div>
                @endif
            </div>
            <div class="modal-footer justify-content-between">
                <a href="{{ route('shop', ['sort' => 'newest']) }}" class="btn btn-accent" data-dismiss-trigger>
                    <i class="bi bi-grid me-1"></i>Explore newest tools
                </a>
                <form method="POST" action="{{ route('whats-new.dismiss') }}" class="d-inline" data-dismiss-form>
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary" data-bs-dismiss="modal">Got it</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
