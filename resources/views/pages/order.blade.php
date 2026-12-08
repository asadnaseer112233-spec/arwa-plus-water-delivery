{{-- Customer order page: select quantities, fill details, and place order --}}
@extends('layouts.app')

@section('title', 'Place an Order')
@section('meta_description', 'Order 5-litre and 19-litre ARWA PLUS drinking water cans online for doorstep delivery in Kohi Goth and Malir, Karachi.')

@php
    $initialQuantities = $products->mapWithKeys(function ($product) use ($prefill) {
        return [$product->id => max(0, (int) old('quantities.' . $product->id, $prefill[$product->id] ?? 0))];
    });
    $initialSubtotal = $products->sum(fn ($product) => $initialQuantities[$product->id] * (float) $product->price);
    $deliveryCharge = (float) ($business['delivery_charge'] ?? 0);
    $initialTotal = $initialSubtotal + $deliveryCharge;
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ Place Order</span>
            </div>
            <div class="row align-items-end g-3">
                <div class="col-lg-8">
                    <span class="eyebrow">Order water</span>
                    <h1>Fresh water in about a minute.</h1>
                    <p>
                        Choose your cans, tell us where to deliver, and pick a payment method.
                        No account is needed — every order gets a unique Order ID for tracking.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('repeat.index') }}" class="btn btn-outline-ap">
                        <i class="bi bi-arrow-repeat me-1"></i> Repeat a previous order
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section-sm">
        <div class="container">
            @if($products->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-droplet"></i>
                    <h2 class="h4">Online ordering is temporarily unavailable</h2>
                    <p class="mb-3">Our products are being updated. Please contact ARWA PLUS and we will help you place an order.</p>
                    <a href="{{ route('contact') }}" class="btn btn-ap">Contact ARWA PLUS</a>
                </div>
            @else
                <div class="order-steps">
                    <span class="order-step active"><span>1</span> Choose water</span>
                    <span class="order-step"><span>2</span> Delivery details</span>
                    <span class="order-step"><span>3</span> Payment</span>
                    <span class="order-step"><span>4</span> Confirmation</span>
                </div>

                <form method="POST" action="{{ route('order.store') }}" data-order-form data-delivery-charge="{{ $deliveryCharge }}">
                    @csrf
                    <input type="hidden" name="client_token" value="{{ old('client_token', $token) }}">

                    <div class="order-layout">
                        <div>
                            <div class="form-card mb-4">
                                <h2 class="form-card-title">
                                    <i class="bi bi-droplet-half"></i> Choose your water cans
                                </h2>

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
                                                       id="qty-{{ $product->id }}"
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
                                    <div class="text-danger small fw-semibold mt-3">
                                        <i class="bi bi-exclamation-circle"></i> {{ $message }}
                                    </div>
                                @enderror

                                <p class="form-text mt-3 mb-0">
                                    <i class="bi bi-info-circle"></i>
                                    Both can sizes can be ordered together. Prices are confirmed again on our server when you submit.
                                </p>
                            </div>

                            <div class="form-card mb-4">
                                <h2 class="form-card-title">
                                    <i class="bi bi-geo-alt"></i> Where should we deliver?
                                </h2>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Full name</label>
                                        <input type="text"
                                               class="form-control @error('name') is-invalid @enderror"
                                               id="name"
                                               name="name"
                                               value="{{ old('name') }}"
                                               minlength="3"
                                               maxlength="120"
                                               autocomplete="name"
                                               placeholder="e.g. Ahmed Khan"
                                               required>
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Mobile number</label>
                                        <input type="tel"
                                               class="form-control @error('phone') is-invalid @enderror"
                                               id="phone"
                                               name="phone"
                                               value="{{ old('phone') }}"
                                               maxlength="20"
                                               autocomplete="tel"
                                               inputmode="tel"
                                               placeholder="03xx xxxxxxx"
                                               required>
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <div class="form-text">Use the number you want to use for order tracking.</div>
                                    </div>

                                    <div class="col-12">
                                        <label for="address" class="form-label">Complete delivery address</label>
                                        <textarea class="form-control @error('address') is-invalid @enderror"
                                                  id="address"
                                                  name="address"
                                                  rows="3"
                                                  minlength="10"
                                                  maxlength="500"
                                                  autocomplete="street-address"
                                                  placeholder="House or shop number, street, landmark, and area"
                                                  required>{{ old('address') }}</textarea>
                                        @error('address')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="area" class="form-label">Area</label>
                                        <input type="text"
                                               class="form-control @error('area') is-invalid @enderror"
                                               id="area"
                                               name="area"
                                               value="{{ old('area') }}"
                                               list="deliveryAreas"
                                               maxlength="120"
                                               placeholder="Start typing your area"
                                               required>
                                        <datalist id="deliveryAreas">
                                            @foreach($areas as $area)
                                                <option value="{{ $area }}"></option>
                                            @endforeach
                                        </datalist>
                                        @error('area')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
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
                                        @error('notes')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="form-card">
                                <h2 class="form-card-title">
                                    <i class="bi bi-credit-card"></i> How would you like to pay?
                                </h2>

                                <div class="payment-options">
                                    <div class="payment-option">
                                        <input type="radio"
                                               id="payment-cash"
                                               name="payment_method"
                                               value="{{ \App\Models\Order::PAYMENT_CASH }}"
                                               {{ old('payment_method', \App\Models\Order::PAYMENT_CASH) === \App\Models\Order::PAYMENT_CASH ? 'checked' : '' }}>
                                        <label for="payment-cash">
                                            <span class="radio-dot"></span>
                                            <span>
                                                <span class="pay-title">Cash on delivery</span>
                                                <span class="pay-note">Pay the rider in cash when your water arrives.</span>
                                            </span>
                                        </label>
                                    </div>

                                    <div class="payment-option">
                                        <input type="radio"
                                               id="payment-monthly"
                                               name="payment_method"
                                               value="{{ \App\Models\Order::PAYMENT_MONTHLY }}"
                                               {{ old('payment_method') === \App\Models\Order::PAYMENT_MONTHLY ? 'checked' : '' }}>
                                        <label for="payment-monthly">
                                            <span class="radio-dot"></span>
                                            <span>
                                                <span class="pay-title">Monthly account</span>
                                                <span class="pay-note">Only for approved monthly customers. We verify your account before accepting the order.</span>
                                            </span>
                                        </label>
                                    </div>

                                    <div class="payment-option">
                                        <input type="radio" id="payment-online" name="payment_method" value="online" disabled>
                                        <label for="payment-online">
                                            <span class="radio-dot"></span>
                                            <span>
                                                <span class="pay-title">Online payment <span class="badge-soft-secondary ms-1">Coming soon</span></span>
                                                <span class="pay-note">Card and digital payments are not enabled yet. Please use cash or a monthly account.</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                @error('payment_method')
                                    <div class="text-danger small fw-semibold mt-3">
                                        <i class="bi bi-exclamation-circle"></i> {{ $message }}
                                    </div>
                                @enderror

                                <div class="info-note mt-4">
                                    <i class="bi bi-shield-lock"></i>
                                    <div>
                                        We never ask for card numbers, PINs, CVV codes, or CNIC details. Cash is paid directly to the rider.
                                        Approved monthly accounts are billed separately.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <aside>
                            <div class="summary-card">
                                <div class="summary-head">
                                    <h3><i class="bi bi-bag-check me-1"></i> Order summary</h3>
                                    <p>Fresh drinking water, delivered to your door.</p>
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
                                        <span class="btn-label">Place Order{{ $initialQuantities->sum() > 0 ? ' · ' . money($initialTotal) : '' }}</span>
                                    </button>
                                    <div class="secure-note">
                                        <i class="bi bi-shield-check"></i>
                                        Your details are only used to deliver this order.
                                    </div>
                                    <div class="secure-note">
                                        <i class="bi bi-geo-alt"></i>
                                        Delivering in {{ $business['delivery_areas'] ?: 'Kohi Goth and Malir' }}
                                    </div>
                                </div>
                            </div>

                            @php $orderHelp = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I need help placing a water order.'); @endphp
                            @if($orderHelp)
                                <div class="text-center mt-3">
                                    <a href="{{ $orderHelp }}" target="_blank" rel="noopener" class="small fw-semibold">
                                        <i class="bi bi-whatsapp"></i> Need help with your order?
                                    </a>
                                </div>
                            @endif
                        </aside>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection
