@php
    $editing = isset($product) && $product;
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if(($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-droplet-half"></i> Product details</h2>
                        <p class="panel-subtitle">The name, size and price shown on the customer website.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="name" class="form-label">Product name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $product?->name) }}"
                                   minlength="3" maxlength="120" placeholder="e.g. 19 Litre Water Can" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="size_litres" class="form-label">Size (litres)</label>
                            <div class="input-group">
                                <input type="number" class="form-control @error('size_litres') is-invalid @enderror"
                                       id="size_litres" name="size_litres"
                                       value="{{ old('size_litres', $product?->size_litres) }}"
                                       min="1" max="100" step="1" required>
                                <span class="input-group-text">L</span>
                                @error('size_litres')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="price" class="form-label">Price per can (PKR)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rs.</span>
                                <input type="number" class="form-control @error('price') is-invalid @enderror"
                                       id="price" name="price" value="{{ old('price', $product?->price) }}"
                                       min="1" max="100000" step="0.01" required>
                                @error('price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">This price is used for new orders immediately after saving.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="sort_order" class="form-label">Display order</label>
                            <input type="number" class="form-control @error('sort_order') is-invalid @enderror"
                                   id="sort_order" name="sort_order"
                                   value="{{ old('sort_order', $product?->sort_order ?? 0) }}"
                                   min="0" max="999" step="1">
                            @error('sort_order')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Lower numbers appear first. Products with the same order are sorted by size.</div>
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Description <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description" name="description" rows="4" maxlength="1000"
                                      placeholder="Short description shown to customers">{{ old('description', $product?->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-image"></i> Product image</h2>
                        <p class="panel-subtitle">Optional. Use a transparent PNG or WebP for best results.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-3">
                            <div class="detail-box-admin text-center">
                                @if($editing)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                         style="max-width:100%; height:110px; object-fit:contain;">
                                @else
                                    <i class="bi bi-image" style="font-size:2.4rem; color:#a9dbe8;"></i>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-9">
                            <label for="image" class="form-label">
                                {{ $editing ? 'Replace image' : 'Upload image' }}
                                <span class="text-muted fw-normal">(optional)</span>
                            </label>
                            <input type="file" class="form-control @error('image') is-invalid @enderror"
                                   id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                            @error('image')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">JPG, PNG or WebP up to 2 MB. {{ $editing ? 'Leave empty to keep the current image.' : 'If no image is uploaded, the default can illustration is used.' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel" style="position: sticky; top: 86px;">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-eye"></i> Availability</h2>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                               @checked(old('is_active', $product?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Available for ordering on the website</label>
                    </div>

                    <div class="info-note warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <div>
                            At least one product must remain available. A product already in an unfinished order
                            will be rejected at checkout if it is switched off.
                        </div>
                    </div>

                    @if($editing)
                        <div class="info-row mt-3">
                            <span>Created</span>
                            <strong>{{ $product->created_at->format('d M Y') }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Last updated</span>
                            <strong>{{ $product->updated_at->format('d M Y') }}</strong>
                        </div>
                    @endif

                    <div class="form-actions">
                        <button type="submit" class="btn btn-admin w-100">
                            <i class="bi bi-check2 me-1"></i> {{ $editing ? 'Save product' : 'Add product' }}
                        </button>
                        <a href="{{ route('admin.products.index') }}" class="btn btn-soft w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
