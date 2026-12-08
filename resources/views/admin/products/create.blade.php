@extends('layouts.admin')

@section('title', 'Add Product')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.products.index') }}">Products</a> <i class="bi bi-chevron-right"></i>
                <span>Add product</span>
            </div>
            <h1>Add a product</h1>
            <p>Create a new water can size or bottle for the customer website.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Back to products
            </a>
        </div>
    </div>

    @include('admin.products._form', [
        'product' => null,
        'action' => route('admin.products.store'),
        'method' => 'POST',
    ])
@endsection
