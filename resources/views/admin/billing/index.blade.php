{{-- Admin monthly billing/invoice management page --}}
@extends('layouts.admin')

@section('title', 'Monthly Billing')

@php
    $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y');
    $statusFilter = $validated['status'] ?? null;
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Monthly Billing</span>
            </div>
            <h1>Monthly billing</h1>
            <p>Generate invoices from delivered monthly orders, record payments and track outstanding balances.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.billing.payments') }}" class="btn btn-outline-admin">
                <i class="bi bi-cash-coin me-1"></i> Payment history
            </a>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-admin">
                <i class="bi bi-graph-up-arrow me-1"></i> Billing reports
            </a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon red"><i class="bi bi-exclamation-octagon"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Outstanding</span>
                <span class="stat-value">{{ money($stats['outstanding']) }}</span>
                <span class="stat-note">Cash orders plus unpaid monthly invoices</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-file-earmark-text"></i></span>
            <div class="stat-body">
                <span class="stat-label">Invoiced in {{ $monthLabel }}</span>
                <span class="stat-value">{{ money($stats['invoiced_this_month']) }}</span>
                <span class="stat-note">Total value of invoices for this month</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-cash-stack"></i></span>
            <div class="stat-body">
                <span class="stat-label">Collected This Month</span>
                <span class="stat-value">{{ money($stats['collected_this_month']) }}</span>
                <span class="stat-note">All payments dated in {{ $monthLabel }}</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-hourglass-split"></i></span>
            <div class="stat-body">
                <span class="stat-label">Unpaid Invoices</span>
                <span class="stat-value">{{ number_format($stats['unpaid_invoices']) }}</span>
                <span class="stat-note">Unpaid or partially paid, all months</span>
            </div>
        </div>
    </div>

    <div class="filter-bar">
        <form method="GET" action="{{ route('admin.billing.index') }}">
            <div class="filter-field">
                <label for="month">Billing month</label>
                <select class="form-select form-select-sm" id="month" name="month">
                    @foreach($monthOptions as $option)
                        <option value="{{ $option }}" @selected($month === $option)>
                            {{ \Carbon\Carbon::createFromFormat('Y-m', $option)->format('F Y') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label for="status">Invoice status</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">All statuses</option>
                    <option value="unpaid" @selected($statusFilter === 'unpaid')>Unpaid</option>
                    <option value="partial" @selected($statusFilter === 'partial')>Partially paid</option>
                    <option value="paid" @selected($statusFilter === 'paid')>Paid</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-sm btn-admin"><i class="bi bi-funnel me-1"></i> Apply</button>
                <a href="{{ route('admin.billing.index') }}" class="btn btn-sm btn-soft">Reset</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-calendar-check"></i> Monthly customers · {{ $monthLabel }}</h2>
                <p class="panel-subtitle">Generate one invoice per customer from their delivered monthly orders.</p>
            </div>
            <span class="badge badge-soft-secondary">{{ $monthlyCustomers->count() }} approved {{ \Illuminate\Support\Str::plural('customer', $monthlyCustomers->count()) }}</span>
        </div>

        @if($monthlyCustomers->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-person-check"></i>
                <h3>No approved monthly customers</h3>
                <p>Approve a customer for monthly billing before generating invoices.</p>
                <a href="{{ route('admin.customers.index', ['account' => 'pending']) }}" class="btn btn-sm btn-outline-admin mt-2">
                    Review monthly requests
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Delivered this month</th>
                            <th>Uninvoiced</th>
                            <th>Invoice</th>
                            <th>Outstanding</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($monthlyCustomers as $row)
                            @php $customer = $row['customer']; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="cell-main">{{ $customer->name }}</a>
                                    <span class="cell-sub">{{ $customer->phone }} · {{ $customer->area ?: 'No area' }}</span>
                                </td>
                                <td class="cell-strong">{{ money($row['month_total']) }}</td>
                                <td>
                                    @if($row['uninvoiced_total'] > 0)
                                        <span class="badge badge-soft-warning">{{ money($row['uninvoiced_total']) }}</span>
                                    @else
                                        <span class="cell-muted">{{ money(0) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($row['invoice'])
                                        <a href="{{ route('admin.billing.invoice', $row['invoice']) }}" class="cell-main">
                                            {{ $row['invoice']->invoice_number }}
                                        </a>
                                        <span class="cell-sub">
                                            <span class="badge {{ $row['invoice']->statusBadgeClass() }}">{{ $row['invoice']->statusLabel() }}</span>
                                        </span>
                                    @else
                                        <span class="cell-muted">Not generated</span>
                                    @endif
                                </td>
                                <td class="cell-muted">{{ money($row['outstanding']) }}</td>
                                <td>
                                    <div class="table-actions">
                                        @if($row['invoice'])
                                            <a href="{{ route('admin.billing.invoice', $row['invoice']) }}" class="btn btn-sm btn-outline-admin">
                                                View invoice
                                            </a>
                                        @elseif($row['uninvoiced_total'] > 0)
                                            <form method="POST" action="{{ route('admin.billing.generate') }}">
                                                @csrf
                                                <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                                                <input type="hidden" name="billing_month" value="{{ $month }}">
                                                <button type="submit" class="btn btn-sm btn-admin">
                                                    <i class="bi bi-file-earmark-plus me-1"></i> Generate
                                                </button>
                                            </form>
                                        @else
                                            <span class="cell-muted">No delivered orders</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="panel-foot">
            <div class="info-note">
                <i class="bi bi-info-circle"></i>
                <div>
                    An invoice total is the sum of delivered monthly orders in the selected month. Any older unpaid invoice
                    stays on its own invoice and is included in the outstanding balance, so balances are never double-counted.
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-receipt"></i> Invoices · {{ $monthLabel }}</h2>
                <p class="panel-subtitle">{{ $invoices->total() }} {{ \Illuminate\Support\Str::plural('invoice', $invoices->total()) }} for the selected month.</p>
            </div>
            @if($statusFilter)
                <span class="badge badge-soft-secondary">{{ ucfirst($statusFilter) }} only</span>
            @endif
        </div>

        @if($invoices->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-file-earmark"></i>
                <h3>No invoices for {{ $monthLabel }}</h3>
                <p>Generate invoices from the monthly customer list above.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Period</th>
                            <th>Total</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.billing.invoice', $invoice) }}" class="cell-main">{{ $invoice->invoice_number }}</a>
                                    <span class="cell-sub">Due {{ $invoice->due_date?->format('d M Y') ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="cell-main">{{ $invoice->customer?->name ?? 'Deleted customer' }}</span>
                                    <span class="cell-sub">{{ $invoice->customer?->phone }}</span>
                                </td>
                                <td class="cell-muted">
                                    {{ $invoice->period_start->format('d M') }} – {{ $invoice->period_end->format('d M Y') }}
                                </td>
                                <td class="cell-strong">{{ money($invoice->total) }}</td>
                                <td class="cell-muted">{{ money($invoice->paid_amount) }}</td>
                                <td class="cell-strong">{{ money($invoice->balanceDue()) }}</td>
                                <td><span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.billing.invoice', $invoice) }}" class="btn btn-sm btn-outline-admin" title="View invoice">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.billing.invoice.print', $invoice) }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft" title="Print invoice">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="pagination-info">Showing {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} of {{ $invoices->total() }}</span>
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
@endsection
