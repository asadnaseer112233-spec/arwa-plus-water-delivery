@php
    $biz = \App\Models\Setting::business();
    $monthLabel = \Carbon\Carbon::createFromFormat('Y-m', $invoice->billing_month)->format('F Y');
    $paidTotal = (float) $invoice->payments->sum('amount');
    $balance = $invoice->balanceDue();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $invoice->invoice_number }} · {{ $biz['name'] }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v=logo-20261118">
    <style>
        body { background: #eef6fa; padding: 24px 0; }
        .invoice-shell { box-shadow: 0 18px 50px rgba(9, 56, 85, .12); border: 1px solid #dceef6; border-radius: 16px; }
        .invoice-toolbar { max-width: 860px; margin: 0 auto 14px; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-shell { box-shadow: none; border: 0; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="invoice-toolbar no-print">
        <a href="{{ route('admin.billing.invoice', $invoice) }}" class="btn btn-outline-admin">
            <i class="bi bi-arrow-left me-1"></i> Back to invoice
        </a>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-admin" onclick="window.close()">
                <i class="bi bi-x-lg me-1"></i> Close
            </button>
            <button type="button" class="btn btn-admin" data-print>
                <i class="bi bi-printer me-1"></i> Print invoice
            </button>
        </div>
    </div>

    <div class="invoice-page invoice-shell">
        <div class="invoice-head">
            <div class="invoice-brand">
                <img src="{{ asset('assets/images/logo-wide.png') }}" alt="{{ $biz['name'] }} logo">
                <div>
                    <strong>{{ $biz['name'] }}</strong>
                    <span>{{ $biz['address'] }}</span>
                    @if($biz['phone'])
                        <span>{{ $biz['phone'] }}</span>
                    @endif
                    @if($biz['email'])
                        <span>{{ $biz['email'] }}</span>
                    @endif
                </div>
            </div>
            <div class="invoice-meta">
                <h1>MONTHLY INVOICE</h1>
                <p>
                    <strong>{{ $invoice->invoice_number }}</strong><br>
                    Billing month: {{ $monthLabel }}<br>
                    Issued: {{ $invoice->created_at->format('d M Y') }}<br>
                    Due: {{ $invoice->due_date?->format('d M Y') ?? '—' }}
                </p>
            </div>
        </div>

        <div class="invoice-parties">
            <div>
                <h4>Billed to</h4>
                <p>
                    <strong>{{ $invoice->customer?->name ?? 'Deleted customer' }}</strong><br>
                    @if($invoice->customer?->phone) {{ $invoice->customer->phone }}<br> @endif
                    @if($invoice->customer?->area) {{ $invoice->customer->area }}<br> @endif
                    @if($invoice->customer?->address) {{ $invoice->customer->address }} @endif
                </p>
            </div>
            <div>
                <h4>Invoice details</h4>
                <p>
                    Service period: {{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}<br>
                    Account type: Monthly water delivery<br>
                    Status: {{ $invoice->statusLabel() }}<br>
                    Prepared by: {{ $invoice->created_at->format('h:i A') }}
                </p>
            </div>
        </div>

        <table class="invoice-table">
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
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->order?->created_at?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end">{{ money($item->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="invoice-totals">
            <div class="row-line">
                <span>Orders total</span>
                <strong>{{ money($invoice->orders_total) }}</strong>
            </div>
            <div class="row-line">
                <span>Previous unpaid balance</span>
                <strong>{{ money($invoice->previous_balance) }}</strong>
            </div>
            <div class="row-line total">
                <span>Invoice total</span>
                <strong>{{ money($invoice->total) }}</strong>
            </div>
            <div class="row-line">
                <span>Paid to date</span>
                <strong>{{ money($paidTotal) }}</strong>
            </div>
            <div class="row-line">
                <span>Balance due</span>
                <strong>{{ money($balance) }}</strong>
            </div>
        </div>

        @if($invoice->previous_balance > 0)
            <div class="invoice-note">
                <strong>Note:</strong> the previous unpaid balance of {{ money($invoice->previous_balance) }} is shown for reference
                and remains on its original invoice. It is not added again to this invoice total, so the account is never double-charged.
            </div>
        @endif

        @if($invoice->payments->isNotEmpty())
            <div class="invoice-note">
                <strong>Payments received:</strong>
                @foreach($invoice->payments as $payment)
                    {{ $payment->paid_at->format('d M Y') }} · {{ \App\Models\Payment::methodLabels()[$payment->method] ?? $payment->method }} · {{ money($payment->amount) }}@if($payment->reference) ({{ $payment->reference }})@endif{{ $loop->last ? '' : '; ' }}
                @endforeach
            </div>
        @endif

        <div class="invoice-foot">
            <span>
                Thank you for choosing {{ $biz['name'] }}.
                @if($biz['phone']) For billing questions call {{ $biz['phone'] }}. @endif
            </span>
            <span>Computer-generated invoice · {{ now()->format('d M Y, h:i A') }}</span>
        </div>
    </div>

    <script src="{{ asset('assets/js/admin.js') }}"></script>
</body>
</html>
