{{-- Products page: shows available can sizes and prices --}}
@extends('layouts.app')

@section('title', 'Water Cans & Prices')
@section('meta_description', 'View ARWA PLUS drinking water can sizes and prices. Order 5-litre and 19-litre water cans online for delivery in Kohi Goth and Malir, Karachi.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ Products</span>
            </div>
            <span class="eyebrow">Products &amp; prices</span>
            <h1>Clean water in the size you need.</h1>
            <p>
                Choose from our 5-litre and 19-litre drinking water cans. Prices are updated by ARWA PLUS
                and every order is calculated on our server, so what you see here is what you pay.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if($products->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-droplet"></i>
                    <h3 class="h5">Products are being updated</h3>
                    <p class="mb-3">Our water cans are temporarily unavailable online. Please contact ARWA PLUS for delivery.</p>
                    <a href="{{ route('contact') }}" class="btn btn-ap">Contact ARWA PLUS</a>
                </div>
            @else
                <div class="row g-4 justify-content-center">
                    @foreach($products as $product)
                        <div class="col-md-6 col-lg-5">
                            @include('partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>

                <div class="row g-4 mt-4 mt-lg-5">
                    <div class="col-lg-4">
                        <div class="value-card">
                            <div class="icon"><i class="bi bi-shield-check"></i></div>
                            <h3>Sealed for safety</h3>
                            <p>Our cans are sealed and handled with care from filling to your doorstep.</p>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="value-card">
                            <div class="icon"><i class="bi bi-arrow-left-right"></i></div>
                            <h3>Mix both sizes</h3>
                            <p>Order 5-litre and 19-litre cans together in one simple order.</p>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="value-card">
                            <div class="icon"><i class="bi bi-cash-coin"></i></div>
                            <h3>Pay on delivery</h3>
                            <p>Pay cash when your water arrives. Approved monthly customers can pay monthly.</p>
                        </div>
                    </div>
                </div>

                <div class="content-card mt-4 mt-lg-5">
                    <h2 class="h4 mb-3">Price comparison</h2>
                    <div class="table-responsive">
                        <table class="table compare-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Can size</th>
                                    <th>Best for</th>
                                    <th>Price per can</th>
                                    <th class="text-end">Order</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($products as $product)
                                    <tr>
                                        <td>
                                            <strong>{{ $product->size_litres }} litres</strong>
                                            <span class="d-block text-muted small">{{ $product->name }}</span>
                                        </td>
                                        <td>
                                            {{ $product->size_litres >= 19 ? 'Families, offices, shops and daily use' : 'Small households, tea and kitchen use' }}
                                        </td>
                                        <td><strong>{{ money($product->price) }}</strong></td>
                                        <td class="text-end">
                                            <a href="{{ route('order.create', ['items' => [$product->id => 1]]) }}" class="btn btn-outline-ap btn-sm">
                                                Order now
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="form-text mt-3 mb-0">
                        <i class="bi bi-info-circle"></i>
                        {{ $business['free_delivery_note'] ?: 'Delivery is available in ' . $business['delivery_areas'] . '.' }}
                        Final delivery charges, if any, are shown before you place your order.
                    </p>
                </div>
            @endif
        </div>
    </section>

    <section class="section bg-sky">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="eyebrow">Ordering is easy</span>
                    <h2 class="section-title">No account. No app. Just water.</h2>
                    <p>
                        Add cans to your order, enter your delivery details, and choose how you want to pay.
                        You will receive a unique Order ID so you can track delivery any time.
                    </p>
                    <ul class="check-list">
                        <li><i class="bi bi-check-circle-fill"></i> Order both can sizes in one checkout</li>
                        <li><i class="bi bi-check-circle-fill"></i> Cash on delivery or approved monthly account</li>
                        <li><i class="bi bi-check-circle-fill"></i> Track using your Order ID and mobile number</li>
                        <li><i class="bi bi-check-circle-fill"></i> Repeat a previous order in a few clicks</li>
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('order.create') }}" class="btn btn-ap">
                            <i class="bi bi-bag-check me-1"></i> Start Order
                        </a>
                        <a href="{{ route('track.index') }}" class="btn btn-outline-ap">
                            <i class="bi bi-geo-alt me-1"></i> Track Order
                        </a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="about-visual">
                        <img src="{{ asset('assets/images/hero-water.svg') }}" alt="ARWA PLUS water cans">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="page-cta">
                <h2>Ready to order fresh drinking water?</h2>
                <p>Delivery is available in {{ $business['delivery_areas'] ?: 'Kohi Goth and Malir' }}. Place your order in about a minute.</p>
                <a href="{{ route('order.create') }}" class="btn btn-ap btn-lg">
                    <i class="bi bi-droplet-half me-1"></i> Order Water Now
                </a>
            </div>
        </div>
    </section>
@endsection
