{{-- Home page: hero, products, how-it-works, service area, CTA --}}
@extends('layouts.app')

@section('title', 'Fresh Drinking Water Delivered')

@section('content')
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <div class="hero-badge">
                        <span class="dot"></span>
                        Drinking water delivery in {{ $business['delivery_areas'] ?: 'Kohi Goth, Malir' }}
                    </div>
                    <h1>Order water here, even when I am out delivering.</h1>
                    <p>
                        ARWA PLUS supplies clean, refreshing drinking water in 5-litre and 19-litre cans.
                        Choose 5L or 19L cans and send your delivery details here. No account or call is needed.
                    </p>

                    <div class="hero-actions">
                        <a href="{{ route('order.create') }}" class="btn btn-ap btn-lg">
                            <i class="bi bi-droplet-half me-1"></i> Order Water Now
                        </a>
                        <a href="{{ route('track.index') }}" class="btn btn-outline-ap btn-lg">
                            <i class="bi bi-geo-alt me-1"></i> Track Order
                        </a>
                    </div>

                    <div class="trust-row">
                        <span class="trust-item"><i class="bi bi-patch-check"></i> Sealed &amp; clean</span>
                        <span class="trust-item"><i class="bi bi-truck"></i> Doorstep delivery</span>
                        <span class="trust-item"><i class="bi bi-credit-card"></i> Pay on delivery</span>
                    </div>

                    <div class="hero-stats">
                        <div class="hero-stat">
                            <strong>{{ $products->count() }}</strong>
                            <span>Can sizes</span>
                        </div>
                        <div class="hero-stat">
                            <strong>{{ $products->isNotEmpty() ? money($products->min('price')) : '—' }}</strong>
                            <span>Starting price</span>
                        </div>
                        <div class="hero-stat">
                            <strong>No account</strong>
                            <span>needed to order</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="hero-visual">
                        <img src="{{ asset('assets/images/hero-cans-final.png') }}" alt="ARWA PLUS 19-litre and 5-litre water cans ready for delivery" class="hero-photo">
                        @if($products->isNotEmpty())
                            <div class="hero-price-card">
                                <div class="icon"><i class="bi bi-droplet"></i></div>
                                <div>
                                    <small>Fresh drinking water</small>
                                    <strong>From {{ money($products->min('price')) }} per can</strong>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container feature-strip">
        <div class="feature-strip-inner">
            <div class="feature-mini">
                <div class="icon"><i class="bi bi-shield-check"></i></div>
                <div>
                    <strong>Clean &amp; safe</strong>
                    <span>Carefully filled drinking water</span>
                </div>
            </div>
            <div class="feature-mini">
                <div class="icon"><i class="bi bi-lightning-charge"></i></div>
                <div>
                    <strong>Quick ordering</strong>
                    <span>No account or app required</span>
                </div>
            </div>
            <div class="feature-mini">
                <div class="icon"><i class="bi bi-geo-alt"></i></div>
                <div>
                    <strong>Local delivery</strong>
                    <span>{{ $business['delivery_areas'] ?: 'Kohi Goth & Malir' }}</span>
                </div>
            </div>
            <div class="feature-mini">
                <div class="icon"><i class="bi bi-receipt"></i></div>
                <div>
                    <strong>Easy monthly billing</strong>
                    <span>For approved regular customers</span>
                </div>
            </div>
        </div>
    </div>

    <section class="section" id="products">
        <div class="container">
            <div class="row align-items-end mb-4 mb-lg-5">
                <div class="col-lg-7">
                    <span class="eyebrow">Our water cans</span>
                    <h2 class="section-title">Simple choices. Honest prices.</h2>
                    <p class="section-lead">Pick the size that fits your home or business. You can order both sizes in the same order.</p>
                </div>
                <div class="col-lg-5 text-lg-end mt-3 mt-lg-0">
                    <a href="{{ route('products.index') }}" class="btn btn-outline-ap">
                        View all products <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            @if($products->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-droplet"></i>
                    <h3 class="h5">Products are being updated</h3>
                    <p class="mb-0">Please check back shortly or contact ARWA PLUS for availability.</p>
                </div>
            @else
                <div class="row g-4">
                    @foreach($products as $product)
                        <div class="col-md-6 col-lg-5 {{ $loop->first ? 'offset-lg-1' : '' }}">
                            @include('partials.product-card', ['product' => $product])
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section bg-sky" id="how-it-works">
        <div class="container">
            <div class="text-center mb-5">
                <span class="eyebrow">How it works</span>
                <h2 class="section-title">Water at your door in four easy steps</h2>
                <p class="section-lead mx-auto">No calls, no complicated forms. Just the water you need.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="step-card">
                        <div class="step-number">01</div>
                        <h3>Choose your cans</h3>
                        <p>Select 5-litre, 19-litre, or both, and set the quantity you need.</p>
                        <span class="step-connector d-none d-lg-block"></span>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="step-card">
                        <div class="step-number">02</div>
                        <h3>Share your address</h3>
                        <p>Enter your name, mobile number, area, and complete delivery address.</p>
                        <span class="step-connector d-none d-lg-block"></span>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="step-card">
                        <div class="step-number">03</div>
                        <h3>We confirm</h3>
                        <p>ARWA PLUS reviews your order, then confirms it for delivery.</p>
                        <span class="step-connector d-none d-lg-block"></span>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="step-card">
                        <div class="step-number">04</div>
                        <h3>Delivered fresh</h3>
                        <p>Your water arrives at your doorstep. Track the status any time.</p>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5">
                <a href="{{ route('order.create') }}" class="btn btn-ap btn-lg">
                    <i class="bi bi-bag-check me-1"></i> Start Your Order
                </a>
            </div>
        </div>
    </section>

    <section class="section" id="about">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="about-visual reveal">
                        <img src="{{ asset('assets/images/about-water.svg') }}" alt="Clean drinking water quality illustration">
                        <div class="experience-card">
                            <strong>2</strong>
                            <span>can sizes for homes &amp; businesses</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <span class="eyebrow">About ARWA PLUS</span>
                    <h2 class="section-title">Your local water delivery partner in Malir.</h2>
                    <p>
                        ARWA PLUS is a local drinking water supplier based in Kohi Goth, Malir, Karachi.
                        We keep ordering simple: clear prices, quick confirmation, and reliable doorstep delivery.
                    </p>
                    <ul class="check-list">
                        <li><i class="bi bi-check-circle-fill"></i> Clean drinking water in sealed cans</li>
                        <li><i class="bi bi-check-circle-fill"></i> Clear prices in Pakistani Rupees</li>
                        <li><i class="bi bi-check-circle-fill"></i> Order online without creating an account</li>
                        <li><i class="bi bi-check-circle-fill"></i> Track your order with your Order ID</li>
                    </ul>
                    <a href="{{ route('about') }}" class="btn btn-outline-ap">
                        Learn more about us <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="monthly-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="eyebrow text-white-50" style="color: rgba(255,255,255,.55) !important;">Monthly billing</span>
                        <h2>Order regularly? Pay once a month.</h2>
                        <p>
                            Approved monthly customers can place orders normally and settle their balance through a
                            simple monthly invoice. Apply online and ARWA PLUS will review your request.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('monthly.create') }}" class="btn btn-aqua btn-lg">
                            Apply for monthly account <i class="bi bi-arrow-up-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-sky" id="contact">
        <div class="container">
            <div class="text-center mb-5">
                <span class="eyebrow">Contact</span>
                <h2 class="section-title">We are close by, in Kohi Goth.</h2>
                <p class="section-lead mx-auto">Delivery, order help, or a monthly account question — here is how to reach ARWA PLUS.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="contact-card">
                        <div class="icon"><i class="bi bi-geo-alt"></i></div>
                        <h3>Business location</h3>
                        <p>{{ $business['address'] ?: 'Kohi Goth, Malir, Karachi, Pakistan' }}</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="contact-card">
                        <div class="icon"><i class="bi bi-truck"></i></div>
                        <h3>Delivery area</h3>
                        <p>{{ $business['delivery_areas'] ?: 'Kohi Goth, Malir' }}</p>
                        @if($business['free_delivery_note'])
                            <p class="mt-1"><i class="bi bi-check2-circle text-success"></i> {{ $business['free_delivery_note'] }}</p>
                        @endif
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="contact-card">
                        <div class="icon"><i class="bi bi-chat-dots"></i></div>
                        <h3>Order support</h3>
                        @if($business['whatsapp'])
                            <p><a href="{{ whatsapp_link($business['whatsapp'], 'Assalam-o-Alaikum ARWA PLUS, I need help with my order.') }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp us</a></p>
                        @endif
                        @if($business['business_phone'])
                            <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $business['business_phone']) }}"><i class="bi bi-telephone"></i> {{ $business['business_phone'] }}</a></p>
                        @endif
                        <p><a href="{{ route('track.index') }}"><i class="bi bi-geo-alt"></i> Track an existing order</a></p>
                        <p><a href="{{ route('contact') }}"><i class="bi bi-envelope"></i> Contact page</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="page-cta">
                <h2>Ready for fresh water at your door?</h2>
                <p>Place an order when you need cans. No account or call is needed.</p>
                <a href="{{ route('order.create') }}" class="btn btn-ap btn-lg">
                    <i class="bi bi-droplet-half me-1"></i> Order Water Now
                </a>
            </div>
        </div>
    </section>
@endsection
