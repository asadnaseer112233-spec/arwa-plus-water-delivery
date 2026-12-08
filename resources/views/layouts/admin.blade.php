{{-- Main layout for admin panel pages (sidebar + topbar + content area) --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · {{ $navBusiness['name'] ?? 'ARWA PLUS' }} Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v=logo-20261118">
    @stack('styles')
</head>
<body class="admin-body">
    @php
        $adminUser = auth('admin')->user();
        $initials = \Illuminate\Support\Str::of($adminUser->name ?? 'Admin')
            ->explode(' ')
            ->filter()
            ->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))
            ->take(2)
            ->implode('');
        $customersActive = request()->routeIs('admin.customers.*') && request('account') !== 'pending';
        $pendingMonthlyActive = request()->routeIs('admin.customers.index') && request('account') === 'pending';
        $billingActive = request()->routeIs('admin.billing.index', 'admin.billing.invoice', 'admin.billing.invoice.print');
        $notificationTotal = ($pendingOrderCount ?? 0) + ($pendingMonthlyCount ?? 0);
    @endphp

    <aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <img src="{{ asset('assets/images/logo-wide.png') }}" alt="{{ $navBusiness['name'] ?? 'ARWA PLUS' }} logo">
            <div>
                <strong>{{ $navBusiness['name'] ?? 'ARWA PLUS' }}</strong>
                <span>Admin Panel</span>
            </div>
        </a>

        <nav class="admin-nav">
            <div class="admin-nav-label">Overview</div>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('admin.notifications') }}" class="{{ request()->routeIs('admin.notifications') ? 'active' : '' }}">
                <i class="bi bi-bell"></i> Notifications
                @if($notificationTotal > 0)
                    <span class="nav-count alert">{{ $notificationTotal }}</span>
                @endif
            </a>

            <div class="admin-nav-label">Operations</div>
            <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Orders
                @if(($pendingOrderCount ?? 0) > 0)
                    <span class="nav-count">{{ $pendingOrderCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.deliveries.index') }}" class="{{ request()->routeIs('admin.deliveries.index') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Deliveries
            </a>
            <a href="{{ route('admin.deliveries.personnel') }}" class="{{ request()->routeIs('admin.deliveries.personnel') ? 'active' : '' }}">
                <i class="bi bi-person-badge"></i> Delivery Riders
            </a>
            <a href="{{ route('admin.dispatch-history.index') }}" class="{{ request()->routeIs('admin.dispatch-history.*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> Dispatch History
            </a>

            <div class="admin-nav-label">People</div>
            <a href="{{ route('admin.customers.index') }}" class="{{ $customersActive ? 'active' : '' }}">
                <i class="bi bi-people"></i> Customers
            </a>
            <a href="{{ route('admin.customers.index', ['account' => 'pending']) }}" class="{{ $pendingMonthlyActive ? 'active' : '' }}">
                <i class="bi bi-hourglass-split"></i> Monthly Requests
                @if(($pendingMonthlyCount ?? 0) > 0)
                    <span class="nav-count alert">{{ $pendingMonthlyCount }}</span>
                @endif
            </a>

            <div class="admin-nav-label">Catalogue</div>
            <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                <i class="bi bi-droplet-half"></i> Products &amp; Prices
            </a>

            <div class="admin-nav-label">Billing</div>
            <a href="{{ route('admin.billing.index') }}" class="{{ $billingActive ? 'active' : '' }}">
                <i class="bi bi-file-earmark-text"></i> Invoices
            </a>
            <a href="{{ route('admin.billing.payments') }}" class="{{ request()->routeIs('admin.billing.payments') ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i> Payments
            </a>

            <div class="admin-nav-label">Insights</div>
            <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                <i class="bi bi-graph-up-arrow"></i> Reports
            </a>

            <div class="admin-nav-label">Settings</div>
            <a href="{{ route('admin.security.index') }}" class="{{ request()->routeIs('admin.security.*') ? 'active' : '' }}">
                <i class="bi bi-shield-lock"></i> Security Log
            </a>
            <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.index') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i> Business Settings
            </a>
            <a href="{{ route('admin.settings.account') }}" class="{{ request()->routeIs('admin.settings.account*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i> My Account
            </a>
        </nav>

        <div class="admin-sidebar-foot">
            <div class="admin-user">
                <span class="avatar">{{ $initials ?: 'AD' }}</span>
                <div class="min-w-0">
                    <strong>{{ $adminUser->name ?? 'Administrator' }}</strong>
                    <span>{{ $adminUser->email ?? '' }}</span>
                </div>
            </div>
            <div class="admin-sidebar-links">
                <a href="{{ route('home') }}" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-up-right"></i> Website
                </a>
                <form method="POST" action="{{ route('admin.logout') }}" class="flex-grow-1 d-flex">
                    @csrf
                    <button type="submit" class="w-100">
                        <i class="bi bi-box-arrow-right"></i> Sign out
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-label="Open navigation">
                <i class="bi bi-list"></i>
            </button>

            <form method="GET" action="{{ route('admin.orders.index') }}" class="topbar-search" role="search">
                <i class="bi bi-search"></i>
                <input type="search"
                       name="search"
                       value="{{ request()->routeIs('admin.orders.index') ? request('search') : '' }}"
                       placeholder="Search order ID, customer name or mobile number"
                       aria-label="Search orders">
            </form>

            <div class="topbar-actions">
                <a href="{{ route('admin.notifications') }}" class="topbar-icon" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    @if($notificationTotal > 0)
                        <span class="notif-dot">{{ $notificationTotal > 99 ? '99+' : $notificationTotal }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.settings.account') }}" class="topbar-profile">
                    <span class="avatar">{{ $initials ?: 'AD' }}</span>
                    <span class="d-none d-md-block">
                        <strong>{{ $adminUser->name ?? 'Administrator' }}</strong>
                        <span>{{ ucfirst($adminUser->role ?? 'admin') }}</span>
                    </span>
                </a>
            </div>
        </header>

        <main class="admin-content">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="admin-footer">
            <span>&copy; {{ now()->year }} {{ $navBusiness['name'] ?? 'ARWA PLUS' }} · Admin Panel</span>
            <span>Signed in as {{ $adminUser->email ?? 'admin' }}</span>
        </footer>
    </div>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
