@extends('layouts.admin')

@section('title', 'Reports')

@php
    $dateFrom = $from->toDateString();
    $dateTo = $to->toDateString();
    $exportBase = ['date_from' => $dateFrom, 'date_to' => $dateTo];
    $paymentTotal = (float) $paymentReport->sum('total');
    $dailyTotal = (float) $daily->sum('revenue');
    $productRevenue = (float) $products->sum('revenue');
    $todayRange = ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()];
    $weekRange = ['date_from' => now()->startOfWeek()->toDateString(), 'date_to' => now()->endOfWeek()->toDateString()];
    $monthRange = ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->endOfMonth()->toDateString()];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Reports</span>
            </div>
            <h1>Reports</h1>
            <p>Sales, products, customers, payments and outstanding balances from {{ $from->format('d M Y') }} to {{ $to->format('d M Y') }}.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.reports.index', $todayRange) }}" class="btn btn-soft btn-sm">Today</a>
            <a href="{{ route('admin.reports.index', $weekRange) }}" class="btn btn-soft btn-sm">This week</a>
            <a href="{{ route('admin.reports.index', $monthRange) }}" class="btn btn-soft btn-sm">This month</a>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-admin btn-sm">Reset</a>
        </div>
    </div>

    <div class="filter-bar">
        <form method="GET" action="{{ route('admin.reports.index') }}">
            <div class="filter-field">
                <label for="date_from">From date</label>
                <input type="date" class="form-control form-control-sm" id="date_from" name="date_from"
                       value="{{ $dateFrom }}">
            </div>
            <div class="filter-field">
                <label for="date_to">To date</label>
                <input type="date" class="form-control form-control-sm" id="date_to" name="date_to"
                       value="{{ $dateTo }}">
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-sm btn-admin"><i class="bi bi-funnel me-1"></i> Apply range</button>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-soft">Clear</a>
            </div>
        </form>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-receipt"></i></span>
            <div class="stat-body">
                <span class="stat-label">Orders</span>
                <span class="stat-value">{{ number_format($summary['orders']) }}</span>
                <span class="stat-note">Excluding cancelled orders</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon aqua"><i class="bi bi-water"></i></span>
            <div class="stat-body">
                <span class="stat-label">Cans Sold</span>
                <span class="stat-value">{{ number_format($summary['cans_sold']) }}</span>
                <span class="stat-note">5L and 19L cans combined</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-cash-stack"></i></span>
            <div class="stat-body">
                <span class="stat-label">Gross Sales</span>
                <span class="stat-value">{{ money($summary['gross_sales']) }}</span>
                <span class="stat-note">Order value for the period</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-check2-circle"></i></span>
            <div class="stat-body">
                <span class="stat-label">Delivered Revenue</span>
                <span class="stat-value">{{ money($summary['delivered_revenue']) }}</span>
                <span class="stat-note">Revenue recognised on delivery</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-wallet2"></i></span>
            <div class="stat-body">
                <span class="stat-label">Payments Collected</span>
                <span class="stat-value">{{ money($summary['collected']) }}</span>
                <span class="stat-note">Dated within the range</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-calculator"></i></span>
            <div class="stat-body">
                <span class="stat-label">Average Order</span>
                <span class="stat-value">{{ money($summary['average_order']) }}</span>
                <span class="stat-note">Gross sales ÷ orders</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon red"><i class="bi bi-exclamation-octagon"></i></span>
            <div class="stat-body">
                <span class="stat-label">Outstanding Now</span>
                <span class="stat-value">{{ money($summary['outstanding']) }}</span>
                <span class="stat-note">Not limited to the selected range</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon violet"><i class="bi bi-people"></i></span>
            <div class="stat-body">
                <span class="stat-label">Active Customers</span>
                <span class="stat-value">{{ number_format($customers->count()) }}</span>
                <span class="stat-note">Customers with orders in the range</span>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-download"></i> Export reports</h2>
                <p class="panel-subtitle">CSV files open in Excel and respect the selected date range.</p>
            </div>
        </div>
        <div class="panel-body">
            <div class="quick-grid">
                <a href="{{ route('admin.reports.export', array_merge($exportBase, ['type' => 'sales'])) }}" class="quick-link">
                    <i class="bi bi-receipt"></i> Sales order report
                </a>
                <a href="{{ route('admin.reports.export', array_merge($exportBase, ['type' => 'products'])) }}" class="quick-link">
                    <i class="bi bi-box-seam"></i> Product sales report
                </a>
                <a href="{{ route('admin.reports.export', array_merge($exportBase, ['type' => 'customers'])) }}" class="quick-link">
                    <i class="bi bi-people"></i> Customer report
                </a>
                <a href="{{ route('admin.reports.export', array_merge($exportBase, ['type' => 'payments'])) }}" class="quick-link">
                    <i class="bi bi-cash-coin"></i> Payments report
                </a>
            </div>
            <a href="{{ route('admin.reports.export', array_merge($exportBase, ['type' => 'outstanding'])) }}" class="btn btn-sm btn-outline-admin mt-3">
                <i class="bi bi-exclamation-octagon me-1"></i> Export current outstanding balances
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-calendar3"></i> Daily sales</h2>
                        <p class="panel-subtitle">Orders and gross sales grouped by order date.</p>
                    </div>
                    <span class="badge badge-soft-secondary">{{ money($dailyTotal) }}</span>
                </div>

                @if($daily->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-calendar-x"></i>
                        <h3>No sales in this range</h3>
                        <p>Try a different date range.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th class="text-end">Gross sales</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($daily as $day)
                                    <tr>
                                        <td class="cell-main">{{ \Carbon\Carbon::parse($day->sale_date)->format('d M Y') }}</td>
                                        <td class="cell-muted">{{ number_format($day->orders) }}</td>
                                        <td class="text-end cell-strong">{{ money($day->revenue) }}</td>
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
                        <h2 class="panel-title"><i class="bi bi-droplet-half"></i> Product performance</h2>
                        <p class="panel-subtitle">Cans sold and revenue by product name.</p>
                    </div>
                    <span class="badge badge-soft-secondary">{{ money($productRevenue) }}</span>
                </div>

                @if($products->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-droplet"></i>
                        <h3>No product sales</h3>
                        <p>Product performance appears after orders are placed.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Cans sold</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($products as $row)
                                    <tr>
                                        <td class="cell-main">{{ $row->product_name }}</td>
                                        <td class="cell-muted">{{ number_format($row->quantity) }}</td>
                                        <td class="text-end cell-strong">{{ money($row->revenue) }}</td>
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
                        <h2 class="panel-title"><i class="bi bi-people"></i> Customers in this range</h2>
                        <p class="panel-subtitle">Order count and value per customer.</p>
                    </div>
                    <span class="badge badge-soft-secondary">{{ $customers->count() }} customers</span>
                </div>

                @if($customers->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-person-x"></i>
                        <h3>No customer activity</h3>
                        <p>No orders were placed in this date range.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Area</th>
                                    <th>Orders</th>
                                    <th>Last order</th>
                                    <th class="text-end">Total purchases</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($customers as $row)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.customers.show', $row->id) }}" class="cell-main">{{ $row->name }}</a>
                                            <span class="cell-sub">{{ $row->phone }}</span>
                                        </td>
                                        <td class="cell-muted">{{ $row->area ?: '—' }}</td>
                                        <td class="cell-muted">{{ number_format($row->order_count) }}</td>
                                        <td class="cell-muted">{{ \Carbon\Carbon::parse($row->last_order)->format('d M Y') }}</td>
                                        <td class="text-end cell-strong">{{ money($row->total_purchases) }}</td>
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
                        <h2 class="panel-title"><i class="bi bi-credit-card"></i> Payments by method</h2>
                        <p class="panel-subtitle">Collected between {{ $from->format('d M') }} and {{ $to->format('d M Y') }}.</p>
                    </div>
                    <span class="badge badge-soft-secondary">{{ money($paymentTotal) }}</span>
                </div>

                @if($paymentReport->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-wallet2"></i>
                        <h3>No payments</h3>
                        <p>No payments were recorded in this range.</p>
                    </div>
                @else
                    <div class="panel-body">
                        @foreach($paymentReport as $row)
                            <div class="mini-list-item">
                                <div>
                                    <span class="name">{{ \App\Models\Payment::methodLabels()[$row->method] ?? ucfirst($row->method) }}</span>
                                    <span class="meta">{{ number_format($row->payment_count) }} {{ \Illuminate\Support\Str::plural('payment', $row->payment_count) }}</span>
                                </div>
                                <span class="value">{{ money($row->total) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-file-earmark-text"></i> Invoices in range</h2>
                        <p class="panel-subtitle">Monthly invoices with a billing period starting in this range.</p>
                    </div>
                    <span class="badge badge-soft-secondary">{{ $invoices->count() }}</span>
                </div>

                @if($invoices->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-file-earmark"></i>
                        <h3>No invoices</h3>
                        <p>Monthly invoices in this range will appear here.</p>
                    </div>
                @else
                    <div class="panel-body">
                        @foreach($invoices as $invoice)
                            <div class="mini-list-item">
                                <div>
                                    <a href="{{ route('admin.billing.invoice', $invoice) }}" class="name">{{ $invoice->invoice_number }}</a>
                                    <span class="meta">{{ $invoice->customer?->name ?? 'Deleted customer' }} · {{ $invoice->billing_month }}</span>
                                </div>
                                <div class="text-end">
                                    <span class="value">{{ money($invoice->total) }}</span>
                                    <span class="cell-sub">
                                        <span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span>
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-exclamation-octagon"></i> Outstanding balances</h2>
                        <p class="panel-subtitle">Current customers who still owe money.</p>
                    </div>
                    <a href="{{ route('admin.reports.export', array_merge($exportBase, ['type' => 'outstanding'])) }}" class="btn btn-sm btn-soft">
                        Export
                    </a>
                </div>

                @if($outstandingCustomers->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-check2-circle"></i>
                        <h3>All settled</h3>
                        <p>No outstanding customer balances right now.</p>
                    </div>
                @else
                    <div class="panel-body">
                        @foreach($outstandingCustomers->take(10) as $row)
                            <div class="mini-list-item">
                                <div>
                                    <a href="{{ route('admin.customers.show', $row['customer']) }}" class="name">{{ $row['customer']->name }}</a>
                                    <span class="meta">{{ $row['customer']->phone }} · {{ $row['customer']->area ?: 'No area' }}</span>
                                </div>
                                <span class="value text-danger">{{ money($row['outstanding']) }}</span>
                            </div>
                        @endforeach
                        @if($outstandingCustomers->count() > 10)
                            <div class="form-text mt-2">Showing the 10 largest balances. Export the full list for everyone.</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
