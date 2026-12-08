<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DispatchLog;
use Illuminate\Http\Request;

class DispatchHistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'rider' => ['nullable', 'string', 'max:120'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = DispatchLog::with('order')->latest('dispatched_at');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('rider_name', 'like', "%{$search}%")
                    ->orWhere('dispatched_by', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['rider'])) {
            $query->where('rider_name', $filters['rider']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('dispatched_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('dispatched_at', '<=', $filters['date_to']);
        }

        $logs = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => DispatchLog::count(),
            'today' => DispatchLog::whereDate('dispatched_at', today())->count(),
            'orders' => DispatchLog::distinct('order_id')->count('order_id'),
            'riders' => DispatchLog::distinct('rider_name')->count('rider_name'),
        ];

        $riders = DispatchLog::query()
            ->select('rider_name')
            ->distinct()
            ->orderBy('rider_name')
            ->pluck('rider_name');

        return view('admin.dispatch-history.index', compact('logs', 'filters', 'stats', 'riders'));
    }
}
