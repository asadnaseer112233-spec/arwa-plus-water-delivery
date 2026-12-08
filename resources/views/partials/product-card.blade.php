@php
    $tag = $product->size_litres >= 19 ? 'Most popular' : 'Everyday essential';
    $tagClass = $product->size_litres >= 19 ? 'popular' : '';
@endphp
<article class="product-card reveal">
    <div class="product-media">
        <span class="product-tag {{ $tagClass }}">{{ $tag }}</span>
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
    </div>
    <div class="product-body">
        <h3 class="product-title">{{ $product->name }}</h3>
        <p class="product-desc">{{ $product->description }}</p>

        <div class="product-price-row">
            <div class="product-price">
                {{ money($product->price) }} <small>/ can</small>
            </div>
            <span class="product-meta"><i class="bi bi-check2-circle"></i> In stock</span>
        </div>

        <div class="quantity-row">
            <div class="quantity-stepper" role="group" aria-label="Quantity for {{ $product->name }}">
                <button type="button" data-step="down" aria-label="Decrease quantity"><i class="bi bi-dash"></i></button>
                <input type="number" min="1" max="50" value="1" inputmode="numeric" aria-label="Quantity">
                <button type="button" data-step="up" aria-label="Increase quantity"><i class="bi bi-plus"></i></button>
            </div>
            <button type="button"
                    class="btn btn-ap"
                    data-add-to-order
                    data-product-id="{{ $product->id }}"
                    data-order-url="{{ route('order.create') }}">
                <i class="bi bi-bag-plus"></i> Add to Order
            </button>
        </div>
    </div>
</article>
