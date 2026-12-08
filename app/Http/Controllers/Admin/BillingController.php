<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MonthlyInvoice;
use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $invoiceQuery = MonthlyInvoice::with('customer')
            ->where('billing_month', $month)
            ->latest();

        if (! empty($validated['status'])) {
            $invoiceQuery->where('status', $validated['status']);
        }

        $invoices = $invoiceQuery->paginate(12)->withQueryString();

        // Build a summary for each approved monthly customer.
        $monthlyCustomers = Customer::monthlyApproved()
            ->orderBy('name')
            ->get()
            ->map(function (Customer $customer) use ($month, $monthStart, $monthEnd) {
                // Delivered monthly orders for the selected month.
                $deliveredOrders = $customer->orders()
                    ->where('status', Order::STATUS_DELIVERED)
                    ->where('payment_method', Order::PAYMENT_MONTHLY)
                    ->whereBetween('delivered_at', [$monthStart, $monthEnd]);

                $monthTotal = (float) $deliveredOrders->sum('total');
                $uninvoicedTotal = (float) (clone $deliveredOrders)->whereNull('monthly_invoice_id')->sum('total');
                $invoice = $customer->invoices()->where('billing_month', $month)->first();

                return [
                    'customer' => $customer,
                    'month_total' => $monthTotal,
                    'uninvoiced_total' => $uninvoicedTotal,
                    'invoice' => $invoice,
                    'outstanding' => $customer->outstandingBalance(),
                ];
            });

        $monthOptions = collect(range(0, 11))->map(fn ($i) => now()->copy()->subMonths($i)->format('Y-m'));

        $stats = [
            'outstanding' => \App\Http\Controllers\Admin\DashboardController::outstandingTotal(),
            'invoiced_this_month' => (float) MonthlyInvoice::where('billing_month', $month)->sum('total'),
            'collected_this_month' => (float) Payment::whereBetween('paid_at', [$monthStart->toDateString(), $monthEnd->toDateString()])->sum('amount'),
            'unpaid_invoices' => MonthlyInvoice::whereIn('status', ['unpaid', 'partial'])->count(),
        ];

        return view('admin.billing.index', compact('invoices', 'monthlyCustomers', 'month', 'monthOptions', 'stats', 'validated'));
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'billing_month' => ['required', 'date_format:Y-m'],
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);

        if (! $customer->isMonthlyApproved()) {
            return back()->with('error', 'This customer is not an approved monthly customer.');
        }

        if ($customer->invoices()->where('billing_month', $validated['billing_month'])->exists()) {
            return back()->with('error', 'An invoice already exists for this customer and month.');
        }

        $monthStart = Carbon::createFromFormat('Y-m', $validated['billing_month'])->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $orders = $customer->orders()
            ->with('items')
            ->where('status', Order::STATUS_DELIVERED)
            ->where('payment_method', Order::PAYMENT_MONTHLY)
            ->whereNull('monthly_invoice_id')
            ->whereBetween('delivered_at', [$monthStart, $monthEnd])
            ->get();

        if ($orders->isEmpty()) {
            return back()->with('error', 'There are no delivered, uninvoiced monthly orders for this customer in the selected month.');
        }

        $previousBalance = (float) $customer->invoices()
            ->where('status', '!=', 'paid')
            ->where('billing_month', '<', $validated['billing_month'])
            ->get()
            ->sum(fn (MonthlyInvoice $invoice) => $invoice->balanceDue());

        $ordersTotal = round((float) $orders->sum('total'), 2);

        // Create the invoice and attach orders in one transaction.
        $invoice = DB::transaction(function () use ($customer, $validated, $monthStart, $monthEnd, $orders, $ordersTotal, $previousBalance) {
            // Create the invoice record.
            $invoice = MonthlyInvoice::create([
                'invoice_number' => MonthlyInvoice::generateInvoiceNumber($validated['billing_month']),
                'customer_id' => $customer->id,
                'billing_month' => $validated['billing_month'],
                'period_start' => $monthStart->toDateString(),
                'period_end' => $monthEnd->toDateString(),
                'orders_total' => $ordersTotal,
                'previous_balance' => round($previousBalance, 2),
                'total' => $ordersTotal, // Invoice total is this month's delivered orders.
                'paid_amount' => 0,
                'status' => 'unpaid',
                'due_date' => $monthEnd->copy()->addDays(7)->toDateString(),
                'notes' => 'Monthly invoice generated from delivered orders.',
            ]);

            // Add one invoice line for each order.
            foreach ($orders as $order) {
                $itemNames = [];
                foreach ($order->items as $item) {
                    $itemNames[] = $item->quantity.' x '.$item->product_name;
                }
                $summary = implode(', ', $itemNames);

                $invoice->items()->create([
                    'order_id' => $order->id,
                    'description' => $order->order_number.' - '.$summary,
                    'amount' => $order->total,
                ]);
            }

            // Mark these orders as part of this invoice.
            $orderIds = $orders->pluck('id');
            $customer->orders()->whereIn('id', $orderIds)->update([
                'monthly_invoice_id' => $invoice->id,
            ]);

            return $invoice;
        });

        return redirect()->route('admin.billing.invoice', $invoice)
            ->with('success', 'Monthly invoice generated successfully.');
    }

    public function show(MonthlyInvoice $invoice)
    {
        $invoice->load(['customer', 'items.order', 'payments', 'orders.items']);

        return view('admin.billing.show', compact('invoice'));
    }

    public function recordPayment(Request $request, MonthlyInvoice $invoice)
    {
        $balance = $invoice->balanceDue();

        if ($balance <= 0) {
            return back()->with('error', 'This invoice is already fully paid.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$balance],
            'method' => ['required', Rule::in(array_keys(Payment::methodLabels()))],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.max' => 'The payment cannot be more than the outstanding balance of '.money($balance).'.',
        ]);

        DB::transaction(function () use ($invoice, $validated, $request) {
            Payment::create([
                'customer_id' => $invoice->customer_id,
                'monthly_invoice_id' => $invoice->id,
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'paid_at' => $validated['paid_at'],
                'notes' => $validated['notes'] ?? null,
                'received_by' => $request->user('admin')?->name,
            ]);

            $invoice->syncStatus();
        });

        return back()->with('success', 'Payment recorded and invoice balance updated.');
    }

    public function print(MonthlyInvoice $invoice)
    {
        $invoice->load(['customer', 'items', 'payments', 'orders.items']);

        return view('admin.billing.print', compact('invoice'));
    }

    public function payments(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', Rule::in(array_keys(Payment::methodLabels()))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Payment::with(['customer', 'order', 'invoice'])->latest('paid_at')->latest('id');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"))
                    ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_number', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['method'])) {
            $query->where('method', $filters['method']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('paid_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('paid_at', '<=', $filters['date_to']);
        }

        $payments = $query->paginate(20)->withQueryString();
        $total = (float) (clone $query)->sum('amount');

        return view('admin.billing.payments', compact('payments', 'filters', 'total'));
    }
}
