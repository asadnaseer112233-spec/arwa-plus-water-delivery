@extends('layouts.admin')

@section('title', 'Notifications')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Notifications</span>
            </div>
            <h1>Notifications</h1>
            <p>Orders, monthly account requests and deliveries that need your attention.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-outline-admin">
                <i class="bi bi-receipt me-1"></i> Pending orders
            </a>
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-admin">
                <i class="bi bi-truck me-1"></i> Delivery board
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-hourglass-split"></i> Pending orders</h2>
                        <p class="panel-subtitle">{{ $pendingOrders->total() }} {{ \Illuminate\Support\Str::plural('order', $pendingOrders->total()) }} waiting for confirmation.</p>
                    </div>
                    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-sm btn-soft">Open queue</a>
                </div>

                @if($pendingOrders->isEmpty())
                    <div class="empty-admin">
                        <i class="bi bi-check2-circle"></i>
                        <h3>All caught up</h3>
                        <p>There are no pending orders right now.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Placed</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingOrders as $order)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->order_number }}</a>
                                            <span class="cell-sub">
                                                {{ $order->items->sum('quantity') }} cans · {{ $order->paymentMethodLabel() }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="cell-main">{{ $order->customer_name }}</span>
                                            <span class="cell-sub">{{ $order->customer_phone }} · {{ $order->area }}</span>
                                        </td>
                                        <td class="cell-strong">{{ money($order->total) }}</td>
                                        <td class="cell-muted">
                                            {{ $order->created_at->diffForHumans() }}
                                            <span class="cell-sub">{{ $order->created_at->format('d M, h:i A') }}</span>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-admin">
                                                    Review <i class="bi bi-arrow-right ms-1"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="pagination-info">Showing {{ $pendingOrders->firstItem() }}–{{ $pendingOrders->lastItem() }} of {{ $pendingOrders->total() }}</span>
                        {{ $pendingOrders->links() }}
                    </div>
                @endif
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-person-badge"></i> Unassigned deliveries</h2>
                        <p class="panel-subtitle">Confirmed or out-for-delivery orders without a rider.</p>
                    </div>
                    <span class="badge badge-soft-warning">{{ $unassigned->count() }} shown</span>
                </div>

                @if($unassigned->isEmpty())
                    <div class="empty-admin">
                        <i class="bi bi-truck"></i>
                        <h3>Every delivery has a rider</h3>
                        <p>Confirmed orders without an assignment will appear here.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Area</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($unassigned as $order)
                                    <tr>
                                        <td class="cell-strong">{{ $order->order_number }}</td>
                                        <td>
                                            <span class="cell-main">{{ $order->customer_name }}</span>
                                            <span class="cell-sub">{{ $order->customer_phone }}</span>
                                        </td>
                                        <td class="cell-muted">{{ $order->area }}</td>
                                        <td><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                                        <td>
                                            <div class="table-actions">
                                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-admin">Assign rider</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-person-check"></i> Monthly requests</h2>
                        <p class="panel-subtitle">Approve customers before they can order on account.</p>
                    </div>
                </div>

                @if($pendingMonthly->isEmpty())
                    <div class="empty-admin py-4">
                        <i class="bi bi-check2-circle"></i>
                        <h3>No requests</h3>
                        <p>New monthly account requests will appear here.</p>
                    </div>
                @else
                    <div class="panel-body">
                        @foreach($pendingMonthly as $customer)
                            <div class="detail-box-admin mb-3">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold" style="font-size:.86rem;">{{ $customer->name }}</div>
                                        <div class="small text-muted">{{ $customer->phone }}</div>
                                    </div>
                                    <span class="badge badge-soft-warning">Pending</span>
                                </div>
                                <div class="small text-muted mt-2">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $customer->area ?: 'Area not provided' }}
                                </div>

                                <div class="d-flex gap-2 mt-3">
                                    <form method="POST" action="{{ route('admin.customers.monthly', $customer) }}" class="flex-grow-1">
                                        @csrf
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-sm btn-admin w-100">
                                            <i class="bi bi-check2 me-1"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.customers.monthly', $customer) }}" class="flex-grow-1"
                                          data-confirm="Reject the monthly account request from {{ $customer->name }}?">
                                        @csrf
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-sm btn-danger-soft w-100">
                                            <i class="bi bi-x-lg me-1"></i> Reject
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach

                        <a href="{{ route('admin.customers.index', ['account' => 'pending']) }}" class="btn btn-sm btn-outline-admin w-100">
                            View all monthly requests
                        </a>
                    </div>
                @endif
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-bell"></i> How alerts work</h2>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="info-note">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            These notifications are generated live from the database. No external push service is configured,
                            so the badge updates whenever you open or refresh the admin panel.
                        </div>
                    </div>
                    <div class="info-note mt-2">
                        <i class="bi bi-envelope"></i>
                        <div>
                            This version does not send automatic email alerts. The notification contact email is stored
                            in Business Settings for reference. In-panel notifications work without any external service.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
