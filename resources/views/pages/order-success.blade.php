{{-- Order success page: shows placed order summary --}}
@extends('layouts.app')

@section('title', 'Order Confirmed')
@section('meta_description', 'Your ARWA PLUS water order has been received. Save your Order ID to track delivery.')

@section('content')
    <section class="section">
        <div class="container">
            <div class="success-shell">
                <div class="success-icon">
                    <i class="bi bi-check-lg"></i>
                </div>

                <span class="eyebrow">Order received</span>
                <h1 class="mb-3">Thank you, {{ explode(' ', trim($order->customer_name))[0] }}!</h1>
                <p class="mx-auto" style="max-width: 580px;">
                    Your water order has been placed successfully. Our team will review it and confirm it for delivery.
                    Save your Order ID below — you will need it to track this order.
                </p>

                <div class="order-id-box">
                    <span class="text-muted small fw-semibold">Order ID</span>
                    <strong>{{ $order->order_number }}</strong>
                    <button type="button" class="copy-btn" data-copy="{{ $order->order_number }}" aria-label="Copy Order ID" title="Copy Order ID">
                        <i class="bi bi-files"></i>
                    </button>
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-2 mb-2">
                    <a href="{{ route('track.index') }}" class="btn btn-ap">
                        <i class="bi bi-geo-alt me-1"></i> Track This Order
                    </a>
                    <a href="{{ route('order.create') }}" class="btn btn-outline-ap">
                        <i class="bi bi-bag-plus me-1"></i> Place Another Order
                    </a>
                    @php $successWa = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I have placed order ' . $order->order_number . '. I would like to confirm it.'); @endphp
                    @if($successWa)
                        <a href="{{ $successWa }}" target="_blank" rel="noopener" class="btn btn-outline-ap">
                            <i class="bi bi-whatsapp me-1"></i> WhatsApp Support
                        </a>
                    @endif
                </div>

                <p class="form-text">
                    To track, enter <strong>{{ $order->order_number }}</strong> and your mobile number
                    <strong>{{ $order->customer_phone }}</strong> on the Track Order page.
                </p>

                <div class="success-card">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h3 class="mb-0"><i class="bi bi-receipt me-1"></i> Order details</h3>
                        <span class="{{ $order->statusBadgeClass() }}">
                            {{ $order->statusLabel() }}
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table order-summary-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td>{{ $item->product_name }}</td>
                                        <td class="text-center">{{ $item->quantity }}</td>
                                        <td class="text-end">{{ money($item->unit_price) }}</td>
                                        <td class="text-end fw-semibold">{{ money($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="order-totals mt-3">
                        <div class="detail-row">
                            <span>Subtotal</span>
                            <strong>{{ money($order->subtotal) }}</strong>
                        </div>
                        <div class="detail-row">
                            <span>Delivery charge</span>
                            <strong>{{ (float) $order->delivery_charge > 0 ? money($order->delivery_charge) : 'Free' }}</strong>
                        </div>
                        <div class="detail-row total-row">
                            <span>Total</span>
                            <strong>{{ money($order->total) }}</strong>
                        </div>
                    </div>

                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <div class="detail-box">
                                <h4>Delivery details</h4>
                                <p>
                                    <strong>{{ $order->customer_name }}</strong><br>
                                    {{ $order->customer_phone }}<br>
                                    {{ $order->delivery_address }}<br>
                                    {{ $order->area }}
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-box">
                                <h4>Payment &amp; timing</h4>
                                <p>
                                    <strong>{{ $order->paymentMethodLabel() }}</strong><br>
                                    Placed {{ $order->created_at->format('d M Y, h:i A') }}<br>
                                    Status: {{ $order->statusLabel() }}
                                    @if($order->notes)
                                        <br>Note: {{ $order->notes }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="content-card mt-4 text-start">
                    <h3 class="h6 text-uppercase text-muted mb-3">What happens next?</h3>
                    <div class="process-list compact">
                        <div class="process-item">
                            <div class="process-number"><i class="bi bi-check2"></i></div>
                            <div>
                                <h4>We review your order</h4>
                                <p>Our team checks the items and your delivery area.</p>
                            </div>
                        </div>
                        <div class="process-item">
                            <div class="process-number"><i class="bi bi-telephone"></i></div>
                            <div>
                                <h4>We confirm the delivery</h4>
                                <p>We may contact you on {{ $order->customer_phone }} if anything needs confirming.</p>
                            </div>
                        </div>
                        <div class="process-item">
                            <div class="process-number"><i class="bi bi-truck"></i></div>
                            <div>
                                <h4>Your water is delivered</h4>
                                <p>You can check the live status any time using your Order ID and mobile number.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="{{ route('home') }}" class="small fw-semibold">
                        <i class="bi bi-arrow-left"></i> Back to home
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
