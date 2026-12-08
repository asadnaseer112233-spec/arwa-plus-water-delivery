{{-- About page: business information --}}
@extends('layouts.app')

@section('title', 'About Us')
@section('meta_description', 'Learn about ARWA PLUS, a local drinking water delivery service in Kohi Goth, Malir, Karachi, offering 5-litre and 19-litre water cans.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ About Us</span>
            </div>
            <span class="eyebrow">About {{ $business['name'] ?: 'ARWA PLUS' }}</span>
            <h1>Why I made this website.</h1>
            <p>
                We are a neighbourhood drinking water supplier serving Kohi Goth, Malir, and nearby areas of Karachi.
                Orders used to come by phone. When I was out delivering, I could miss a call and leave a customer waiting.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="about-visual">
                        <img src="{{ asset('assets/images/about-water.svg') }}" alt="Illustration of clean drinking water and water cans">
                        <div class="experience-card">
                            <strong>{{ $business['delivery_areas'] ? '100%' : 'Local' }}</strong>
                            <span>focus on our own neighbourhood</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <span class="eyebrow">Why I built the site</span>
                    <h2 class="section-title">Customers needed a way to order while I was out delivering.</h2>
                    <p>
                        {{ $business['name'] ?: 'ARWA PLUS' }} exists because customers needed to order without calling.
                        When I missed a call, customers had to wait or call again. This site saves the order for me to review.
                        families and businesses order online, track their delivery, and reorder the same cans easily.
                    </p>
                    <p>
                        We deliver in two practical sizes — 5-litre cans for everyday use and 19-litre cans for families,
                        offices, and shops. Every order is confirmed by our team before it goes out for delivery.
                    </p>
                    <ul class="check-list">
                        <li><i class="bi bi-check-circle-fill"></i> Based in {{ $business['address'] ?: 'Kohi Goth, Malir, Karachi' }}</li>
                        <li><i class="bi bi-check-circle-fill"></i> Serving {{ $business['delivery_areas'] ?: 'Kohi Goth and Malir' }}</li>
                        <li><i class="bi bi-check-circle-fill"></i> Cash on delivery and approved monthly accounts</li>
                        <li><i class="bi bi-check-circle-fill"></i> Order online without creating an account</li>
                    </ul>
                    <a href="{{ route('contact') }}" class="btn btn-outline-ap">
                        Get in touch <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section bg-sky">
        <div class="container">
            <div class="text-center mb-5">
                <span class="eyebrow">What we stand for</span>
                <h2 class="section-title">Simple standards we do not compromise on</h2>
                <p class="section-lead mx-auto">Every part of our service is designed to make drinking water easier to get and easier to trust.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="value-card h-100">
                        <div class="icon"><i class="bi bi-droplet"></i></div>
                        <h3>Clean water</h3>
                        <p>Carefully filled drinking water delivered in sealed cans for homes and businesses.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="value-card h-100">
                        <div class="icon"><i class="bi bi-receipt"></i></div>
                        <h3>Honest pricing</h3>
                        <p>Clear prices in Pakistani Rupees. No hidden charges added after you order.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="value-card h-100">
                        <div class="icon"><i class="bi bi-truck"></i></div>
                        <h3>Reliable delivery</h3>
                        <p>Local delivery with status updates from confirmation through to your doorstep.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="value-card h-100">
                        <div class="icon"><i class="bi bi-people"></i></div>
                        <h3>Local service</h3>
                        <p>You deal with a neighbourhood team that knows the area and its customers.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-5 align-items-start">
                <div class="col-lg-5">
                    <span class="eyebrow">From order to doorstep</span>
                    <h2 class="section-title">What happens after you order</h2>
                    <p>
                        We keep you informed at every stage. You can check the latest status any time using your
                        Order ID and the mobile number you ordered with.
                    </p>
                    <div class="info-note mt-4">
                        <i class="bi bi-shield-check"></i>
                        <div>
                            For your privacy, order details are only shown when both the Order ID and mobile number match.
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="process-list">
                        <div class="process-item">
                            <div class="process-number">1</div>
                            <div>
                                <h3>Order received</h3>
                                <p>Your order is saved with a unique Order ID and appears as Pending.</p>
                            </div>
                        </div>
                        <div class="process-item">
                            <div class="process-number">2</div>
                            <div>
                                <h3>Order confirmed</h3>
                                <p>Our team reviews the order, confirms availability, and prepares it for delivery.</p>
                            </div>
                        </div>
                        <div class="process-item">
                            <div class="process-number">3</div>
                            <div>
                                <h3>Out for delivery</h3>
                                <p>A rider is assigned and the order is on its way to your address.</p>
                            </div>
                        </div>
                        <div class="process-item">
                            <div class="process-number">4</div>
                            <div>
                                <h3>Delivered</h3>
                                <p>Your water arrives. Cash orders are paid on delivery; monthly orders go to your invoice.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="monthly-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="eyebrow text-white-50" style="color: rgba(255,255,255,.55) !important;">For regular customers</span>
                        <h2>Drink water daily? A monthly account keeps it simple.</h2>
                        <p>
                            Apply for a monthly account and, once approved, order normally while we track your balance
                            and prepare a monthly invoice.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('monthly.create') }}" class="btn btn-aqua btn-lg">
                            Apply now <i class="bi bi-arrow-up-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
