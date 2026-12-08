@extends('layouts.admin')

@section('title', $customer->name)

@php
    $initials = \Illuminate\Support\Str::of($customer->name)->explode(' ')->filter()->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))->take(2)->implode('');
    $customerChat = whatsapp_link($customer->phone, 'Assalam-o-Alaikum '.$customer->name.', this is '.($navBusiness['name'] ?? 'ARWA PLUS').' regarding your water account.');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.customers.index') }}">Customers</a> <i class="bi bi-chevron-right"></i>
                <span>{{ $customer->name }}</span>
            </div>
            <h1 class="d-flex align-items-center gap-2 flex-wrap">
                {{ $customer->name }}
                @if($customer->monthly_status === 'approved')
                    <span class="badge badge-soft-primary">Monthly account</span>
                @elseif($customer->monthly_status === 'pending')
                    <span class="badge badge-soft-warning">Monthly request pending</span>
                @endif
                @if(! $customer->is_active)
                    <span class="badge badge-soft-danger">Inactive</span>
                @endif
            </h1>
            <p>{{ $customer->phone }} · {{ $customer->area ?: 'No area saved' }} · Customer since {{ $customer->created_at->format('M Y') }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> All customers
            </a>
            <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-admin">
                <i class="bi bi-pencil me-1"></i> Edit customer
            </a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-receipt"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Orders</span>
                <span class="stat-value">{{ number_format($stats['orders']) }}</span>
                <span class="stat-note">{{ number_format($stats['delivered']) }} delivered</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-bag-check"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Purchases</span>
                <span class="stat-value">{{ money($stats['purchases']) }}</span>
                <span class="stat-note">Excluding cancelled orders</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-calendar3"></i></span>
            <div class="stat-body">
                <span class="stat-label">This Month</span>
                <span class="stat-value">{{ money($stats['current_month']) }}</span>
                <span class="stat-note">Delivered revenue this month</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon red"><i class="bi bi-wallet2"></i></span>
            <div class="stat-body">
                <span class="stat-label">Outstanding Balance</span>
                <span class="stat-value">{{ money($stats['outstanding']) }}</span>
                <span class="stat-note">{{ money($stats['monthly_outstanding']) }} on monthly invoices</span>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-receipt"></i> Order history</h2>
                        <p class="panel-subtitle">{{ $orders->total() }} orders placed by this customer.</p>
                    </div>
                    <a href="{{ route('admin.orders.index', ['search' => $customer->phone]) }}" class="btn btn-sm btn-soft">Open in orders</a>
                </div>

                @if($orders->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-bag"></i>
                        <h3>No orders yet</h3>
                        <p>This customer has not placed an order.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th class="text-end">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($orders as $order)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->order_number }}</a>
                                            <span class="cell-sub">{{ $order->area }}</span>
                                        </td>
                                        <td class="cell-muted">
                                            {{ $order->items->sum('quantity') }} cans
                                            <span class="cell-sub">{{ $order->items->map(fn ($item) => $item->quantity.' × '.$item->product_name)->implode(', ') }}</span>
                                        </td>
                                        <td class="cell-strong">{{ money($order->total) }}</td>
                                        <td>
                                            <span class="badge badge-soft-secondary">{{ $order->paymentMethodLabel() }}</span>
                                            <span class="cell-sub">
                                                <span class="badge {{ $order->paymentStatusBadgeClass() }}">{{ $order->paymentStatusLabel() }}</span>
                                            </span>
                                        </td>
                                        <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                                        <td class="text-end cell-muted">
                                            {{ $order->created_at->format('d M Y') }}
                                            <span class="cell-sub">{{ $order->created_at->format('h:i A') }}</span>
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

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-file-earmark-text"></i> Recent invoices</h2>
                        <p class="panel-subtitle">Monthly bills generated for this customer.</p>
                    </div>
                    <a href="{{ route('admin.billing.index') }}" class="btn btn-sm btn-soft">Billing</a>
                </div>

                @if($invoices->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-file-earmark"></i>
                        <h3>No invoices</h3>
                        <p>Monthly invoices will appear here after they are generated.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Invoice</th>
                                    <th>Month</th>
                                    <th>Total</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($invoices as $invoice)
                                    <tr>
                                        <td class="cell-main">{{ $invoice->invoice_number }}</td>
                                        <td class="cell-muted">{{ \Carbon\Carbon::createFromFormat('Y-m', $invoice->billing_month)->format('F Y') }}</td>
                                        <td class="cell-strong">{{ money($invoice->total) }}</td>
                                        <td class="cell-muted">{{ money($invoice->balanceDue()) }}</td>
                                        <td><span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span></td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="{{ route('admin.billing.invoice', $invoice) }}" class="btn btn-sm btn-outline-admin">
                                                    View <i class="bi bi-arrow-right ms-1"></i>
                                                </a>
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
                        <h2 class="panel-title"><i class="bi bi-cash-coin"></i> Recent payments</h2>
                        <p class="panel-subtitle">Last ten payments recorded for this customer.</p>
                    </div>
                </div>

                @if($payments->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-wallet2"></i>
                        <h3>No payments yet</h3>
                        <p>Cash and monthly payments will appear here.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Applies to</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $payment)
                                    <tr>
                                        <td>
                                            <span class="cell-main">{{ $payment->paid_at->format('d M Y') }}</span>
                                            <span class="cell-sub">{{ $payment->received_by ?: 'Admin' }}</span>
                                        </td>
                                        <td class="cell-muted">{{ \App\Models\Payment::methodLabels()[$payment->method] ?? $payment->method }}</td>
                                        <td class="cell-muted">{{ $payment->reference ?: '—' }}</td>
                                        <td class="cell-muted">
                                            @if($payment->order)
                                                <a href="{{ route('admin.orders.show', $payment->order) }}">{{ $payment->order->order_number }}</a>
                                            @elseif($payment->invoice)
                                                <a href="{{ route('admin.billing.invoice', $payment->invoice) }}">{{ $payment->invoice->invoice_number }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-end cell-strong">{{ money($payment->amount) }}</td>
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
                        <h2 class="panel-title"><i class="bi bi-person-vcard"></i> Contact details</h2>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="avatar-circle" style="width:52px;height:52px;flex-basis:52px;font-size:1rem;">{{ $initials ?: 'CU' }}</span>
                        <div>
                            <div class="fw-bold">{{ $customer->name }}</div>
                            <div class="small text-muted">{{ $customer->account_type === 'monthly' ? 'Monthly customer' : 'Regular customer' }}</div>
                        </div>
                    </div>

                    <div class="info-row">
                        <span>Mobile</span>
                        <strong>{{ $customer->phone }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Alternate</span>
                        <strong>{{ $customer->alternate_phone ?: '—' }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Area</span>
                        <strong>{{ $customer->area ?: '—' }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Account</span>
                        <strong>{{ $customer->is_active ? 'Active' : 'Inactive' }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Joined</span>
                        <strong>{{ $customer->created_at->format('d M Y') }}</strong>
                    </div>

                    <div class="detail-box-admin mt-3">
                        <h4>Address</h4>
                        <p>{{ $customer->address ?: 'No address saved yet.' }}</p>
                    </div>

                    @if($customerChat)
                        <a href="{{ $customerChat }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-admin w-100 mt-3">
                            <i class="bi bi-whatsapp me-1"></i> Message on WhatsApp
                        </a>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-credit-card"></i> Monthly account</h2>
                    </div>
                    <span class="badge {{ $customer->isMonthlyApproved() ? 'badge-soft-success' : ($customer->monthly_status === 'pending' ? 'badge-soft-warning' : 'badge-soft-secondary') }}">
                        {{ ucfirst($customer->monthly_status === 'none' ? 'not requested' : $customer->monthly_status) }}
                    </span>
                </div>
                <div class="panel-body">
                    @if($customer->isMonthlyApproved())
                        <div class="info-note">
                            <i class="bi bi-check2-circle"></i>
                            <div>
                                This customer can choose a monthly account at checkout. Delivered monthly orders
                                can be invoiced from the Billing section.
                            </div>
                        </div>
                        <div class="info-row mt-3">
                            <span>Monthly outstanding</span>
                            <strong>{{ money($stats['monthly_outstanding']) }}</strong>
                        </div>
                    @elseif($customer->monthly_status === 'pending')
                        <div class="info-note warning">
                            <i class="bi bi-hourglass-split"></i>
                            <div>This customer requested a monthly account. Approve or reject the request below.</div>
                        </div>
                    @else
                        <div class="info-note">
                            <i class="bi bi-info-circle"></i>
                            <div>This customer pays cash on delivery. You can approve them for monthly billing below.</div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.customers.monthly', $customer) }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-sm btn-admin w-100">
                            <i class="bi bi-check2-circle me-1"></i>
                            {{ $customer->isMonthlyApproved() ? 'Re-confirm monthly approval' : 'Approve monthly account' }}
                        </button>
                    </form>

                    @if($customer->monthly_status !== 'none')
                        <form method="POST" action="{{ route('admin.customers.monthly', $customer) }}" class="mt-2"
                              data-confirm="Reject the monthly account for {{ $customer->name }}? They will return to cash-only ordering.">
                            @csrf
                            <input type="hidden" name="action" value="reject">
                            <label for="monthly_notes" class="form-label">Reason for rejection <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" class="form-control form-control-sm mb-2" id="monthly_notes" name="notes" maxlength="500"
                                   placeholder="Added to internal notes">
                            <button type="submit" class="btn btn-sm btn-danger-soft w-100">
                                <i class="bi bi-x-lg me-1"></i> Reject monthly account
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($customer->notes)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-journal-text"></i> Internal notes</h2>
                        </div>
                    </div>
                    <div class="panel-body">
                        <p class="mb-0" style="white-space: pre-line; font-size:.8rem; line-height:1.7;">{{ $customer->notes }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
