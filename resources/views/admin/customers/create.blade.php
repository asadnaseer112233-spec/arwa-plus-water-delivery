@extends('layouts.admin')

@section('title', 'Add Customer')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.customers.index') }}">Customers</a> <i class="bi bi-chevron-right"></i>
                <span>Add customer</span>
            </div>
            <h1>Add a customer</h1>
            <p>Create a customer record for phone orders, walk-in requests or monthly accounts.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Back to customers
            </a>
        </div>
    </div>

    @include('admin.customers._form', [
        'customer' => null,
        'action' => route('admin.customers.store'),
        'method' => 'POST',
    ])
@endsection
