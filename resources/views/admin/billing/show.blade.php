@extends('layouts.admin')

@section('title', $invoice->invoice_number)

@php
    $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $invoice->billing_month)->format('F Y');
    $paidTotal = (float) $invoice->payments->sum('amount');
    $balance = $invoice->balanceDue();
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.billing.index') }}">Monthly Billing</a> <i class="bi bi-chevron-right"></i>
                <span>{{ $invoice->invoice_number }}</span>
            </div>
            <h1 class="d-flex align-items-center gap-2 flex-wrap">
                {{ $invoice->invoice_number }}
                <span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span>
            </h1>
            <p>{{ $monthLabel }} · {{ $invoice->customer?->name ?? 'Deleted customer' }} · Due {{ $invoice->due_date?->format('d M Y') ?? 'not set' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.billing.index', ['month' => $invoice->billing_month]) }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Back to billing
            </a>
            <a href="{{ route('admin.billing.invoice.print', $invoice) }}" target="_blank" rel="noopener" class="btn btn-admin">
                <i class="bi bi-printer me-1"></i> Print invoice
            </a>
        </div>
    </div>

    <div class="stat-grid three">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-receipt"></i></span>
            <div class="stat-body">
                <span class="stat-label">Invoice Total</span>
                <span class="stat-value">{{ money($invoice->total) }}</span>
                <span class="stat-note">{{ $invoice->items->count() }} delivered {{ \Illuminate\Support\Str::plural('order', $invoice->items->count()) }}</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-cash-coin"></i></span>
            <div class="stat-body">
                <span class="stat-label">Amount Paid</span>
                <span class="stat-value">{{ money($paidTotal) }}</span>
                <span class="stat-note">{{ $invoice->payments->count() }} {{ \Illuminate\Support\Str::plural('payment', $invoice->payments->count()) }} recorded</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon {{ $balance > 0 ? 'red' : 'green' }}"><i class="bi bi-wallet2"></i></span>
            <div class="stat-body">
                <span class="stat-label">Balance Due</span>
                <span class="stat-value">{{ money($balance) }}</span>
                <span class="stat-note">{{ $balance > 0 ? 'Payment still required' : 'Invoice fully paid' }}</span>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-list-check"></i> Invoice items</h2>
                        <p class="panel-subtitle">Delivered monthly orders included in this invoice.</p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-admin">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Order date</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->items as $item)
                                <tr>
                                    <td>
                                        @if($item->order)
                                            <a href="{{ route('admin.orders.show', $item->order) }}" class="cell-main">{{ $item->order->order_number }}</a>
                                            <span class="cell-sub">{{ $item->description }}</span>
                                        @else
                                            <span class="cell-main">{{ $item->description }}</span>
                                        @endif
                                    </td>
                                    <td class="cell-muted">{{ $item->order?->created_at?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-end cell-strong">{{ money($item->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="info-note">
                                <i class="bi bi-info-circle"></i>
                                <div>
                                    These orders are marked as included in this invoice and can no longer be edited or cancelled individually.
                                    Record a payment below to update the invoice and all linked orders.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="info-row">
                                <span>Orders total</span>
                                <strong>{{ money($invoice->orders_total) }}</strong>
                            </div>
                            <div class="info-row">
                                <span>Previous balance</span>
                                <strong>{{ money($invoice->previous_balance) }}</strong>
                            </div>
                            <div class="info-row total-row">
                                <span>Invoice total</span>
                                <strong>{{ money($invoice->total) }}</strong>
                            </div>
                            <div class="info-row">
                                <span>Paid</span>
                                <strong>{{ money($paidTotal) }}</strong>
                            </div>
                            <div class="info-row">
                                <span>Balance due</span>
                                <strong>{{ money($balance) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-cash-coin"></i> Invoice payments</h2>
                        <p class="panel-subtitle">Every payment applied to this invoice.</p>
                    </div>
                    <span class="badge {{ $invoice->statusBadgeClass() }}">{{ $invoice->statusLabel() }}</span>
                </div>

                @if($invoice->payments->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-wallet2"></i>
                        <h3>No payments yet</h3>
                        <p>Use the payment form to record a full or partial payment.</p>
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
                                @foreach($invoice->payments as $payment)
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

            @if($invoice->notes)
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-journal-text"></i> Invoice notes</h2>
                        </div>
                    </div>
                    <div class="panel-body">
                        <p class="mb-0" style="white-space:pre-line; font-size:.8rem; line-height:1.7;">{{ $invoice->notes }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-person"></i> Billed to</h2>
                    </div>
                    @if($invoice->customer)
                        <a href="{{ route('admin.customers.show', $invoice->customer) }}" class="btn btn-sm btn-soft">Profile</a>
                    @endif
                </div>
                <div class="panel-body">
                    <div class="info-row">
                        <span>Customer</span>
                        <strong>{{ $invoice->customer?->name ?? 'Deleted customer' }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Mobile</span>
                        <strong>{{ $invoice->customer?->phone ?? '—' }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Area</span>
                        <strong>{{ $invoice->customer?->area ?: '—' }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Billing month</span>
                        <strong>{{ $monthLabel }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Period</span>
                        <strong>{{ $invoice->period_start->format('d M') }} – {{ $invoice->period_end->format('d M Y') }}</strong>
                    </div>
                    <div class="info-row">
                        <span>Due date</span>
                        <strong>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</strong>
                    </div>

                    @if($invoice->customer?->address)
                        <div class="detail-box-admin mt-3">
                            <h4>Address</h4>
                            <p>{{ $invoice->customer->address }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-wallet2"></i> Record payment</h2>
                    </div>
                    <span class="badge {{ $balance > 0 ? 'badge-soft-warning' : 'badge-soft-success' }}">
                        {{ $balance > 0 ? money($balance).' due' : 'Paid' }}
                    </span>
                </div>
                <div class="panel-body">
                    @if($balance > 0)
                        <form method="POST" action="{{ route('admin.billing.invoice.payment', $invoice) }}">
                            @csrf
                            <div class="mb-2">
                                <label for="amount" class="form-label">Amount (PKR)</label>
                                <input type="number" class="form-control" id="amount" name="amount"
                                       min="1" max="{{ $balance }}" step="0.01"
                                       value="{{ old('amount', $balance) }}" required>
                            </div>
                            <div class="mb-2">
                                <label for="method" class="form-label">Payment method</label>
                                <select class="form-select" id="method" name="method" required>
                                    @foreach(\App\Models\Payment::methodLabels() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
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
                    @else
                        <div class="info-note">
                            <i class="bi bi-check2-circle"></i>
                            <div>This invoice is fully paid. No further payment is needed.</div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="panel">
                <div class="panel-body">
                    <div class="info-note warning">
                        <i class="bi bi-shield-lock"></i>
                        <div>
                            Payments are recorded manually by staff. Never enter card numbers, CVV codes, PINs or CNIC details
                            into the reference or notes fields.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
