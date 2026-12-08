{{-- Track order page: customer enters Order ID + phone to see status --}}
@extends('layouts.app')

@section('title', 'Track Your Order')
@section('meta_description', 'Track your ARWA PLUS water delivery using your Order ID and registered mobile number.')

@php $hasResult = ($verified ?? false) && isset($order); @endphp
@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ Track Order</span>
            </div>
            <span class="eyebrow">Order tracking</span>
            <h1>{{ $hasResult ? 'Your order status.' : 'Where is your water?' }}</h1>
            <p>
                Enter your Order ID and the mobile number you used when ordering.
                For your privacy, both must match before any order details are shown.
            </p>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            <div class="track-shell">
                @unless($hasResult)
                    <div class="track-form-card">
                        <div class="text-center mb-4">
                            <div class="contact-card-icon mx-auto mb-3">
                                <i class="bi bi-geo-alt"></i>
                            </div>
                            <h2 class="h4 mb-2">Track an order</h2>
                            <p class="mb-0">You will find your Order ID on the confirmation page after placing an order.</p>
                        </div>

                        <form method="POST" action="{{ route('track.submit') }}" class="row g-3">
                            @csrf
                            <div class="col-md-6">
                                <label for="order_number" class="form-label">Order ID</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-receipt"></i>
                                    <input type="text"
                                           class="form-control @error('order_number') is-invalid @enderror"
                                           id="order_number"
                                           name="order_number"
                                           value="{{ old('order_number') }}"
                                           maxlength="30"
                                           placeholder="e.g. AP-20260101-AB12"
                                           autocomplete="off"
                                           required>
                                </div>
                                @error('order_number')
                                    <div class="text-danger small fw-semibold mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label">Registered mobile number</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-telephone"></i>
                                    <input type="tel"
                                           class="form-control @error('phone') is-invalid @enderror"
                                           id="phone"
                                           name="phone"
                                           value="{{ old('phone') }}"
                                           maxlength="20"
                                           placeholder="03xx xxxxxxx"
                                           autocomplete="tel"
                                           inputmode="tel"
                                           required>
                                </div>
                                @error('phone')
                                    <div class="text-danger small fw-semibold mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-ap w-100">
                                    <i class="bi bi-search me-1"></i> Track My Order
                                </button>
                            </div>
                        </form>

                        <div class="info-note mt-4">
                            <i class="bi bi-shield-lock"></i>
                            <div>
                                We never show other customers' orders. If the Order ID and mobile number do not match,
                                you will receive the same generic message.
                            </div>
                        </div>

                        <div class="text-center mt-4 small">
                            Lost your Order ID? Check your order confirmation page or
                            @php $trackWa = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I need help finding my Order ID.'); @endphp
                            @if($trackWa)
                                <a href="{{ $trackWa }}" target="_blank" rel="noopener">contact us on WhatsApp</a>.
                            @else
                                <a href="{{ route('contact') }}">contact ARWA PLUS</a>.
                            @endif
                        </div>
                    </div>
                @else
                    @if($order->isCancelled())
                        <div class="status-banner cancelled">
                            <div>
                                <span class="status-kicker">Order {{ $order->order_number }}</span>
                                <h2>This order was cancelled</h2>
                                <p class="mb-0">
                                    Placed {{ $order->created_at->format('d M Y, h:i A') }}
                                    @if($order->cancelled_at)
                                        · Cancelled {{ $order->cancelled_at->format('d M Y, h:i A') }}
                                    @endif
                                </p>
                            </div>
                            <span class="badge-soft-danger">Cancelled</span>
                        </div>
                    @else
                        <div class="status-banner">
                            <div>
                                <span class="status-kicker">Order {{ $order->order_number }}</span>
                                <h2>Status: {{ $order->statusLabel() }}</h2>
                                <p class="mb-0">
                                    Placed {{ $order->created_at->format('d M Y, h:i A') }} · {{ $order->paymentMethodLabel() }}
                                </p>
                            </div>
                            <span class="{{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                        </div>

                        <div class="track-form-card mt-4">
                            <div class="timeline">
                                @php $steps = $order->trackingSteps(); @endphp
                                @php $progress = 0; @endphp
                                @foreach($steps as $index => $step)
                                    @php $progress = $step['done'] ? $index : $progress; @endphp
                                    <div class="timeline-step {{ $step['done'] ? 'done' : '' }} {{ $step['current'] ? 'current' : '' }}">
                                        <div class="timeline-dot">
                                            <i class="bi {{ $step['done'] ? 'bi-check-lg' : 'bi-circle' }}"></i>
                                        </div>
                                        <span class="timeline-label">{{ $step['label'] }}</span>
                                        <span class="timeline-date">
                                            {{ $step['date'] ? $step['date']->format('d M, h:i A') : '—' }}
                                        </span>
                                    </div>
                                @endforeach
                                <div class="timeline-progress" style="width: {{ $progress > 0 ? ($progress / 3) * 100 : 0 }}%;"></div>
                            </div>

                            <div class="row g-3 mt-4">
                                <div class="col-md-6">
                                    <div class="detail-box h-100">
                                        <h4>Delivery to</h4>
                                        <p>
                                            <strong>{{ $order->customer_name }}</strong><br>
                                            {{ $order->customer_phone }}<br>
                                            {{ $order->delivery_address }}<br>
                                            {{ $order->area }}
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-box h-100">
                                        <h4>Order summary</h4>
                                        @foreach($order->items as $item)
                                            <div class="detail-row">
                                                <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                                                <strong>{{ money($item->line_total) }}</strong>
                                            </div>
                                        @endforeach
                                        <div class="detail-row">
                                            <span>Delivery</span>
                                            <strong>{{ (float) $order->delivery_charge > 0 ? money($order->delivery_charge) : 'Free' }}</strong>
                                        </div>
                                        <div class="detail-row">
                                            <span>Total</span>
                                            <strong>{{ money($order->total) }}</strong>
                                        </div>
                                        <div class="detail-row">
                                            <span>Payment</span>
                                            <strong>{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if($order->statusHistories->isNotEmpty())
                                <div class="mt-4">
                                    <h3 class="h6 text-uppercase text-muted mb-3">Recent activity</h3>
                                    <div class="history-list">
                                        @foreach($order->statusHistories->take(6) as $history)
                                            <div class="history-item">
                                                <div class="history-dot"></div>
                                                <div>
                                                    <strong>{{ $history->statusLabel() }}</strong>
                                                    <span class="history-date">{{ $history->created_at->format('d M Y, h:i A') }}</span>
                                                    @if($history->note)
                                                        <p class="mb-0">{{ $history->note }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <a href="{{ route('track.index') }}" class="btn btn-outline-ap">
                                    <i class="bi bi-search me-1"></i> Track another order
                                </a>
                                <a href="{{ route('repeat.index') }}" class="btn btn-outline-ap">
                                    <i class="bi bi-arrow-repeat me-1"></i> Order these cans again
                                </a>
                                @php $trackSupport = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I would like an update on order ' . $order->order_number . '.'); @endphp
                                @if($trackSupport)
                                    <a href="{{ $trackSupport }}" target="_blank" rel="noopener" class="btn btn-ap">
                                        <i class="bi bi-whatsapp me-1"></i> Ask about this order
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                @endunless
            </div>
        </div>
    </section>

    <section class="section-sm bg-sky">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-8">
                    <h2 class="h3 mb-2">Need to order water again?</h2>
                    <p class="mb-0">Use the same cans and delivery details as a previous order, then adjust the quantities before placing it.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('repeat.index') }}" class="btn btn-ap">
                        <i class="bi bi-arrow-repeat me-1"></i> Repeat an Order
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
