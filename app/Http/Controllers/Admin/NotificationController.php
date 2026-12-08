<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;

class NotificationController extends Controller
{
    public function index()
    {
        $pendingOrders = Order::with('items')
            ->where('status', Order::STATUS_PENDING)
            ->latest()
            ->paginate(15);

        $pendingMonthly = Customer::where('monthly_status', 'pending')->latest()->get();

        $unassigned = Order::with('items')
            ->whereIn('status', [Order::STATUS_CONFIRMED, Order::STATUS_OUT_FOR_DELIVERY])
            ->whereDoesntHave('assignment')
            ->latest()
            ->take(10)
            ->get();

        return view('admin.notifications', compact('pendingOrders', 'pendingMonthly', 'unassigned'));
    }
}
