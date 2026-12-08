{{-- Admin dashboard: stats, charts, recent orders --}}
@extends('layouts.admin')

@section('title', 'Dashboard')

@php
    $salesMax = max(1, (float) $salesChart->max('sales'));
    $monthlyMax = max(1, (float) $monthlyChart->max('sales'));
    $statusTotal = max(1, array_sum($statusCounts));
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <span>Admin</span> <i class="bi bi-chevron-right"></i> <span>Dashboard</span>
            </div>
            <h1>Business overview</h1>
            <p>Live snapshot for {{ now()->format('l, d M Y') }}. All figures are in Pakistani Rupees.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-graph-up-arrow me-1"></i> View reports
            </a>
            <a href="{{ route('order.create') }}" target="_blank" rel="noopener" class="btn btn-admin">
                <i class="bi bi-plus-lg me-1"></i> New customer order
            </a>
        </div>
    </div>

    @if(($stats['pending_monthly_requests'] ?? 0) > 0)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <i class="bi bi-hourglass-split me-1"></i>
                <strong>{{ $stats['pending_monthly_requests'] }}</strong>
                monthly account {{ \Illuminate\Support\Str::plural('request', $stats['pending_monthly_requests']) }} waiting for approval.
            </div>
            <a href="{{ route('admin.customers.index', ['account' => 'pending']) }}" class="btn btn-sm btn-outline-admin">
                Review requests
            </a>
        </div>
    @endif

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-bag-check"></i></span>
            <div class="stat-body">
                <span class="stat-label">Today's Orders</span>
                <span class="stat-value">{{ number_format($stats['today_orders']) }}</span>
                <span class="stat-note">{{ number_format($stats['total_orders']) }} orders all time</span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-hourglass-split"></i></span>
            <div class="stat-body">
                <span class="stat-label">Pending Orders</span>
                <span class="stat-value">{{ number_format($stats['pending_orders']) }}</span>
                <span class="stat-note">{{ number_format($stats['confirmed_orders']) }} confirmed and ready to dispatch</span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-cash-stack"></i></span>
            <div class="stat-body">
                <span class="stat-label">Revenue This Month</span>
                <span class="stat-value">{{ money($stats['monthly_revenue']) }}</span>
                <span class="stat-note"><strong>{{ money($stats['today_revenue']) }}</strong> delivered today</span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon red"><i class="bi bi-exclamation-octagon"></i></span>
            <div class="stat-body">
                <span class="stat-label">Outstanding Payments</span>
                <span class="stat-value">{{ money($stats['outstanding_payments']) }}</span>
                <span class="stat-note">Across unpaid orders and invoices</span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon aqua"><i class="bi bi-check2-circle"></i></span>
            <div class="stat-body">
                <span class="stat-label">Delivered Orders</span>
                <span class="stat-value">{{ number_format($stats['delivered_orders']) }}</span>
                <span class="stat-note">Completed deliveries all time</span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon violet"><i class="bi bi-people"></i></span>
            <div class="stat-body">
                <span class="stat-label">Customers</span>
                <span class="stat-value">{{ number_format($stats['total_customers']) }}</span>
                <span class="stat-note">{{ number_format($stats['monthly_customers']) }} approved monthly accounts</span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-truck"></i></span>
            <div class="stat-body">
                <span class="stat-label">Ready to Dispatch</span>
                <span class="stat-value">{{ number_format($stats['confirmed_orders']) }}</span>
                <span class="stat-note">
                    <a href="{{ route('admin.deliveries.index') }}">Open delivery board <i class="bi bi-arrow-right"></i></a>
                </span>
            </div>
        </div>

        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-person-check"></i></span>
            <div class="stat-body">
                <span class="stat-label">Monthly Requests</span>
                <span class="stat-value">{{ number_format($stats['pending_monthly_requests']) }}</span>
                <span class="stat-note">Pending approval</span>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="panel h-100">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-bar-chart-line"></i> Sales, last 7 days</h2>
                        <p class="panel-subtitle">Revenue from delivered orders each day.</p>
                    </div>
                    <div class="chart-legend">
                        <span><span class="legend-dot"></span> Delivered sales</span>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-bars">
                        @foreach($salesChart as $day)
                            @php $height = max(4, round(((float) $day['sales'] / $salesMax) * 100)); @endphp
                            <div class="bar-col">
                                <span class="bar-value">{{ $day['sales'] > 0 ? money($day['sales']) : '—' }}</span>
                                <div class="bar-track">
                                    <div class="bar-fill" style="height: {{ $height }}%;" title="{{ $day['date'] }}: {{ money($day['sales']) }}"></div>
                                </div>
                                <span class="bar-label">{{ $day['label'] }}</span>
                                <span class="bar-label" style="font-weight:600;">{{ $day['orders'] }} ord.</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="panel h-100">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-graph-up"></i> Revenue trend</h2>
                        <p class="panel-subtitle">Delivered revenue for the last six months.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="chart-bars">
                        @foreach($monthlyChart as $month)
                            @php $height = max(4, round(((float) $month['sales'] / $monthlyMax) * 100)); @endphp
                            <div class="bar-col">
                                <span class="bar-value">{{ $month['sales'] > 0 ? money($month['sales']) : '—' }}</span>
                                <div class="bar-track">
                                    <div class="bar-fill aqua" style="height: {{ $height }}%;" title="{{ $month['label'] }}: {{ money($month['sales']) }}"></div>
                                </div>
                                <span class="bar-label">{{ $month['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-receipt"></i> Recent orders</h2>
                        <p class="panel-subtitle">The latest eight orders placed on the website.</p>
                    </div>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-admin">
                        All orders <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>

                @if($recentOrders->isEmpty())
                    <div class="empty-admin">
                        <i class="bi bi-inbox"></i>
                        <h3>No orders yet</h3>
                        <p>New customer orders will appear here as soon as they are placed.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin align-middle">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Quick action</th>
                                    <th class="text-end">Placed</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentOrders as $order)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->order_number }}</a>
                                            <span class="cell-sub">{{ ucfirst($order->source) }} order</span>
                                        </td>
                                        <td>
                                            <span class="cell-main">{{ $order->customer_name }}</span>
                                            <span class="cell-sub">{{ $order->customer_phone }} · {{ $order->area }}</span>
                                        </td>
                                        <td class="cell-muted">
                                            {{ $order->items->sum('quantity') }} cans
                                            <span class="cell-sub">
                                                {{ $order->items->take(2)->map(fn ($item) => $item->quantity.' × '.$item->product_name)->implode(', ') }}
                                                @if($order->items->count() > 2) +{{ $order->items->count() - 2 }} more @endif
                                            </span>
                                        </td>
                                        <td class="cell-strong">{{ money($order->total) }}</td>
                                        <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                                        <td style="min-width: 170px;">
                                            @include('admin.orders.partials.quick-dispatch', ['order' => $order])
                                        </td>
                                        <td class="text-end cell-muted">
                                            {{ $order->created_at->format('d M, h:i A') }}
                                            <span class="cell-sub">{{ $order->created_at->diffForHumans() }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-pie-chart"></i> Order pipeline</h2>
                        <p class="panel-subtitle">Where every order currently stands.</p>
                    </div>
                </div>
                <div class="panel-body">
                    @foreach(\App\Models\Order::statusLabels() as $status => $label)
                        @php
                            $count = (int) ($statusCounts[$status] ?? 0);
                            $percent = round(($count / $statusTotal) * 100);
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <span class="small fw-semibold">{{ $label }}</span>
                                <span class="small text-muted">{{ $count }} · {{ $percent }}%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" role="progressbar"
                                     style="width: {{ max(2, $percent) }}%;"
                                     aria-valuenow="{{ $percent }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100"></div>
                            </div>
                        </div>
                    @endforeach

                    <div class="info-note mt-3">
                        <i class="bi bi-info-circle"></i>
                        <div>Cancelled orders stay visible for records but are excluded from sales totals.</div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-trophy"></i> Top products</h2>
                        <p class="panel-subtitle">By cans sold across active orders.</p>
                    </div>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-soft">Manage</a>
                </div>
                <div class="panel-body">
                    @forelse($topProducts->take(5) as $product)
                        <div class="mini-list-item">
                            <div>
                                <span class="name">{{ $product->name }}</span>
                                <span class="meta">{{ money($product->price) }} per {{ $product->size_litres }}L can</span>
                            </div>
                            <span class="value">{{ number_format((int) $product->sold_quantity) }} sold</span>
                        </div>
                    @empty
                        <div class="empty-admin py-4">
                            <i class="bi bi-droplet"></i>
                            <h3>No products yet</h3>
                            <p>Add products so customers can order water.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-lightning-charge"></i> Quick actions</h2>
                <p class="panel-subtitle">Common tasks for the ARWA PLUS team.</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="quick-grid">
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="quick-link">
                    <i class="bi bi-hourglass-split"></i> Confirm pending orders
                </a>
                <a href="{{ route('admin.deliveries.index') }}" class="quick-link">
                    <i class="bi bi-truck"></i> Assign a delivery rider
                </a>
                <a href="{{ route('admin.billing.index') }}" class="quick-link">
                    <i class="bi bi-file-earmark-plus"></i> Generate monthly invoice
                </a>
                <a href="{{ route('admin.customers.create') }}" class="quick-link">
                    <i class="bi bi-person-plus"></i> Add a customer
                </a>
                <a href="{{ route('admin.products.index') }}" class="quick-link">
                    <i class="bi bi-tag"></i> Update water prices
                </a>
                <a href="{{ route('admin.reports.index') }}" class="quick-link">
                    <i class="bi bi-download"></i> Export sales report
                </a>
                <a href="{{ route('admin.deliveries.personnel') }}" class="quick-link">
                    <i class="bi bi-person-badge"></i> Manage riders
                </a>
                <a href="{{ route('admin.settings.index') }}" class="quick-link">
                    <i class="bi bi-sliders"></i> Business settings
                </a>
            </div>
        </div>
    </div>
@endsection
