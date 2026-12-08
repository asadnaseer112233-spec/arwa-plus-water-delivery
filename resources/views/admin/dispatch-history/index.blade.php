@extends('layouts.admin')

@section('title', 'Dispatch History')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <span>Dispatch History</span>
            </div>
            <h1>Dispatch history</h1>
            <p>A permanent record of every order handed to a rider. Filter by rider, customer, order number or date.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-truck me-1"></i> Delivery board
            </a>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-admin">
                <i class="bi bi-receipt me-1"></i> All orders
            </a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon aqua"><i class="bi bi-send-check"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Dispatches</span>
                <span class="stat-value">{{ number_format($stats['total']) }}</span>
                <span class="stat-note">Every rider handover recorded</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-lightning-charge"></i></span>
            <div class="stat-body">
                <span class="stat-label">Dispatched Today</span>
                <span class="stat-value">{{ number_format($stats['today']) }}</span>
                <span class="stat-note">Since midnight</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-receipt"></i></span>
            <div class="stat-body">
                <span class="stat-label">Unique Orders</span>
                <span class="stat-value">{{ number_format($stats['orders']) }}</span>
                <span class="stat-note">Orders sent at least once</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-people"></i></span>
            <div class="stat-body">
                <span class="stat-label">Riders Used</span>
                <span class="stat-value">{{ number_format($stats['riders']) }}</span>
                <span class="stat-note">Who has carried deliveries</span>
            </div>
        </div>
    </div>

    <div class="panel mb-3">
        <div class="panel-body">
            <form method="GET" action="{{ route('admin.dispatch-history.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="history-search" class="form-label">Search</label>
                    <input type="search" class="form-control form-control-sm" id="history-search" name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Order ID, customer, rider or admin">
                </div>
                <div class="col-md-2">
                    <label for="history-rider" class="form-label">Rider</label>
                    <select class="form-select form-select-sm" id="history-rider" name="rider">
                        <option value="">All riders</option>
                        @foreach($riders as $rider)
                            <option value="{{ $rider }}" @selected(($filters['rider'] ?? '') === $rider)>{{ $rider }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="history-from" class="form-label">From</label>
                    <input type="date" class="form-control form-control-sm" id="history-from" name="date_from"
                           value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label for="history-to" class="form-label">To</label>
                    <input type="date" class="form-control form-control-sm" id="history-to" name="date_to"
                           value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-admin flex-grow-1">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.dispatch-history.index') }}" class="btn btn-sm btn-soft">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-clock-history"></i> Dispatched orders</h2>
                <p class="panel-subtitle">{{ $logs->total() }} {{ \Illuminate\Support\Str::plural('dispatch', $logs->total()) }} found.</p>
            </div>
            <span class="badge badge-soft-secondary">Newest first</span>
        </div>

        @if($logs->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-send"></i>
                <h3>No dispatches recorded yet</h3>
                <p>When an order is confirmed and sent with a rider, it will appear here automatically.</p>
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-admin mt-2">
                    Review pending orders
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Rider</th>
                            <th>Dispatched by</th>
                            <th>Dispatched at</th>
                            <th>Current status</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td>
                                    <span class="cell-main">{{ $log->order_number }}</span>
                                    <span class="cell-sub">{{ $log->note ?: 'Order dispatched' }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $log->customer_name }}</span>
                                    <span class="cell-sub">{{ $log->order?->customer_phone ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $log->rider_name }}</span>
                                    <span class="cell-sub">{{ $log->rider_phone ?: 'No number saved' }}</span>
                                </td>
                                <td class="cell-muted">{{ $log->dispatched_by ?: 'System' }}</td>
                                <td>
                                    <span class="cell-main">{{ $log->dispatched_at?->format('d M Y, h:i A') }}</span>
                                    <span class="cell-sub">{{ $log->dispatched_at?->diffForHumans() }}</span>
                                </td>
                                <td>
                                    @if($log->order)
                                        <span class="badge {{ $log->order->statusBadgeClass() }}">{{ $log->order->statusLabel() }}</span>
                                    @else
                                        <span class="badge badge-soft-secondary">Order removed</span>
                                    @endif
                                </td>
                                <td class="text-end cell-strong">{{ $log->order ? money($log->order->total) : '—' }}</td>
                                <td class="text-end">
                                    @if($log->order)
                                        <a href="{{ route('admin.orders.show', $log->order) }}" class="btn btn-sm btn-outline-admin" title="Open order">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="pagination-info">Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }}</span>
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
