{{-- Admin orders list with filters and status counts --}}
@extends('layouts.admin')

@section('title', 'Orders')

@php
    $currentStatus = $filters['status'] ?? null;
    $statusTotal = array_sum($statusCounts);
    $baseFilters = array_filter([
        'search' => $filters['search'] ?? null,
        'payment_method' => $filters['payment_method'] ?? null,
        'date_from' => $filters['date_from'] ?? null,
        'date_to' => $filters['date_to'] ?? null,
    ], fn ($value) => $value !== null && $value !== '');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Orders</span>
            </div>
            <h1>Orders</h1>
            <p>Confirm orders, update delivery status, record payments and review order history.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.reports.export', array_merge($baseFilters, ['type' => 'sales', 'date_from' => $filters['date_from'] ?? null, 'date_to' => $filters['date_to'] ?? null])) }}"
               class="btn btn-outline-admin">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <a href="{{ route('order.create') }}" target="_blank" rel="noopener" class="btn btn-admin">
                <i class="bi bi-plus-lg me-1"></i> New order
            </a>
        </div>
    </div>

    <div class="status-tabs">
        <a href="{{ route('admin.orders.index', $baseFilters) }}" class="status-tab {{ $currentStatus === null ? 'active' : '' }}">
            All <span class="count">{{ $statusTotal }}</span>
        </a>
        @foreach(\App\Models\Order::statusLabels() as $status => $label)
            <a href="{{ route('admin.orders.index', array_merge($baseFilters, ['status' => $status])) }}"
               class="status-tab {{ $currentStatus === $status ? 'active' : '' }}">
                {{ $label }} <span class="count">{{ (int) ($statusCounts[$status] ?? 0) }}</span>
            </a>
        @endforeach
    </div>

    <div class="filter-bar">
        <form method="GET" action="{{ route('admin.orders.index') }}">
            <div class="filter-field wide">
                <label for="search">Search</label>
                <input type="search" class="form-control form-control-sm" id="search" name="search"
                       value="{{ $filters['search'] ?? '' }}" placeholder="Order ID, customer name or mobile">
            </div>

            <div class="filter-field">
                <label for="statusFilter">Status</label>
                <select class="form-select form-select-sm" id="statusFilter" name="status">
                    <option value="">All statuses</option>
                    @foreach(\App\Models\Order::statusLabels() as $status => $label)
                        <option value="{{ $status }}" @selected($currentStatus === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="paymentFilter">Payment</label>
                <select class="form-select form-select-sm" id="paymentFilter" name="payment_method">
                    <option value="">All methods</option>
                    @foreach(\App\Models\Order::paymentMethodLabels() as $method => $label)
                        <option value="{{ $method }}" @selected(($filters['payment_method'] ?? '') === $method)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="date_from">From</label>
                <input type="date" class="form-control form-control-sm" id="date_from" name="date_from"
                       value="{{ $filters['date_from'] ?? '' }}">
            </div>

            <div class="filter-field">
                <label for="date_to">To</label>
                <input type="date" class="form-control form-control-sm" id="date_to" name="date_to"
                       value="{{ $filters['date_to'] ?? '' }}">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-sm btn-admin"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-soft">Clear</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-receipt"></i> Order list</h2>
                <p class="panel-subtitle">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }} found.</p>
            </div>
            <span class="badge badge-soft-secondary">Newest first</span>
        </div>

        @if($orders->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-inbox"></i>
                <h3>No matching orders</h3>
                <p>Try clearing the filters or wait for the next customer order.</p>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-admin mt-2">Clear filters</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Area</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Quick action</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->order_number }}</a>
                                    <span class="cell-sub">{{ $order->created_at->format('d M Y, h:i A') }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $order->customer_name }}</span>
                                    <span class="cell-sub">{{ $order->customer_phone }}</span>
                                </td>
                                <td class="cell-muted">{{ $order->area }}</td>
                                <td class="cell-muted">
                                    {{ $order->items->sum('quantity') }} cans
                                    <span class="cell-sub">{{ $order->items->count() }} product {{ \Illuminate\Support\Str::plural('line', $order->items->count()) }}</span>
                                </td>
                                <td class="cell-strong">
                                    {{ money($order->total) }}
                                    @if($order->is_monthly_order)
                                        <span class="cell-sub">Invoice {{ $order->invoice?->invoice_number ?? 'pending' }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-soft-secondary">{{ $order->paymentMethodLabel() }}</span>
                                    <span class="cell-sub">
                                        <span class="badge {{ $order->paymentStatusBadgeClass() }}">{{ $order->paymentStatusLabel() }}</span>
                                    </span>
                                </td>
                                <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                                <td style="min-width: 180px;">
                                    @include('admin.orders.partials.quick-dispatch', ['order' => $order])
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-admin" title="View order">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if(! $order->monthly_invoice_id && ! in_array($order->status, [\App\Models\Order::STATUS_DELIVERED, \App\Models\Order::STATUS_CANCELLED], true) && $order->paidTotal() <= 0)
                                            <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-sm btn-soft" title="Edit order">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="pagination-info">Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span>
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
