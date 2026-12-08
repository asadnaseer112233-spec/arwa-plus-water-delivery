{{-- Admin order detail page: items, customer, status, payment, delivery --}}
@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)

@php
    $canEdit = ! $order->monthly_invoice_id
        && ! in_array($order->status, [\App\Models\Order::STATUS_DELIVERED, \App\Models\Order::STATUS_CANCELLED], true)
        && $order->payments->isEmpty();

    $canRecordPayment = ! $order->monthly_invoice_id
        && $order->payment_method === \App\Models\Order::PAYMENT_CASH
        && ! $order->isCancelled()
        && $order->balanceDue() > 0;

    $canCancel = ! $order->monthly_invoice_id && ! $order->isCancelled();
    $canAssign = in_array($order->status, [\App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_OUT_FOR_DELIVERY], true);

    $allowedStatuses = match ($order->status) {
        \App\Models\Order::STATUS_PENDING => [\App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_OUT_FOR_DELIVERY, \App\Models\Order::STATUS_DELIVERED],
        \App\Models\Order::STATUS_CONFIRMED => [\App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_OUT_FOR_DELIVERY, \App\Models\Order::STATUS_DELIVERED],
        \App\Models\Order::STATUS_OUT_FOR_DELIVERY => [\App\Models\Order::STATUS_OUT_FOR_DELIVERY, \App\Models\Order::STATUS_DELIVERED],
        default => [],
    };

    $paidTotal = (float) $order->payments->sum('amount');
    $customerChat = whatsapp_link($order->customer_phone, 'Assalam-o-Alaikum '.$order->customer_name.', this is '.($navBusiness['name'] ?? 'ARWA PLUS').' regarding your water order '.$order->order_number.'.');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.orders.index') }}">Orders</a> <i class="bi bi-chevron-right"></i>
                <span>{{ $order->order_number }}</span>
            </div>
            <h1 class="d-flex align-items-center gap-2 flex-wrap">
                {{ $order->order_number }}
                <span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
            </h1>
            <p>Placed {{ $order->created_at->format('d M Y') }} at {{ $order->created_at->format('h:i A') }} · {{ $order->created_at->diffForHumans() }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Back to orders
            </a>
            @if($canEdit)
                <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-admin">
                    <i class="bi bi-pencil me-1"></i> Edit order
                </a>
            @endif
        </div>
    </div>

    @if($order->isCancelled())
        <div class="alert alert-danger">
            <i class="bi bi-x-octagon me-1"></i>
            This order was cancelled on {{ $order->cancelled_at?->format('d M Y, h:i A') ?? 'an earlier date' }}.
            It is kept for records and cannot be moved back into delivery.
        </div>
    @endif

    @if($order->monthly_invoice_id && $order->invoice)
        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <i class="bi bi-file-earmark-text me-1"></i>
                This order is included in invoice <strong>{{ $order->invoice->invoice_number }}</strong>
                ({{ $order->invoice->statusLabel() }}).
            </div>
            <a href="{{ route('admin.billing.invoice', $order->invoice) }}" class="btn btn-sm btn-outline-admin">View invoice</a>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-droplet-half"></i> Order items</h2>
                        <p class="panel-subtitle">{{ $order->items->sum('quantity') }} cans across {{ $order->items->count() }} product {{ \Illuminate\Support\Str::plural('line', $order->items->count()) }}.</p>
                    </div>
                    <span class="badge badge-soft-secondary">{{ $order->paymentMethodLabel() }}</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-admin">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit price</th>
                                <th>Quantity</th>
                                <th class="text-end">Line total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <span class="cell-main">{{ $item->product_name }}</span>
                                        <span class="cell-sub">{{ $item->product?->size_litres ? $item->product->size_litres.' litre can' : 'Water can' }}</span>
                                    </td>
                                    <td class="cell-muted">{{ money($item->unit_price) }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="text-end cell-strong">{{ money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="info-note">
                                <i class="bi bi-shield-check"></i>
                                <div>
                                    Unit prices are locked to the price at the time this order was placed.
                                    Changing product prices later does not change this order.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="info-row">
                                <span>Subtotal</span>
                                <strong>{{ money($order->subtotal) }}</strong>
                            </div>
                            <div class="info-row">
                                <span>Delivery</span>
                                <strong>{{ (float) $order->delivery_charge > 0 ? money($order->delivery_charge) : 'Free' }}</strong>
                            </div>
                            <div class="info-row total-row">
                                <span>Order total</span>
                                <strong>{{ money($order->total) }}</strong>
                            </div>
                            @if($order->payment_method !== \App\Models\Order::PAYMENT_MONTHLY)
                                <div class="info-row">
                                    <span>Paid</span>
                                    <strong>{{ money($paidTotal) }}</strong>
                                </div>
                                <div class="info-row">
                                    <span>Balance due</span>
                                    <strong>{{ money($order->balanceDue()) }}</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-clock-history"></i> Status history</h2>
                        <p class="panel-subtitle">Every change is recorded with the admin who made it.</p>
                    </div>
                </div>
                <div class="panel-body">
                    @if($order->statusHistories->isEmpty())
                        <div class="empty-admin py-4">
                            <i class="bi bi-clock"></i>
                            <h3>No history yet</h3>
                            <p>Status changes will be recorded here.</p>
                        </div>
                    @else
                        <div class="status-history">
                            @foreach($order->statusHistories as $history)
                                <div class="status-history-item">
                                    <div class="history-title">
                                        <span class="badge {{ (new \App\Models\Order(['status' => $history->status]))->statusBadgeClass() }}">
                                            {{ $history->statusLabel() }}
                                        </span>
                                        <span class="history-time">{{ $history->created_at->format('d M Y, h:i A') }}</span>
                                    </div>
                                    @if($history->note)
                                        <p>{{ $history->note }}</p>
                                    @endif
                                    @if($history->changed_by)
                                        <p><i class="bi bi-person me-1"></i>{{ $history->changed_by }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-cash-coin"></i> Payments</h2>
                        <p class="panel-subtitle">Cash received against this order.</p>
                    </div>
                    <span class="badge {{ $order->paymentStatusBadgeClass() }}">{{ $order->paymentStatusLabel() }}</span>
                </div>

                @if($order->payments->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-wallet2"></i>
                        <h3>No payments recorded</h3>
                        <p>
                            @if($order->payment_method === \App\Models\Order::PAYMENT_MONTHLY)
                                Monthly orders are paid through a monthly invoice.
                            @else
                                Record a payment when cash is collected.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Received by</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->payments as $payment)
                                    <tr>
                                        <td>
                                            <span class="cell-main">{{ $payment->paid_at->format('d M Y') }}</span>
                                            <span class="cell-sub">{{ $payment->created_at->format('h:i A') }}</span>
                                        </td>
                                        <td class="cell-muted">{{ \App\Models\Payment::methodLabels()[$payment->method] ?? $payment->method }}</td>
                                        <td class="cell-muted">{{ $payment->reference ?: '—' }}</td>
                                        <td class="cell-muted">{{ $payment->received_by ?: '—' }}</td>
                                        <td class="text-end cell-strong">{{ money($payment->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if($order->notes || $order->admin_notes)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-journal-text"></i> Notes</h2>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="detail-grid">
                            <div class="detail-box-admin">
                                <h4>Customer note</h4>
                                <p>{{ $order->notes ?: 'No note provided by the customer.' }}</p>
                            </div>
                            <div class="detail-box-admin">
                                <h4>Internal admin note</h4>
                                <p>{{ $order->admin_notes ?: 'No internal note has been added.' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-send-check"></i> Quick dispatch</h2>
                        <p class="panel-subtitle">Confirm this order and hand it to a rider in one step.</p>
                    </div>
                </div>
                <div class="panel-body">
                    @if($order->assignment)
                        <div class="info-row">
                            <span>Current rider</span>
                            <strong>{{ $order->assignment->personnel?->name ?? 'Removed rider' }}</strong>
                        </div>
                    @endif
                    @include('admin.orders.partials.quick-dispatch', ['order' => $order, 'riders' => $personnel, 'compact' => false])
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-person"></i> Customer &amp; delivery</h2>
                    </div>
                    @if($order->customer)
                        <a href="{{ route('admin.customers.show', $order->customer) }}" class="btn btn-sm btn-soft">Profile</a>
                    @endif
                </div>
                <div class="panel-body">
                    <div class="info-row">
                        <span>Name</span>
                        <strong>{{ $order->customer_name }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Mobile</span>
                        <strong>{{ $order->customer_phone }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Area</span>
                        <strong>{{ $order->area }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Account</span>
                        <strong>{{ $order->customer?->isMonthlyApproved() ? 'Monthly account' : 'Regular customer' }}</strong>
                    </div>

                    <div class="detail-box-admin mt-3">
                        <h4>Delivery address</h4>
                        <p>{{ $order->delivery_address }}</p>
                    </div>

                    @if($customerChat)
                        <a href="{{ $customerChat }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-admin w-100 mt-3">
                            <i class="bi bi-whatsapp me-1"></i> Message customer on WhatsApp
                        </a>
                    @endif
                </div>
            </div>

            <details class="my-3">
                <summary class="btn btn-soft w-100"><i class="bi bi-sliders me-1"></i> More order options</summary>

                <div class="panel mt-3">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-arrow-repeat"></i> Update status</h2>
                    </div>
                    <span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                </div>
                <div class="panel-body">
                    @if(! empty($allowedStatuses))
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="status" class="form-label">Move order to</label>
                                <select class="form-select" id="status" name="status" required>
                                    @foreach($allowedStatuses as $status)
                                        <option value="{{ $status }}" @selected($order->status === $status)>
                                            {{ \App\Models\Order::statusLabels()[$status] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if($order->payment_method === \App\Models\Order::PAYMENT_CASH)
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="mark_paid" id="mark_paid" value="1"
                                           @checked($order->payment_status === 'paid' || $order->balanceDue() <= 0)>
                                    <label class="form-check-label" for="mark_paid">
                                        Record the remaining cash payment when delivered
                                    </label>
                                </div>
                            @else
                                <div class="info-note mb-3">
                                    <i class="bi bi-file-earmark-text"></i>
                                    <div>Monthly orders are billed through the monthly invoice instead of cash collection.</div>
                                </div>
                            @endif

                            <button type="submit" class="btn btn-admin w-100">
                                <i class="bi bi-check2-circle me-1"></i> Save status
                            </button>
                        </form>
                    @else
                        <div class="info-note">
                            <i class="bi bi-lock"></i>
                            <div>
                                @if($order->isCancelled())
                                    Cancelled orders cannot be reopened.
                                @else
                                    This order is already delivered. No further status changes are needed.
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-truck"></i> Delivery rider</h2>
                    </div>
                    @if($order->assignment)
                        <span class="badge badge-soft-success">Assigned</span>
                    @else
                        <span class="badge badge-soft-warning">Unassigned</span>
                    @endif
                </div>
                <div class="panel-body">
                    @if($order->assignment)
                        <div class="info-row">
                            <span>Rider</span>
                            <strong>{{ $order->assignment->personnel?->name ?? 'Removed rider' }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Phone</span>
                            <strong>{{ $order->assignment->personnel?->phone ?? '—' }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Assigned</span>
                            <strong>{{ $order->assignment->assigned_at?->format('d M, h:i A') ?? '—' }}</strong>
                        </div>
                        @if($order->assignment->delivered_at)
                            <div class="info-row">
                                <span>Delivered</span>
                                <strong>{{ $order->assignment->delivered_at->format('d M, h:i A') }}</strong>
                            </div>
                        @endif
                    @endif

                    @if($canAssign)
                        <form method="POST" action="{{ route('admin.orders.assign', $order) }}" class="mt-3">
                            @csrf
                            <label for="delivery_personnel_id" class="form-label">
                                {{ $order->assignment ? 'Reassign to another rider' : 'Assign a rider' }}
                            </label>
                            <select class="form-select mb-2" id="delivery_personnel_id" name="delivery_personnel_id" required>
                                <option value="">Select a rider…</option>
                                @foreach($personnel as $rider)
                                    <option value="{{ $rider->id }}" @selected($order->assignment?->delivery_personnel_id === $rider->id)>
                                        {{ $rider->name }} · {{ $rider->area ?: 'All areas' }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-outline-admin w-100">
                                <i class="bi bi-person-check me-1"></i> Assign rider
                            </button>
                            @if($personnel->isEmpty())
                                <div class="form-text">
                                    No active riders yet. <a href="{{ route('admin.deliveries.personnel') }}">Add a rider first</a>.
                                </div>
                            @endif
                        </form>
                    @elseif(! $order->assignment)
                        <div class="info-note mt-3">
                            <i class="bi bi-info-circle"></i>
                            <div>Confirm the order before assigning a delivery rider.</div>
                        </div>
                    @endif
                </div>
            </div>

            </details>

            @if($canRecordPayment)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-wallet2"></i> Record payment</h2>
                        </div>
                        <span class="badge badge-soft-warning">{{ money($order->balanceDue()) }} due</span>
                    </div>
                    <div class="panel-body">
                        <form method="POST" action="{{ route('admin.orders.payment', $order) }}">
                            @csrf
                            <div class="mb-2">
                                <label for="amount" class="form-label">Amount (PKR)</label>
                                <input type="number" class="form-control" id="amount" name="amount"
                                       min="1" max="{{ $order->balanceDue() }}" step="0.01"
                                       value="{{ old('amount', $order->balanceDue()) }}" required>
                            </div>
                            <div class="mb-2">
                                <label for="method" class="form-label">Payment method</label>
                                <select class="form-select" id="method" name="method" required>
                                    @foreach(\App\Models\Payment::methodLabels() as $value => $label)
                                        <option value="{{ $value }}" @selected($value === 'cash')>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="paid_at" class="form-label">Payment date</label>
                                <input type="date" class="form-control" id="paid_at" name="paid_at"
                                       value="{{ old('paid_at', now()->toDateString()) }}" required>
                            </div>
                            <div class="mb-2">
                                <label for="reference" class="form-label">Reference <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text" class="form-control" id="reference" name="reference"
                                       maxlength="100" value="{{ old('reference') }}" placeholder="Receipt or transfer number">
                            </div>
                            <div class="mb-3">
                                <label for="payment_notes" class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text" class="form-control" id="payment_notes" name="notes"
                                       maxlength="500" value="{{ old('notes') }}">
                            </div>
                            <button type="submit" class="btn btn-admin w-100">
                                <i class="bi bi-cash-coin me-1"></i> Save payment
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @if($canCancel)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title text-danger"><i class="bi bi-x-octagon"></i> Cancel order</h2>
                        </div>
                    </div>
                    <div class="panel-body">
                        @if($paidTotal > 0)
                            <div class="info-note warning mb-3">
                                <i class="bi bi-exclamation-triangle"></i>
                                <div>A payment of {{ money($paidTotal) }} was already recorded. Cancelling will not refund it automatically.</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}"
                              data-confirm="Cancel order {{ $order->order_number }}? This cannot be undone.">
                            @csrf
                            <label for="reason" class="form-label">Cancellation reason <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea class="form-control mb-2" id="reason" name="reason" rows="2" maxlength="500"
                                      placeholder="Why is this order being cancelled?"></textarea>
                            <button type="submit" class="btn btn-danger-soft w-100">
                                <i class="bi bi-x-lg me-1"></i> Cancel this order
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
