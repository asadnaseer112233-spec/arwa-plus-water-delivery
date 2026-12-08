{{-- Repeat order page: verify old order, then place it again with changes --}}
@extends('layouts.app')

@section('title', 'Repeat an Order')
@section('meta_description', 'Repeat a previous ARWA PLUS water order. Verify your Order ID and mobile number, then adjust quantities and order again.')

@php
    $areas = collect(explode(',', (string) ($business['delivery_areas'] ?? '')))
        ->map(fn ($area) => trim($area))
        ->filter()
        ->values();

    $previousQuantities = $order
        ? $order->items->pluck('quantity', 'product_id')
        : collect();

    $initialQuantities = $products->mapWithKeys(function ($product) use ($previousQuantities) {
        return [$product->id => max(0, (int) old('quantities.' . $product->id, $previousQuantities[$product->id] ?? 0))];
    });

    $initialSubtotal = $products->sum(fn ($product) => $initialQuantities[$product->id] * (float) $product->price);
    $deliveryCharge = (float) ($business['delivery_charge'] ?? 0);
    $initialTotal = $initialSubtotal + $deliveryCharge;
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ Repeat Order</span>
            </div>
            <span class="eyebrow">Repeat order</span>
            <h1>{{ $order ? 'Your previous order is ready to repeat.' : 'Order the same water again.' }}</h1>
            <p>
                @if($order)
                    We have loaded the details from {{ $order->order_number }}. Adjust the quantities or address if needed,
                    then place your new order.
                @else
                    Verify a previous Order ID and mobile number. We will retrieve the details so you can reorder in a few clicks.
                @endif
            </p>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            @unless($order)
                <div class="track-shell">
                    <div class="track-form-card">
                        <div class="text-center mb-4">
                            <div class="contact-card-icon mx-auto mb-3">
                                <i class="bi bi-arrow-repeat"></i>
                            </div>
                            <h2 class="h4 mb-2">Find your previous order</h2>
                            <p class="mb-0">Enter the Order ID and mobile number from a previous order.</p>
                        </div>

                        <form method="POST" action="{{ route('repeat.lookup') }}" class="row g-3">
                            @csrf
                            <div class="col-md-6">
                                <label for="order_number" class="form-label">Previous Order ID</label>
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
                                <label for="phone" class="form-label">Mobile number</label>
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
                                    <i class="bi bi-search me-1"></i> Find Previous Order
                                </button>
                            </div>
                        </form>

                        <div class="info-note mt-4">
                            <i class="bi bi-shield-lock"></i>
                            <div>
                                The Order ID and mobile number must match before we show or repeat an order.
                                Cancelled orders cannot be repeated.
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="repeat-banner">
                    <div class="d-flex align-items-start gap-3">
                        <div class="repeat-banner-icon"><i class="bi bi-check2-circle"></i></div>
                        <div>
                            <span class="status-kicker">Verified previous order</span>
                            <h2>{{ $order->order_number }}</h2>
                            <p class="mb-0">
                                Placed {{ $order->created_at->format('d M Y') }} · {{ $order->items->sum('quantity') }} cans ·
                                {{ money($order->total) }} · {{ $order->customer_name }}
                            </p>
                        </div>
                    </div>
                    <div class="repeat-banner-items">
                        @foreach($order->items as $item)
                            <span class="area-chip">{{ $item->quantity }} × {{ $item->product_name }}</span>
                        @endforeach
                    </div>
                </div>

                @if($products->isEmpty())
                    <div class="empty-state mt-4">
                        <i class="bi bi-droplet"></i>
                        <h2 class="h4">Products are being updated</h2>
                        <p class="mb-3">Please contact ARWA PLUS to repeat this order.</p>
                        <a href="{{ route('contact') }}" class="btn btn-ap">Contact ARWA PLUS</a>
                    </div>
                @else
                    <div class="order-steps mt-4">
                        <span class="order-step active"><span>1</span> Previous order verified</span>
                        <span class="order-step active"><span>2</span> Adjust your order</span>
                        <span class="order-step"><span>3</span> Place order</span>
                    </div>

                    <form method="POST" action="{{ route('repeat.place') }}" data-order-form data-delivery-charge="{{ $deliveryCharge }}">
                        @csrf
                        <input type="hidden" name="client_token" value="{{ old('client_token', $token) }}">

                        <div class="order-layout">
                            <div>
                                <div class="form-card mb-4">
                                    <h2 class="form-card-title"><i class="bi bi-droplet-half"></i> Adjust quantities</h2>

                                    @foreach($products as $product)
                                        @php $quantity = $initialQuantities[$product->id]; @endphp
                                        <div class="order-item">
                                            <div class="order-item-image">
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                            </div>
                                            <div>
                                                <h4>{{ $product->name }}</h4>
                                                <div class="price">{{ money($product->price) }} per can · {{ $product->size_litres }} litres</div>
                                                <div class="quantity-stepper" role="group" aria-label="Quantity for {{ $product->name }}">
                                                    <button type="button" data-step="down" aria-label="Decrease {{ $product->name }} quantity">
                                                        <i class="bi bi-dash"></i>
                                                    </button>
                                                    <input type="number"
                                                           class="qty-input"
                                                           name="quantities[{{ $product->id }}]"
                                                           value="{{ $quantity }}"
                                                           min="0"
                                                           max="50"
                                                           inputmode="numeric"
                                                           data-price="{{ (float) $product->price }}"
                                                           data-name="{{ $product->name }}"
                                                           aria-label="Quantity of {{ $product->name }}">
                                                    <button type="button" data-step="up" aria-label="Increase {{ $product->name }} quantity">
                                                        <i class="bi bi-plus"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="line-total" data-line-total="{{ $product->id }}">
                                                {{ money($quantity * (float) $product->price) }}
                                            </div>
                                        </div>
                                    @endforeach

                                    @error('quantities')
                                        <div class="text-danger small fw-semibold mt-3">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-card mb-4">
                                    <h2 class="form-card-title"><i class="bi bi-geo-alt"></i> Delivery details</h2>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="name" class="form-label">Full name</label>
                                            <input type="text"
                                                   class="form-control @error('name') is-invalid @enderror"
                                                   id="name"
                                                   name="name"
                                                   value="{{ old('name', $order->customer_name) }}"
                                                   minlength="3"
                                                   maxlength="120"
                                                   required>
                                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label for="phone" class="form-label">Mobile number</label>
                                            <input type="tel"
                                                   class="form-control @error('phone') is-invalid @enderror"
                                                   id="phone"
                                                   name="phone"
                                                   value="{{ old('phone', $order->customer_phone) }}"
                                                   maxlength="20"
                                                   readonly
                                                   required>
                                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            <div class="form-text"><i class="bi bi-lock"></i> Locked to the verified previous order.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="address" class="form-label">Complete delivery address</label>
                                            <textarea class="form-control @error('address') is-invalid @enderror"
                                                      id="address"
                                                      name="address"
                                                      rows="3"
                                                      minlength="10"
                                                      maxlength="500"
                                                      required>{{ old('address', $order->delivery_address) }}</textarea>
                                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label for="area" class="form-label">Area</label>
                                            <input type="text"
                                                   class="form-control @error('area') is-invalid @enderror"
                                                   id="area"
                                                   name="area"
                                                   value="{{ old('area', $order->area) }}"
                                                   list="repeatAreas"
                                                   maxlength="120"
                                                   required>
                                            <datalist id="repeatAreas">
                                                @foreach($areas as $area)
                                                    <option value="{{ $area }}"></option>
                                                @endforeach
                                            </datalist>
                                            @error('area')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label for="notes" class="form-label">Delivery notes <span class="text-muted fw-normal">(optional)</span></label>
                                            <input type="text"
                                                   class="form-control @error('notes') is-invalid @enderror"
                                                   id="notes"
                                                   name="notes"
                                                   value="{{ old('notes') }}"
                                                   maxlength="500"
                                                   placeholder="e.g. Call before arriving">
                                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="form-card">
                                    <h2 class="form-card-title"><i class="bi bi-credit-card"></i> Payment method</h2>
                                    <div class="payment-options">
                                        <div class="payment-option">
                                            <input type="radio" id="repeat-payment-cash" name="payment_method"
                                                   value="{{ \App\Models\Order::PAYMENT_CASH }}"
                                                   {{ old('payment_method', $order->payment_method) === \App\Models\Order::PAYMENT_CASH ? 'checked' : '' }}>
                                            <label for="repeat-payment-cash">
                                                <span class="radio-dot"></span>
                                                <span>
                                                    <span class="pay-title">Cash on delivery</span>
                                                    <span class="pay-note">Pay the rider when your water arrives.</span>
                                                </span>
                                            </label>
                                        </div>
                                        <div class="payment-option">
                                            <input type="radio" id="repeat-payment-monthly" name="payment_method"
                                                   value="{{ \App\Models\Order::PAYMENT_MONTHLY }}"
                                                   {{ old('payment_method', $order->payment_method) === \App\Models\Order::PAYMENT_MONTHLY ? 'checked' : '' }}>
                                            <label for="repeat-payment-monthly">
                                                <span class="radio-dot"></span>
                                                <span>
                                                    <span class="pay-title">Monthly account</span>
                                                    <span class="pay-note">Only available if your monthly account is approved.</span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                    @error('payment_method')
                                        <div class="text-danger small fw-semibold mt-3">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <aside>
                                <div class="summary-card">
                                    <div class="summary-head">
                                        <h3><i class="bi bi-arrow-repeat me-1"></i> Repeat summary</h3>
                                        <p>Based on {{ $order->order_number }}</p>
                                    </div>
                                    <div class="summary-body">
                                        <div id="summaryItems">
                                            @foreach($products as $product)
                                                @if($initialQuantities[$product->id] > 0)
                                                    <div class="summary-line">
                                                        <span>{{ $initialQuantities[$product->id] }} × {{ $product->name }}</span>
                                                        <strong>{{ money($initialQuantities[$product->id] * (float) $product->price) }}</strong>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                        <div class="summary-empty" id="summaryEmpty" style="{{ $initialQuantities->sum() > 0 ? 'display:none' : '' }}">
                                            <i class="bi bi-droplet"></i>
                                            Choose at least one can to see your total.
                                        </div>
                                        <div class="summary-line mt-2">
                                            <span>Subtotal</span>
                                            <strong id="summarySubtotal">{{ money($initialSubtotal) }}</strong>
                                        </div>
                                        <div class="summary-line">
                                            <span>Delivery</span>
                                            <strong id="summaryDelivery">{{ $deliveryCharge > 0 ? money($deliveryCharge) : 'Free' }}</strong>
                                        </div>
                                        <div class="summary-total">
                                            <span>Total to pay</span>
                                            <strong id="summaryTotal">{{ money($initialTotal) }}</strong>
                                        </div>
                                    </div>
                                    <div class="summary-foot">
                                        <button type="submit" class="btn btn-ap btn-lg" id="placeOrderBtn">
                                            <span class="btn-label">Place Repeat Order{{ $initialQuantities->sum() > 0 ? ' · ' . money($initialTotal) : '' }}</span>
                                        </button>
                                        <div class="secure-note">
                                            <i class="bi bi-shield-check"></i>
                                            Prices are confirmed on our server.
                                        </div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </form>

                    <div class="content-card mt-4">
                        <h3 class="h6 text-uppercase text-muted mb-3">Using a different previous order?</h3>
                        <form method="POST" action="{{ route('repeat.lookup') }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-md-5">
                                <label for="other_order_number" class="form-label">Previous Order ID</label>
                                <input type="text" class="form-control" id="other_order_number" name="order_number" maxlength="30" required>
                            </div>
                            <div class="col-md-5">
                                <label for="other_phone" class="form-label">Mobile number</label>
                                <input type="tel" class="form-control" id="other_phone" name="phone" maxlength="20" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-outline-ap w-100">Load</button>
                            </div>
                        </form>
                    </div>
                @endif
            @endunless
        </div>
    </section>
@endsection
