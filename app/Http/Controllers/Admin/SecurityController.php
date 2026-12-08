<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminSecurityLog;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'event' => ['nullable', 'string', 'max:40'],
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = AdminSecurityLog::query()->latest('created_at');

        if (! empty($filters['event'])) {
            $query->where('event_type', $filters['event']);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhere('ip', 'like', "%{$search}%")
                    ->orWhere('admin_name', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $logs = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => AdminSecurityLog::count(),
            'failed_today' => AdminSecurityLog::where('event_type', 'login_failed')
                ->whereDate('created_at', today())->count(),
            'logins_today' => AdminSecurityLog::where('event_type', 'login_success')
                ->whereDate('created_at', today())->count(),
            'actions_today' => AdminSecurityLog::where('event_type', 'action')
                ->whereDate('created_at', today())->count(),
        ];

        return view('admin.security.index', compact('logs', 'filters', 'stats'));
    }
}
