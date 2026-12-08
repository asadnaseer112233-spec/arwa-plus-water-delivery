@extends('layouts.admin')

@section('title', 'Edit '.$product->name)

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.products.index') }}">Products</a> <i class="bi bi-chevron-right"></i>
                <span>{{ $product->name }}</span>
            </div>
            <h1>Edit product</h1>
            <p>Update the price, description or availability of {{ $product->name }}.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Back to products
            </a>
        </div>
    </div>

    <div class="info-note mb-3">
        <i class="bi bi-lightning-charge"></i>
        <div>
            Price changes take effect immediately for new customer orders. Orders already placed keep their original price.
        </div>
    </div>

    @include('admin.products._form', [
        'product' => $product,
        'action' => route('admin.products.update', $product),
        'method' => 'PUT',
    ])
@endsection
