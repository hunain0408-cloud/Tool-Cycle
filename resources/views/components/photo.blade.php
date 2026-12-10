@props(['product', 'large' => false])
@if ($image = $product->images->first())
    <img src="{{ $image->url() }}" alt="{{ $product->title }}" class="product-photo {{ $large ? 'large' : '' }}">
@else
    <div class="product-photo {{ $large ? 'large' : '' }}"><i class="bi bi-tools"></i></div>
@endif
