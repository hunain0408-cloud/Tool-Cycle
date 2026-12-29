@props(['product', 'size' => 48])
@if ($product && ($image = $product->images->first()))
    <img src="{{ $image->url() }}" alt="{{ $product->title }}" class="rounded border flex-shrink-0" style="width: {{ $size }}px; height: {{ $size }}px; object-fit: cover;" loading="lazy" decoding="async">
@else
    <span class="rounded border bg-light text-muted d-inline-grid flex-shrink-0" style="width: {{ $size }}px; height: {{ $size }}px; place-items: center;"><i class="bi bi-tools"></i></span>
@endif
