<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\MonthlyInvoice;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Show admin dashboard with stats, charts, and recent orders.
    public function index()
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth();

        $stats = [
            'total_orders' => Order::count(),
            'today_orders' => Order::whereDate('created_at', $today)->count(),
            'pending_orders' => Order::where('status', Order::STATUS_PENDING)->count(),
            'confirmed_orders' => Order::where('status', Order::STATUS_CONFIRMED)->count(),
            'delivered_orders' => Order::where('status', Order::STATUS_DELIVERED)->count(),
            'total_customers' => Customer::count(),
            'monthly_customers' => Customer::monthlyApproved()->count(),
            'pending_monthly_requests' => Customer::where('monthly_status', 'pending')->count(),
            'today_revenue' => (float) Order::where('status', Order::STATUS_DELIVERED)
                ->whereDate('delivered_at', $today)->sum('total'),
            'monthly_revenue' => (float) Order::where('status', Order::STATUS_DELIVERED)
                ->whereBetween('delivered_at', [$monthStart, now()])->sum('total'),
            'outstanding_payments' => $this->outstandingTotal(),
        ];

        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $recentOrders = Order::with('items')->latest()->take(8)->get();

        // Sales for the last seven days (delivered orders).
        $salesChart = collect(range(6, 0))->map(function ($daysAgo) {
            $date = now()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'date' => $date->format('d M'),
                'orders' => Order::whereDate('created_at', $date->toDateString())->count(),
                'sales' => (float) Order::where('status', Order::STATUS_DELIVERED)
                    ->whereDate('delivered_at', $date->toDateString())
                    ->sum('total'),
            ];
        });

        // Six month revenue trend.
        $monthlyChart = collect(range(5, 0))->map(function ($monthsAgo) {
            $date = now()->copy()->subMonths($monthsAgo);

            return [
                'label' => $date->format('M'),
                'sales' => (float) Order::where('status', Order::STATUS_DELIVERED)
                    ->whereBetween('delivered_at', [
                        $date->copy()->startOfMonth(),
                        $date->copy()->endOfMonth(),
                    ])
                    ->sum('total'),
            ];
        });

        $topProducts = Product::withSum([
            'orderItems as sold_quantity' => fn ($query) => $query->whereHas('order', fn ($q) => $q->where('status', '!=', Order::STATUS_CANCELLED)),
        ], 'quantity')->ordered()->get();

        return view('admin.dashboard', compact(
            'stats',
            'statusCounts',
            'recentOrders',
            'salesChart',
            'monthlyChart',
            'topProducts'
        ));
    }

    public static function outstandingTotal(): float
    {
        $ordersDue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereNull('monthly_invoice_id')
            ->where('payment_status', '!=', 'paid')
            ->withSum('payments', 'amount')
            ->get()
            ->sum(fn (Order $order) => max(0, (float) $order->total - (float) ($order->payments_sum_amount ?? 0)));

        $invoicesDue = MonthlyInvoice::where('status', '!=', 'paid')
            ->selectRaw('COALESCE(SUM(total - paid_amount),0) as due')
            ->value('due');

        return round(max(0, (float) $ordersDue) + max(0, (float) $invoicesDue), 2);
    }
}
