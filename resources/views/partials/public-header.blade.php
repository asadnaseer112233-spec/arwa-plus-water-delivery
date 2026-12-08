{{-- Top strip + main navigation for customer website --}}
<header class="top-strip">
    <div class="container">
        <div class="strip-left">
            <i class="bi bi-geo-alt me-1"></i>
            {{ $business['address'] ?? 'Kohi Goth, Malir, Karachi' }}
            @if(!empty($business['delivery_areas']))
                <span class="mx-2 opacity-50">•</span>
                <i class="bi bi-truck me-1"></i> Delivering to {{ $business['delivery_areas'] }}
            @endif
        </div>
        <div class="strip-right">
            @if(!empty($business['business_phone']))
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business['business_phone']) }}" class="me-3">
                    <i class="bi bi-telephone me-1"></i> {{ $business['business_phone'] }}
                </a>
            @endif
            @if(!empty($business['free_delivery_note']))
                <span><i class="bi bi-check2-circle me-1"></i> {{ $business['free_delivery_note'] }}</span>
            @elseif(!empty($business['business_hours']))
                <span><i class="bi bi-clock me-1"></i> {{ $business['business_hours'] }}</span>
            @else
                <span><i class="bi bi-droplet me-1"></i> Clean water, delivered with care</span>
            @endif
        </div>
    </div>
</header>

<nav class="site-nav navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/logo-wide.png') }}" alt="{{ $business['name'] ?? 'ARWA PLUS' }} logo" class="brand-mark">
            <span>
                <span class="brand-name">{{ $business['name'] ?? 'ARWA PLUS' }}</span>
                <span class="brand-sub">Drinking Water Delivery</span>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list fs-4"></i>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('track.*') ? 'active' : '' }}" href="{{ route('track.index') }}">Track Order</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('repeat.index') }}" class="btn btn-outline-ap btn-sm d-none d-xl-inline-flex align-items-center gap-1">
                    <i class="bi bi-arrow-repeat"></i> Repeat Order
                </a>
                <a href="{{ route('order.create') }}" class="btn btn-ap d-inline-flex align-items-center gap-2">
                    <i class="bi bi-droplet-half"></i> Order Water
                </a>
            </div>
        </div>
    </div>
</nav>
