{{-- Footer for customer website --}}
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand">
                    <img src="{{ asset('assets/images/logo-wide.png') }}" alt="{{ $business['name'] ?? 'ARWA PLUS' }}">
                    <strong>{{ $business['name'] ?? 'ARWA PLUS' }}</strong>
                </div>
                <p class="mb-3">
                    Clean, refreshing drinking water delivered to your doorstep in Kohi Goth and Malir, Karachi.
                    Order in a minute, track any time.
                </p>
                <div class="d-flex gap-2">
                    @if(!empty($business['business_phone']))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business['business_phone']) }}" class="btn btn-light-ap btn-sm" aria-label="Call ARWA PLUS">
                            <i class="bi bi-telephone"></i>
                        </a>
                    @endif
                    @php $footerWa = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I would like to order water.'); @endphp
                    @if($footerWa)
                        <a href="{{ $footerWa }}" target="_blank" rel="noopener" class="btn btn-light-ap btn-sm" aria-label="WhatsApp ARWA PLUS">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="btn btn-light-ap btn-sm" aria-label="Contact page">
                        <i class="bi bi-envelope"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('products.index') }}">Products &amp; Prices</a></li>
                    <li><a href="{{ route('about') }}">About Us</a></li>
                    <li><a href="{{ route('contact') }}">Contact</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6 col-6">
                <h4>Order &amp; Track</h4>
                <ul class="footer-links">
                    <li><a href="{{ route('order.create') }}">Place an Order</a></li>
                    <li><a href="{{ route('track.index') }}">Track Order</a></li>
                    <li><a href="{{ route('repeat.index') }}">Repeat Order</a></li>
                    <li><a href="{{ route('monthly.create') }}">Monthly Account</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-6">
                <h4>Contact</h4>
                <ul class="footer-contact">
                    <li>
                        <i class="bi bi-geo-alt"></i>
                        <span>{{ $business['address'] ?? 'Kohi Goth, Malir, Karachi, Pakistan' }}</span>
                    </li>
                    @if(!empty($business['business_phone']))
                        <li>
                            <i class="bi bi-telephone"></i>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business['business_phone']) }}">{{ $business['business_phone'] }}</a>
                        </li>
                    @endif
                    @if(!empty($business['whatsapp']))
                        <li>
                            <i class="bi bi-whatsapp"></i>
                            <a href="{{ whatsapp_link($business['whatsapp']) }}" target="_blank" rel="noopener">WhatsApp us</a>
                        </li>
                    @endif
                    @if(!empty($business['business_hours']))
                        <li>
                            <i class="bi bi-clock"></i>
                            <span>{{ $business['business_hours'] }}</span>
                        </li>
                    @endif
                    @if(!empty($business['delivery_areas']))
                        <li>
                            <i class="bi bi-truck"></i>
                            <span>Delivery areas: {{ $business['delivery_areas'] }}</span>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $business['name'] ?? 'ARWA PLUS' }}. All rights reserved.</span>
            <span>
                <a href="{{ route('track.index') }}">Track your order</a>
                <span class="mx-2">·</span>
                <a href="{{ route('admin.login') }}">Admin Login</a>
            </span>
        </div>
    </div>
</footer>
