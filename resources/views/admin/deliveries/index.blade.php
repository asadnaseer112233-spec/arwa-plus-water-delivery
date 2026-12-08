@extends('layouts.admin')

@section('title', 'Deliveries')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Deliveries</span>
            </div>
            <h1>Delivery board</h1>
            <p>Assign riders to confirmed orders and mark deliveries as completed.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.dispatch-history.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-clock-history me-1"></i> Dispatch history
            </a>
            <a href="{{ route('admin.deliveries.personnel') }}" class="btn btn-outline-admin">
                <i class="bi bi-person-badge me-1"></i> Manage riders
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'confirmed']) }}" class="btn btn-admin">
                <i class="bi bi-receipt me-1"></i> Confirmed orders
            </a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-check2-circle"></i></span>
            <div class="stat-body">
                <span class="stat-label">Confirmed Orders</span>
                <span class="stat-value">{{ number_format($stats['confirmed']) }}</span>
                <span class="stat-note">Waiting to be dispatched</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon aqua"><i class="bi bi-truck"></i></span>
            <div class="stat-body">
                <span class="stat-label">Out for Delivery</span>
                <span class="stat-value">{{ number_format($stats['out_for_delivery']) }}</span>
                <span class="stat-note">Currently with a rider</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-person-dash"></i></span>
            <div class="stat-body">
                <span class="stat-label">Unassigned</span>
                <span class="stat-value">{{ number_format($stats['unassigned']) }}</span>
                <span class="stat-note">Needs a rider</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-check2-all"></i></span>
            <div class="stat-body">
                <span class="stat-label">Delivered Today</span>
                <span class="stat-value">{{ number_format($stats['delivered_today']) }}</span>
                <span class="stat-note">Completed since midnight</span>
            </div>
        </div>
    </div>

    @if($personnel->isEmpty())
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <i class="bi bi-person-badge me-1"></i>
                No active delivery riders are available. Add a rider before assigning deliveries.
            </div>
            <a href="{{ route('admin.deliveries.personnel') }}" class="btn btn-sm btn-outline-admin">Add a rider</a>
        </div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-truck"></i> Awaiting dispatch</h2>
                <p class="panel-subtitle">{{ $awaiting->count() }} confirmed or out-for-delivery {{ \Illuminate\Support\Str::plural('order', $awaiting->count()) }}.</p>
            </div>
            <span class="badge badge-soft-warning">{{ $stats['unassigned'] }} unassigned</span>
        </div>

        @if($awaiting->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-check2-all"></i>
                <h3>Delivery queue is clear</h3>
                <p>Confirm pending orders from the Orders page to prepare them for delivery.</p>
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-admin mt-2">Review pending orders</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer &amp; address</th>
                            <th>Total</th>
                            <th>Rider</th>
                            <th>Status</th>
                            <th class="text-end" style="min-width: 300px;">Quick dispatch</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($awaiting as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->order_number }}</a>
                                    <span class="cell-sub">{{ $order->created_at->format('d M, h:i A') }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $order->customer_name }}</span>
                                    <span class="cell-sub">{{ $order->customer_phone }}</span>
                                    <span class="cell-sub">{{ $order->area }} · {{ \Illuminate\Support\Str::limit($order->delivery_address, 55) }}</span>
                                </td>
                                <td>
                                    <span class="cell-strong">{{ money($order->total) }}</span>
                                    <span class="cell-sub">{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</span>
                                </td>
                                <td>
                                    @if($order->assignment)
                                        <span class="cell-main">{{ $order->assignment->personnel?->name ?? 'Removed rider' }}</span>
                                        <span class="cell-sub">{{ $order->assignment->personnel?->phone }}</span>
                                    @else
                                        <span class="badge badge-soft-warning">Unassigned</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                                <td>
                                    <div class="d-flex flex-column gap-2">
                                        @include('admin.orders.partials.quick-dispatch', ['order' => $order, 'riders' => $personnel])

                                        <form method="POST" action="{{ route('admin.deliveries.status', $order) }}" class="d-flex gap-1 align-items-center">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="form-select form-select-sm" required aria-label="Update status for {{ $order->order_number }}">
                                                <option value="{{ \App\Models\Order::STATUS_OUT_FOR_DELIVERY }}"
                                                    @selected($order->status === \App\Models\Order::STATUS_OUT_FOR_DELIVERY)>Out for delivery</option>
                                                <option value="{{ \App\Models\Order::STATUS_DELIVERED }}">Delivered</option>
                                            </select>
                                            @if($order->payment_method === \App\Models\Order::PAYMENT_CASH)
                                                <label class="form-check form-check-inline m-0 text-nowrap" title="Record remaining cash when delivered">
                                                    <input class="form-check-input" type="checkbox" name="mark_paid" value="1"
                                                           @checked($order->payment_status === 'paid' || $order->balanceDue() <= 0)>
                                                    <span class="form-check-label" style="font-size:.68rem;">Paid</span>
                                                </label>
                                            @endif
                                            <button type="submit" class="btn btn-sm btn-admin text-nowrap">Save</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-check2-all"></i> Delivered today</h2>
                <p class="panel-subtitle">Up to 30 deliveries completed today.</p>
            </div>
            <span class="badge badge-soft-success">{{ $stats['delivered_today'] }} completed</span>
        </div>

        @if($deliveredToday->isEmpty())
            <div class="empty-admin py-4">
                <i class="bi bi-truck"></i>
                <h3>No deliveries completed yet</h3>
                <p>Completed deliveries will appear here during the day.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Rider</th>
                            <th>Payment</th>
                            <th>Delivered at</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($deliveredToday as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->order_number }}</a>
                                    <span class="cell-sub">{{ $order->area }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $order->customer_name }}</span>
                                    <span class="cell-sub">{{ $order->customer_phone }}</span>
                                </td>
                                <td class="cell-muted">{{ $order->assignment?->personnel?->name ?? 'Unassigned' }}</td>
                                <td>
                                    <span class="badge {{ $order->paymentStatusBadgeClass() }}">{{ $order->paymentStatusLabel() }}</span>
                                    <span class="cell-sub">{{ $order->paymentMethodLabel() }}</span>
                                </td>
                                <td class="cell-muted">{{ $order->delivered_at?->format('h:i A') ?? '—' }}</td>
                                <td class="text-end cell-strong">{{ money($order->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
