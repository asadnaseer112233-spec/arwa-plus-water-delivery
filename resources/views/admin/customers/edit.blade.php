@extends('layouts.admin')

@section('title', 'Edit '.$customer->name)

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.customers.index') }}">Customers</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a>
                <i class="bi bi-chevron-right"></i> <span>Edit</span>
            </div>
            <h1>Edit customer</h1>
            <p>Update contact details, account type or monthly billing status.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Back to profile
            </a>
        </div>
    </div>

    @if($customer->monthly_status === 'pending')
        <div class="alert alert-warning">
            <i class="bi bi-hourglass-split me-1"></i>
            This customer has a pending monthly account request. Approving it here makes monthly billing available immediately.
        </div>
    @endif

    @include('admin.customers._form', [
        'customer' => $customer,
        'action' => route('admin.customers.update', $customer),
        'method' => 'PUT',
    ])
@endsection
