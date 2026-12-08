@extends('layouts.admin')

@section('title', 'Edit '.$order->order_number)

@php
    $originalPrices = $order->items->pluck('unit_price', 'product_id');
    $initialSubtotal = 0;
    $initialLines = $products->map(function ($product) use ($order, $quantities, $originalPrices, &$initialSubtotal) {
        $quantity = max(0, (int) old('quantities.'.$product->id, $quantities[$product->id] ?? 0));
        $price = (float) ($originalPrices[$product->id] ?? $product->price);
        $lineTotal = $quantity * $price;
        $initialSubtotal += $lineTotal;

        return [
            'product' => $product,
            'quantity' => $quantity,
            'price' => $price,
            'line_total' => $lineTotal,
        ];
    });

    $initialDelivery = (float) old('delivery_charge', $order->delivery_charge);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.orders.index') }}">Orders</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                <i class="bi bi-chevron-right"></i> <span>Edit</span>
            </div>
            <h1>Edit order</h1>
            <p>Adjust customer details, quantities or the delivery charge before this order is dispatched.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Cancel and go back
            </a>
        </div>
    </div>

    <div class="info-note mb-3">
        <i class="bi bi-info-circle"></i>
        <div>
            Existing product lines keep their original unit price of the order. Newly added products use the current website price.
            This order cannot be edited after it is delivered, cancelled, invoiced, or has a payment recorded.
        </div>
    </div>

    <form method="POST" action="{{ route('admin.orders.update', $order) }}" data-order-edit>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-person"></i> Customer &amp; delivery details</h2>
                            <p class="panel-subtitle">These details appear on tracking and delivery sheets.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="customer_name" class="form-label">Full name</label>
                                <input type="text" class="form-control @error('customer_name') is-invalid @enderror"
                                       id="customer_name" name="customer_name"
                                       value="{{ old('customer_name', $order->customer_name) }}"
                                       minlength="3" maxlength="120" required>
                                @error('customer_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="customer_phone" class="form-label">Mobile number</label>
                                <input type="tel" class="form-control @error('customer_phone') is-invalid @enderror"
                                       id="customer_phone" name="customer_phone"
                                       value="{{ old('customer_phone', $order->customer_phone) }}"
                                       maxlength="20" inputmode="tel" placeholder="03xx xxxxxxx" required>
                                @error('customer_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Changing the number links the order to the matching customer profile.</div>
                            </div>

                            <div class="col-12">
                                <label for="delivery_address" class="form-label">Complete delivery address</label>
                                <textarea class="form-control @error('delivery_address') is-invalid @enderror"
                                          id="delivery_address" name="delivery_address" rows="3"
                                          minlength="10" maxlength="500" required>{{ old('delivery_address', $order->delivery_address) }}</textarea>
                                @error('delivery_address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="area" class="form-label">Area</label>
                                <input type="text" class="form-control @error('area') is-invalid @enderror"
                                       id="area" name="area" value="{{ old('area', $order->area) }}"
                                       maxlength="120" required>
                                @error('area')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="payment_method" class="form-label">Payment method</label>
                                <select class="form-select @error('payment_method') is-invalid @enderror"
                                        id="payment_method" name="payment_method" required>
                                    <option value="{{ \App\Models\Order::PAYMENT_CASH }}"
                                        @selected(old('payment_method', $order->payment_method) === \App\Models\Order::PAYMENT_CASH)>
                                        Cash on delivery
                                    </option>
                                    <option value="{{ \App\Models\Order::PAYMENT_MONTHLY }}"
                                        @selected(old('payment_method', $order->payment_method) === \App\Models\Order::PAYMENT_MONTHLY)>
                                        Monthly account
                                    </option>
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Monthly accounts are only accepted for approved monthly customers.</div>
                            </div>

                            <div class="col-12">
                                <label for="admin_notes" class="form-label">Internal admin note <span class="text-muted fw-normal">(optional)</span></label>
                                <textarea class="form-control @error('admin_notes') is-invalid @enderror"
                                          id="admin_notes" name="admin_notes" rows="2" maxlength="1000"
                                          placeholder="Visible to administrators only">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                                @error('admin_notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-droplet-half"></i> Products &amp; quantities</h2>
                            <p class="panel-subtitle">Set a quantity of zero to remove a product line.</p>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-admin align-middle">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Unit price used</th>
                                    <th style="width: 140px;">Quantity</th>
                                    <th class="text-end">Line total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($initialLines as $line)
                                    @php $product = $line['product']; @endphp
                                    <tr>
                                        <td>
                                            <div class="customer-cell">
                                                <span class="table-product-thumb">
                                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                                </span>
                                                <div>
                                                    <span class="cell-main">{{ $product->name }}</span>
                                                    <span class="cell-sub">{{ $product->size_litres }} litre can · website price {{ money($product->price) }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="cell-strong">{{ money($line['price']) }}</span>
                                            @if($originalPrices->has($product->id))
                                                <span class="cell-sub">Original order price</span>
                                            @else
                                                <span class="cell-sub">Current website price</span>
                                            @endif
                                        </td>
                                        <td>
                                            <input type="number"
                                                   class="form-control form-control-sm @error('quantities.'.$product->id) is-invalid @enderror"
                                                   name="quantities[{{ $product->id }}]"
                                                   id="qty-{{ $product->id }}"
                                                   value="{{ $line['quantity'] }}"
                                                   min="0" max="100" step="1" inputmode="numeric"
                                                   data-price="{{ $line['price'] }}"
                                                   data-product-id="{{ $product->id }}"
                                                   aria-label="Quantity for {{ $product->name }}">
                                            @error('quantities.'.$product->id)
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td class="text-end cell-strong" data-edit-line="{{ $product->id }}">
                                            {{ money($line['line_total']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @error('quantities')
                        <div class="panel-body pt-0">
                            <div class="alert alert-danger mb-0">{{ $message }}</div>
                        </div>
                    @enderror
                </div>
            </div>

            <div class="col-xl-4">
                <div class="panel" style="position: sticky; top: 86px;">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-calculator"></i> Updated total</h2>
                            <p class="panel-subtitle">Recalculated live as you edit quantities.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="mb-3">
                            <label for="delivery_charge" class="form-label">Delivery charge (PKR)</label>
                            <input type="number" class="form-control @error('delivery_charge') is-invalid @enderror"
                                   id="delivery_charge" name="delivery_charge"
                                   value="{{ $initialDelivery }}" min="0" max="10000" step="0.01" required>
                            @error('delivery_charge')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Set to 0 for free delivery.</div>
                        </div>

                        <div class="info-row">
                            <span>Subtotal</span>
                            <strong data-edit-subtotal>{{ money($initialSubtotal) }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Delivery</span>
                            <strong data-edit-delivery>{{ $initialDelivery > 0 ? money($initialDelivery) : 'Free' }}</strong>
                        </div>
                        <div class="info-row total-row">
                            <span>Order total</span>
                            <strong data-edit-total>{{ money($initialSubtotal + $initialDelivery) }}</strong>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-admin w-100">
                                <i class="bi bi-check2 me-1"></i> Save order changes
                            </button>
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-soft w-100">Discard changes</a>
                        </div>

                        <div class="info-note mt-3">
                            <i class="bi bi-shield-lock"></i>
                            <div>Prices, quantities and totals are validated again on the server before saving.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
