@extends('layouts.admin')

@section('title', 'Products & Prices')

@php
    $activeProducts = $products->where('is_active', true);
    $priceRange = $products->isEmpty()
        ? null
        : money($products->min('price')).' – '.money($products->max('price'));
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i> <span>Products &amp; Prices</span>
            </div>
            <h1>Products &amp; prices</h1>
            <p>Change can sizes, prices and availability. Updates are live on the customer website immediately.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('products.index') }}" target="_blank" rel="noopener" class="btn btn-outline-admin">
                <i class="bi bi-box-arrow-up-right me-1"></i> View public page
            </a>
            <a href="{{ route('admin.products.create') }}" class="btn btn-admin">
                <i class="bi bi-plus-lg me-1"></i> Add product
            </a>
        </div>
    </div>

    <div class="stat-grid three">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-box-seam"></i></span>
            <div class="stat-body">
                <span class="stat-label">Products</span>
                <span class="stat-value">{{ number_format($products->count()) }}</span>
                <span class="stat-note">Total product records</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-check2-circle"></i></span>
            <div class="stat-body">
                <span class="stat-label">Available Online</span>
                <span class="stat-value">{{ number_format($activeProducts->count()) }}</span>
                <span class="stat-note">Visible in the order form</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon amber"><i class="bi bi-tag"></i></span>
            <div class="stat-body">
                <span class="stat-label">Current Price Range</span>
                <span class="stat-value" style="font-size:1.1rem;">{{ $priceRange ?: '—' }}</span>
                <span class="stat-note">Per can, before delivery charges</span>
            </div>
        </div>
    </div>

    <div class="info-note mb-3">
        <i class="bi bi-info-circle"></i>
        <div>
            Prices are copied onto each order when it is placed. Changing a price here will not alter past orders
            or unpaid invoices that were already generated.
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title"><i class="bi bi-droplet-half"></i> Water products</h2>
                <p class="panel-subtitle">Products are displayed in ascending display order, then by size.</p>
            </div>
            <span class="badge badge-soft-secondary">{{ $products->count() }} {{ \Illuminate\Support\Str::plural('product', $products->count()) }}</span>
        </div>

        @if($products->isEmpty())
            <div class="empty-admin">
                <i class="bi bi-droplet"></i>
                <h3>No products yet</h3>
                <p>Add your first water can so customers can place orders.</p>
                <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-admin mt-2">Add product</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Size</th>
                            <th>Price per can</th>
                            <th>Availability</th>
                            <th>Display order</th>
                            <th>Last updated</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $product)
                            <tr>
                                <td>
                                    <div class="customer-cell">
                                        <span class="table-product-thumb">
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                        </span>
                                        <div>
                                            <span class="cell-main">{{ $product->name }}</span>
                                            <span class="cell-sub">{{ $product->description ? \Illuminate\Support\Str::limit($product->description, 60) : 'No description' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-soft-aqua">{{ $product->size_litres }}L</span>
                                </td>
                                <td class="cell-strong">{{ money($product->price) }}</td>
                                <td>
                                    @if($product->is_active)
                                        <span class="badge badge-soft-success"><i class="bi bi-check2"></i> Available</span>
                                    @else
                                        <span class="badge badge-soft-danger"><i class="bi bi-x"></i> Hidden</span>
                                    @endif
                                </td>
                                <td class="cell-muted">{{ $product->sort_order }}</td>
                                <td class="cell-muted">
                                    {{ $product->updated_at->format('d M Y') }}
                                    <span class="cell-sub">{{ $product->updated_at->diffForHumans() }}</span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-admin" title="Edit product">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.products.availability', $product) }}"
                                              data-confirm="{{ $product->is_active ? 'Hide '.$product->name.' from the website? Customers will not be able to order it.' : 'Make '.$product->name.' available again?' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $product->is_active ? 'btn-danger-soft' : 'btn-aqua-admin' }}"
                                                    title="{{ $product->is_active ? 'Hide from website' : 'Make available' }}">
                                                <i class="bi {{ $product->is_active ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
