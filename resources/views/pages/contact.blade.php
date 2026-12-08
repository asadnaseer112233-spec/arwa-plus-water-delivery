{{-- Contact page: phone, WhatsApp, address, and message helper --}}
@extends('layouts.app')

@section('title', 'Contact Us')
@section('meta_description', 'Contact ARWA PLUS for drinking water delivery in Kohi Goth and Malir, Karachi. Reach us by phone, WhatsApp, or visit our business location.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ Contact</span>
            </div>
            <span class="eyebrow">Contact us</span>
            <h1>We are here to help.</h1>
            <p>
                Questions about delivery, an existing order, or a monthly account? Reach the
                {{ $business['name'] ?: 'ARWA PLUS' }} team using any of the options below.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="contact-card h-100">
                        <div class="icon"><i class="bi bi-geo-alt"></i></div>
                        <h3>Visit us</h3>
                        <p>{{ $business['address'] ?: 'Kohi Goth, Malir, Karachi, Pakistan' }}</p>
                        @if(!empty($business['address']))
                            <a class="d-inline-flex align-items-center gap-1 mt-2"
                               href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($business['address']) }}"
                               target="_blank" rel="noopener">
                                Open in Google Maps <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="contact-card h-100">
                        <div class="icon"><i class="bi bi-telephone"></i></div>
                        <h3>Call us</h3>
                        @if(!empty($business['business_phone']))
                            <p>
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business['business_phone']) }}">
                                    {{ $business['business_phone'] }}
                                </a>
                            </p>
                        @else
                            <p>Phone number is being updated. Please use WhatsApp or visit us.</p>
                        @endif
                        @if(!empty($business['business_hours']))
                            <p class="mt-2"><i class="bi bi-clock"></i> {{ $business['business_hours'] }}</p>
                        @endif
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="contact-card h-100">
                        <div class="icon"><i class="bi bi-whatsapp"></i></div>
                        <h3>WhatsApp</h3>
                        @php $contactWa = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I would like to ask about water delivery.'); @endphp
                        @if($contactWa)
                            <p><a href="{{ $contactWa }}" target="_blank" rel="noopener">Chat with ARWA PLUS</a></p>
                            <p class="mt-2">The fastest way to reach us for order support.</p>
                        @else
                            <p>WhatsApp is not configured yet. Please use the phone or visit us.</p>
                        @endif
                    </div>
                </div>

                <div class="col-md-6 col-lg-3">
                    <div class="contact-card h-100">
                        <div class="icon"><i class="bi bi-envelope"></i></div>
                        <h3>Email</h3>
                        @if(!empty($business['business_email']))
                            <p><a href="mailto:{{ $business['business_email'] }}">{{ $business['business_email'] }}</a></p>
                        @else
                            <p>Email is being updated. Please use WhatsApp, phone, or the contact form.</p>
                        @endif
                        <p class="mt-2"><a href="{{ route('track.index') }}"><i class="bi bi-geo-alt"></i> Track an order</a></p>
                    </div>
                </div>
            </div>

            @if(!empty($teamContacts))
            <div class="row g-4 mt-1 mt-lg-2">
                <div class="col-12">
                    <div class="content-card">
                        <span class="eyebrow">Delivery team</span>
                        <h2 class="h4 mb-1">Call our riders directly</h2>
                        <p class="text-muted mb-4">
                            For delivery updates, call the rider carrying your order. You can also send a WhatsApp message.
                        </p>

                        <div class="row g-3">
                            @foreach($teamContacts as $contact)
                                <div class="col-md-4">
                                    <div class="contact-card h-100">
                                        <div class="icon"><i class="bi bi-person-badge"></i></div>
                                        <h3>{{ $contact['name'] }}</h3>
                                        <p class="mb-1">
                                            <a href="tel:{{ $contact['tel'] }}">{{ $contact['display'] }}</a>
                                        </p>
                                        @php $riderWa = whatsapp_link($contact['phone'], 'Assalam-o-Alaikum '.$contact['name'].', I would like to ask about my ARWA PLUS water delivery.'); @endphp
                                        @if($riderWa)
                                            <p class="mt-2 mb-0">
                                                <a href="{{ $riderWa }}" target="_blank" rel="noopener">
                                                    <i class="bi bi-whatsapp"></i> WhatsApp
                                                </a>
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @endif

            <div class="row g-4 mt-1 mt-lg-2">
                <div class="col-lg-7">
                    <div class="content-card h-100">
                        <h2 class="h4 mb-2">{{ $business['whatsapp'] ? 'Send us a WhatsApp message' : 'Tell us what you need' }}</h2>
                        @if($business['whatsapp'])
                            <p class="mb-4">
                                Fill in the details below and we will open WhatsApp with your message ready.
                                Nothing is sent until you press send inside WhatsApp.
                            </p>

                            <form id="whatsappContactForm"
                                  data-wa-base="{{ whatsapp_link($business['whatsapp']) }}"
                                  class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="contactName">Your name</label>
                                    <input type="text" class="form-control" id="contactName" name="name" maxlength="120" required placeholder="e.g. Ahmed Khan">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="contactPhone">Mobile number</label>
                                    <input type="tel" class="form-control" id="contactPhone" name="phone" maxlength="20" required placeholder="03xx xxxxxxx">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="contactTopic">What is this about?</label>
                                    <select class="form-select" id="contactTopic" name="topic">
                                        <option>Order help</option>
                                        <option>Monthly account</option>
                                        <option>Delivery question</option>
                                        <option>Something else</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="contactMessage">Message</label>
                                    <textarea class="form-control" id="contactMessage" name="message" rows="4" maxlength="800" required
                                              placeholder="Write your message here. Include your Order ID if you have one."></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-ap">
                                        <i class="bi bi-whatsapp me-1"></i> Open WhatsApp with Message
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="info-note">
                                <i class="bi bi-info-circle"></i>
                                <div>
                                    Online messaging is not configured yet. You can still place an order online,
                                    track an existing order, or apply for a monthly account. Business contact details
                                    are shown on this page whenever they are available.
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <a href="{{ route('order.create') }}" class="btn btn-ap">Place an order</a>
                                <a href="{{ route('track.index') }}" class="btn btn-outline-ap">Track order</a>
                                <a href="{{ route('monthly.create') }}" class="btn btn-outline-ap">Monthly account</a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="content-card h-100">
                        <h2 class="h4 mb-3">Delivery areas</h2>
                        @if(!empty($areas))
                            <p>We currently deliver in these areas:</p>
                            <div class="area-chips">
                                @foreach($areas as $area)
                                    <span class="area-chip"><i class="bi bi-geo-alt"></i> {{ $area }}</span>
                                @endforeach
                            </div>
                        @else
                            <p>Delivery areas are being updated. Contact us to confirm whether we deliver to your address.</p>
                        @endif

                        @if(!empty($business['free_delivery_note']))
                            <div class="info-note mt-4">
                                <i class="bi bi-truck"></i>
                                <div>{{ $business['free_delivery_note'] }}</div>
                            </div>
                        @endif

                        <hr class="my-4">

                        <h3 class="h6 text-uppercase text-muted mb-3">Quick links</h3>
                        <ul class="check-list mb-0">
                            <li><i class="bi bi-bag-check"></i> <a href="{{ route('order.create') }}">Place a water order</a></li>
                            <li><i class="bi bi-geo-alt"></i> <a href="{{ route('track.index') }}">Track an existing order</a></li>
                            <li><i class="bi bi-arrow-repeat"></i> <a href="{{ route('repeat.index') }}">Repeat a previous order</a></li>
                            <li><i class="bi bi-receipt"></i> <a href="{{ route('monthly.create') }}">Apply for a monthly account</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="page-cta">
                <h2>Need water today?</h2>
                <p>Place your order online and we will confirm it for delivery.</p>
                <a href="{{ route('order.create') }}" class="btn btn-ap btn-lg">
                    <i class="bi bi-droplet-half me-1"></i> Order Water Now
                </a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @if($business['whatsapp'])
        <script>
            (function () {
                const form = document.getElementById('whatsappContactForm');
                if (!form) return;

                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    if (!form.checkValidity()) {
                        form.reportValidity();
                        return;
                    }

                    const name = form.name.value.trim();
                    const phone = form.phone.value.trim();
                    const topic = form.topic.value;
                    const message = form.message.value.trim();

                    const text = 'Assalam-o-Alaikum ARWA PLUS,\n\n'
                        + 'Name: ' + name + '\n'
                        + 'Mobile: ' + phone + '\n'
                        + 'Topic: ' + topic + '\n\n'
                        + message;

                    const base = form.dataset.waBase || 'https://wa.me/';
                    const url = base + (base.includes('?') ? '&' : '?') + 'text=' + encodeURIComponent(text);
                    window.open(url, '_blank', 'noopener');
                });
            })();
        </script>
    @endif
@endpush
