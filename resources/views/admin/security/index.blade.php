@extends('layouts.admin')

@section('title', 'Security Log')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <span>Security log</span>
            </div>
            <h1>Security log</h1>
            <p>Admin logins, failed attempts and every change made from this panel. Passwords and tokens are never stored here.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-shield-lock me-1"></i> Security settings
            </a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-shield-check"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Records</span>
                <span class="stat-value">{{ number_format($stats['total']) }}</span>
                <span class="stat-note">Since logging started</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-exclamation-triangle"></i></span>
            <div class="stat-body">
                <span class="stat-label">Failed Logins Today</span>
                <span class="stat-value">{{ number_format($stats['failed_today']) }}</span>
                <span class="stat-note">Wrong password / disabled account</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-box-arrow-in-right"></i></span>
            <div class="stat-body">
                <span class="stat-label">Successful Logins Today</span>
                <span class="stat-value">{{ number_format($stats['logins_today']) }}</span>
                <span class="stat-note">Admin sign-ins</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon aqua"><i class="bi bi-pencil-square"></i></span>
            <div class="stat-body">
                <span class="stat-label">Changes Today</span>
                <span class="stat-value">{{ number_format($stats['actions_today']) }}</span>
                <span class="stat-note">Orders, products, billing, settings</span>
            </div>
        </div>
    </div>

    <div class="panel mb-3">
        <div class="panel-body">
            <form method="GET" action="{{ route('admin.security.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="security-event" class="form-label">Event</label>
                    <select class="form-select form-select-sm" id="security-event" name="event">
                        <option value="">All events</option>
                        @foreach(['login_failed' => 'Failed login', 'login_success' => 'Successful login', 'logout' => 'Sign out', 'action' => 'Admin action'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['event'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="security-search" class="form-label">Search</label>
                    <input type="search" class="form-control form-control-sm" id="security-search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Email, IP, admin or action">
                </div>
                <div class="col-md-2">
                    <label for="security-from" class="form-label">From</label>
                    <input type="date" class="form-control form-control-sm" id="security-from" name="date_from"
                           value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label for="security-to" class="form-label">To</label>
                    <input type="date" class="form-control form-control-sm" id="security-to" name="date_to"
                           value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-md-1 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-admin" title="Filter"><i class="bi bi-funnel"></i></button>
                </div>
            </form>
            <div class="mt-2">
                <a href="{{ route('admin.security.index') }}" class="btn btn-sm btn-soft">Clear filters</a>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-clock-history"></i> Security activity</h2>
                <p class="panel-subtitle">{{ $logs->total() }} {{ \Illuminate\Support\Str::plural('record', $logs->total()) }} found.</p>
            </div>
            <span class="badge badge-soft-secondary">Newest first</span>
        </div>

        @if($logs->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-shield-check"></i>
                <h3>No records yet</h3>
                <p>Login attempts and admin changes will appear here automatically.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Event</th>
                            <th>Admin / email</th>
                            <th>IP address</th>
                            <th>Action</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td>
                                    <span class="cell-main">{{ $log->created_at?->format('d M Y, h:i A') }}</span>
                                    <span class="cell-sub">{{ $log->created_at?->diffForHumans() }}</span>
                                </td>
                                <td><span class="badge {{ $log->eventBadgeClass() }}">{{ $log->eventLabel() }}</span></td>
                                <td>
                                    <span class="cell-main">{{ $log->admin_name ?: ($log->email ?: 'Guest') }}</span>
                                    @if($log->email && $log->admin_name !== $log->email)
                                        <span class="cell-sub">{{ $log->email }}</span>
                                    @endif
                                </td>
                                <td class="cell-muted">{{ $log->ip ?: '—' }}</td>
                                <td class="cell-muted">{{ $log->action ?: '—' }}</td>
                                <td>
                                    @if($log->details)
                                        <code class="small">{{ \Illuminate\Support\Str::limit($log->details, 90) }}</code>
                                    @else
                                        <span class="cell-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="pagination-info">Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }}</span>
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
