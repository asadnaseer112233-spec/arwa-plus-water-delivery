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

class ReportController extends Controller
{
    // Show reports page with sales, products, customers, payments, and outstanding balances.
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $ordersBase = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $summary = [
            'orders' => (clone $ordersBase)->count(),
            'gross_sales' => (float) (clone $ordersBase)->sum('total'),
            'delivered_revenue' => (float) Order::where('status', Order::STATUS_DELIVERED)
                ->whereBetween('delivered_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                ->sum('total'),
            'cans_sold' => (int) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', '!=', Order::STATUS_CANCELLED)
                ->whereBetween('orders.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                ->sum('order_items.quantity'),
            'collected' => (float) Payment::whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])->sum('amount'),
            'outstanding' => DashboardController::outstandingTotal(),
        ];

        $summary['average_order'] = $summary['orders'] > 0
            ? round($summary['gross_sales'] / $summary['orders'], 2)
            : 0;

        $daily = DB::table('orders')
            ->selectRaw('DATE(created_at) as sale_date, COUNT(*) as orders, SUM(total) as revenue')
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupByRaw('DATE(created_at)')
            ->orderByDesc('sale_date')
            ->get();

        $products = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('orders.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->get();

        $customers = DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->selectRaw('customers.id, customers.name, customers.phone, customers.area, COUNT(orders.id) as order_count, SUM(orders.total) as total_purchases, MAX(orders.created_at) as last_order')
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('orders.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('customers.id', 'customers.name', 'customers.phone', 'customers.area')
            ->orderByDesc('total_purchases')
            ->get();

        $paymentReport = DB::table('payments')
            ->selectRaw('method, COUNT(*) as payment_count, SUM(amount) as total')
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->groupBy('method')
            ->get();

        $invoices = MonthlyInvoice::with('customer')
            ->whereBetween('period_start', [$from->toDateString(), $to->toDateString()])
            ->latest('billing_month')
            ->get();

        $outstandingCustomers = Customer::query()
            ->where(function ($q) {
                $q->whereHas('orders', fn ($oq) => $oq->where('status', '!=', Order::STATUS_CANCELLED)->where('payment_status', '!=', 'paid')->whereNull('monthly_invoice_id'))
                    ->orWhereHas('invoices', fn ($iq) => $iq->where('status', '!=', 'paid'));
            })
            ->get()
            ->map(fn (Customer $customer) => [
                'customer' => $customer,
                'outstanding' => $customer->outstandingBalance(),
            ])
            ->filter(fn ($row) => $row['outstanding'] > 0)
            ->sortByDesc('outstanding')
            ->values();

        $quick = [
            'today' => (float) Order::where('status', Order::STATUS_DELIVERED)->whereDate('delivered_at', today())->sum('total'),
            'week' => (float) Order::where('status', Order::STATUS_DELIVERED)->whereBetween('delivered_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('total'),
            'month' => (float) Order::where('status', Order::STATUS_DELIVERED)->whereBetween('delivered_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total'),
        ];

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'daily' => $daily,
            'products' => $products,
            'customers' => $customers,
            'paymentReport' => $paymentReport,
            'invoices' => $invoices,
            'outstandingCustomers' => $outstandingCustomers,
            'quick' => $quick,
        ]);
    }

    // Export selected report as CSV file.
    public function export(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['sales', 'products', 'customers', 'payments', 'outstanding'])],
        ]);

        [$from, $to] = $this->range($request);
        $type = $validated['type'];
        $filename = 'arwa-plus-'.$type.'-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($type, $from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

            if ($type === 'sales') {
                fputcsv($out, ['Order ID', 'Date', 'Customer', 'Phone', 'Area', 'Items', 'Subtotal', 'Delivery', 'Total', 'Payment Method', 'Payment Status', 'Order Status']);

                Order::with('items')
                    ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                    ->orderBy('created_at')
                    ->chunk(200, function ($orders) use ($out) {
                        foreach ($orders as $order) {
                            fputcsv($out, [
                                $order->order_number,
                                $order->created_at->format('Y-m-d H:i'),
                                $order->customer_name,
                                $order->customer_phone,
                                $order->area,
                                $order->items->map(fn ($item) => $item->quantity.' x '.$item->product_name)->implode('; '),
                                number_format((float) $order->subtotal, 2, '.', ''),
                                number_format((float) $order->delivery_charge, 2, '.', ''),
                                number_format((float) $order->total, 2, '.', ''),
                                $order->paymentMethodLabel(),
                                $order->paymentStatusLabel(),
                                $order->statusLabel(),
                            ]);
                        }
                    });
            }

            if ($type === 'products') {
                fputcsv($out, ['Product', 'Cans Sold', 'Revenue (PKR)']);

                $rows = DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->selectRaw('order_items.product_name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as revenue')
                    ->where('orders.status', '!=', Order::STATUS_CANCELLED)
                    ->whereBetween('orders.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                    ->groupBy('order_items.product_name')
                    ->get();

                foreach ($rows as $row) {
                    fputcsv($out, [$row->product_name, $row->quantity, number_format((float) $row->revenue, 2, '.', '')]);
                }
            }

            if ($type === 'customers') {
                fputcsv($out, ['Customer', 'Phone', 'Area', 'Orders', 'Total Purchases (PKR)', 'Outstanding (PKR)']);

                Customer::withCount(['orders' => fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)])
                    ->orderBy('name')
                    ->chunk(100, function ($customers) use ($out) {
                        foreach ($customers as $customer) {
                            fputcsv($out, [
                                $customer->name,
                                $customer->phone,
                                $customer->area,
                                $customer->orders_count,
                                number_format($customer->totalPurchases(), 2, '.', ''),
                                number_format($customer->outstandingBalance(), 2, '.', ''),
                            ]);
                        }
                    });
            }

            if ($type === 'payments') {
                fputcsv($out, ['Payment Date', 'Customer', 'Phone', 'Reference', 'Method', 'Amount (PKR)', 'Received By']);

                Payment::with('customer')
                    ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
                    ->orderBy('paid_at')
                    ->chunk(200, function ($payments) use ($out) {
                        foreach ($payments as $payment) {
                            fputcsv($out, [
                                $payment->paid_at->format('Y-m-d'),
                                $payment->customer?->name,
                                $payment->customer?->phone,
                                $payment->order?->order_number ?? $payment->invoice?->invoice_number,
                                Payment::methodLabels()[$payment->method] ?? $payment->method,
                                number_format((float) $payment->amount, 2, '.', ''),
                                $payment->received_by,
                            ]);
                        }
                    });
            }

            if ($type === 'outstanding') {
                fputcsv($out, ['Customer', 'Phone', 'Account Type', 'Outstanding (PKR)']);

                Customer::where(function ($q) {
                    $q->whereHas('orders', fn ($oq) => $oq->where('status', '!=', Order::STATUS_CANCELLED)->where('payment_status', '!=', 'paid')->whereNull('monthly_invoice_id'))
                        ->orWhereHas('invoices', fn ($iq) => $iq->where('status', '!=', 'paid'));
                })->orderBy('name')->chunk(100, function ($customers) use ($out) {
                    foreach ($customers as $customer) {
                        $due = $customer->outstandingBalance();
                        if ($due > 0) {
                            fputcsv($out, [$customer->name, $customer->phone, $customer->account_type, number_format($due, 2, '.', '')]);
                        }
                    }
                });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $from = isset($validated['date_from'])
            ? Carbon::parse($validated['date_from'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $to = isset($validated['date_to'])
            ? Carbon::parse($validated['date_to'])->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }
}
