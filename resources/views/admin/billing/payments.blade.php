@extends('layouts.admin')

@section('title', 'Payments')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.billing.index') }}">Monthly Billing</a> <i class="bi bi-chevron-right"></i>
                <span>Payments</span>
            </div>
            <h1>Payment history</h1>
            <p>All cash and monthly payments recorded by administrators.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.reports.export', array_filter([
                    'type' => 'payments',
                    'date_from' => $filters['date_from'] ?? now()->startOfMonth()->toDateString(),
                    'date_to' => $filters['date_to'] ?? now()->toDateString(),
                ])) }}" class="btn btn-outline-admin">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
            <a href="{{ route('admin.billing.index') }}" class="btn btn-admin">
                <i class="bi bi-file-earmark-text me-1"></i> Monthly invoices
            </a>
        </div>
    </div>

    <div class="filter-bar">
        <form method="GET" action="{{ route('admin.billing.payments') }}">
            <div class="filter-field wide">
                <label for="search">Search</label>
                <input type="search" class="form-control form-control-sm" id="search" name="search"
                       value="{{ $filters['search'] ?? '' }}" placeholder="Customer, phone, order ID, invoice ID or reference">
            </div>
            <div class="filter-field">
                <label for="method">Method</label>
                <select class="form-select form-select-sm" id="method" name="method">
                    <option value="">All methods</option>
                    @foreach(\App\Models\Payment::methodLabels() as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['method'] ?? '') === $value)>{{ $label }}</option>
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
                <a href="{{ route('admin.billing.payments') }}" class="btn btn-sm btn-soft">Clear</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-cash-coin"></i> Payments</h2>
                <p class="panel-subtitle">{{ $payments->total() }} {{ \Illuminate\Support\Str::plural('payment', $payments->total()) }} matching your filters.</p>
            </div>
            <div class="text-end">
                <span class="stat-label">Filtered total</span>
                <span class="stat-value" style="font-size:1.15rem;">{{ money($total) }}</span>
            </div>
        </div>

        @if($payments->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-wallet2"></i>
                <h3>No payments found</h3>
                <p>Payments recorded against orders or invoices will appear here.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Applies to</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Received by</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            <tr>
                                <td>
                                    <span class="cell-main">{{ $payment->paid_at->format('d M Y') }}</span>
                                    <span class="cell-sub">{{ $payment->created_at->format('h:i A') }}</span>
                                </td>
                                <td>
                                    @if($payment->customer)
                                        <a href="{{ route('admin.customers.show', $payment->customer) }}" class="cell-main">{{ $payment->customer->name }}</a>
                                        <span class="cell-sub">{{ $payment->customer->phone }}</span>
                                    @else
                                        <span class="cell-muted">Deleted customer</span>
                                    @endif
                                </td>
                                <td>
                                    @if($payment->order)
                                        <a href="{{ route('admin.orders.show', $payment->order) }}" class="cell-main">{{ $payment->order->order_number }}</a>
                                        <span class="cell-sub">Direct order</span>
                                    @elseif($payment->invoice)
                                        <a href="{{ route('admin.billing.invoice', $payment->invoice) }}" class="cell-main">{{ $payment->invoice->invoice_number }}</a>
                                        <span class="cell-sub">Monthly invoice</span>
                                    @else
                                        <span class="cell-muted">—</span>
                                    @endif
                                </td>
                                <td><span class="badge badge-soft-secondary">{{ \App\Models\Payment::methodLabels()[$payment->method] ?? $payment->method }}</span></td>
                                <td class="cell-muted">{{ $payment->reference ?: '—' }}</td>
                                <td class="cell-muted">{{ $payment->received_by ?: '—' }}</td>
                                <td class="text-end cell-strong">{{ money($payment->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="pagination-info">Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }}</span>
                {{ $payments->links() }}
            </div>
        @endif
    </div>
@endsection
