{{-- Admin customers list page --}}
@extends('layouts.admin')

@section('title', 'Customers')

@php $accountFilter = $filters['account'] ?? null; @endphp
@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Customers</span>
            </div>
            <h1>Customers</h1>
            <p>Every customer who placed an order or requested a monthly account.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.customers.create') }}" class="btn btn-admin">
                <i class="bi bi-person-plus me-1"></i> Add customer
            </a>
        </div>
    </div>

    <div class="stat-grid three">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-people"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Customers</span>
                <span class="stat-value">{{ number_format($stats['total']) }}</span>
                <span class="stat-note">Including walk-in and online customers</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-person-check"></i></span>
            <div class="stat-body">
                <span class="stat-label">Monthly Accounts</span>
                <span class="stat-value">{{ number_format($stats['monthly']) }}</span>
                <span class="stat-note">Approved for monthly billing</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-hourglass-split"></i></span>
            <div class="stat-body">
                <span class="stat-label">Pending Requests</span>
                <span class="stat-value">{{ number_format($stats['pending']) }}</span>
                <span class="stat-note">
                    <a href="{{ route('admin.customers.index', ['account' => 'pending']) }}">Review requests</a>
                </span>
            </div>
        </div>
    </div>

    <div class="filter-bar">
        <form method="GET" action="{{ route('admin.customers.index') }}">
            <div class="filter-field wide">
                <label for="search">Search</label>
                <input type="search" class="form-control form-control-sm" id="search" name="search"
                       value="{{ $filters['search'] ?? '' }}" placeholder="Name, mobile number or area">
            </div>
            <div class="filter-field">
                <label for="account">Account type</label>
                <select class="form-select form-select-sm" id="account" name="account">
                    <option value="">All customers</option>
                    <option value="regular" @selected($accountFilter === 'regular')>Regular</option>
                    <option value="monthly" @selected($accountFilter === 'monthly')>Approved monthly</option>
                    <option value="pending" @selected($accountFilter === 'pending')>Pending monthly request</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-sm btn-admin"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-soft">Clear</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-person-lines-fill"></i> Customer directory</h2>
                <p class="panel-subtitle">{{ $customers->total() }} {{ \Illuminate\Support\Str::plural('customer', $customers->total()) }} found.</p>
            </div>
            <span class="badge badge-soft-secondary">Newest first</span>
        </div>

        @if($customers->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-people"></i>
                <h3>No customers found</h3>
                <p>Customers are created automatically when an order is placed, or you can add one manually.</p>
                <a href="{{ route('admin.customers.create') }}" class="btn btn-sm btn-admin mt-2">Add customer</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Area</th>
                            <th>Account</th>
                            <th>Orders</th>
                            <th>Purchases</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($customers as $customer)
                            @php
                                $initials = \Illuminate\Support\Str::of($customer->name)->explode(' ')->filter()->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))->take(2)->implode('');
                            @endphp
                            <tr>
                                <td>
                                    <div class="customer-cell">
                                        <span class="avatar-circle">{{ $initials ?: 'CU' }}</span>
                                        <div>
                                            <a href="{{ route('admin.customers.show', $customer) }}" class="cell-main">{{ $customer->name }}</a>
                                            <span class="cell-sub">{{ $customer->phone }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="cell-muted">{{ $customer->area ?: '—' }}</td>
                                <td>
                                    @if($customer->monthly_status === 'approved')
                                        <span class="account-badge monthly"><i class="bi bi-check2-circle"></i> Monthly</span>
                                    @elseif($customer->monthly_status === 'pending')
                                        <span class="account-badge pending"><i class="bi bi-hourglass"></i> Pending</span>
                                    @elseif($customer->monthly_status === 'rejected')
                                        <span class="account-badge">Monthly rejected</span>
                                    @else
                                        <span class="account-badge">Regular</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="cell-main">{{ number_format($customer->orders_count) }}</span>
                                    <span class="cell-sub">{{ \Illuminate\Support\Str::plural('order', $customer->orders_count) }}</span>
                                </td>
                                <td class="cell-strong">{{ money($customer->purchases_total ?? 0) }}</td>
                                <td>
                                    @if($customer->is_active)
                                        <span class="badge badge-soft-success">Active</span>
                                    @else
                                        <span class="badge badge-soft-danger">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-admin" title="View customer">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-sm btn-soft" title="Edit customer">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        @if($customer->monthly_status === 'pending')
                                            <form method="POST" action="{{ route('admin.customers.monthly', $customer) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-sm btn-aqua-admin" title="Approve monthly account">
                                                    <i class="bi bi-check2"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.customers.monthly', $customer) }}"
                                                  data-confirm="Reject the monthly account request from {{ $customer->name }}?">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-sm btn-danger-soft" title="Reject monthly account">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="panel-foot d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="pagination-info">Showing {{ $customers->firstItem() }}–{{ $customers->lastItem() }} of {{ $customers->total() }}</span>
                {{ $customers->links() }}
            </div>
        @endif
    </div>
@endsection
