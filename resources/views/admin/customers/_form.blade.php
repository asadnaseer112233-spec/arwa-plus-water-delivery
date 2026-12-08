@php
    $editing = isset($customer) && $customer;
    $areas = collect(explode(',', setting('delivery_areas', 'Kohi Goth, Malir')))->map(fn ($area) => trim($area))->filter();
@endphp

<form method="POST" action="{{ $action }}">
    @csrf
    @if(($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-person-vcard"></i> Customer information</h2>
                        <p class="panel-subtitle">Contact details used for delivery and order tracking.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $customer?->name) }}"
                                   minlength="3" maxlength="120" autocomplete="name" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label">Mobile number</label>
                            <input type="tel" class="form-control @error('phone') is-invalid @enderror"
                                   id="phone" name="phone" value="{{ old('phone', $customer?->phone) }}"
                                   maxlength="20" inputmode="tel" placeholder="03xx xxxxxxx" autocomplete="tel" required>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Must be a valid Pakistani mobile number. Used for tracking.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="alternate_phone" class="form-label">Alternate number <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="tel" class="form-control @error('alternate_phone') is-invalid @enderror"
                                   id="alternate_phone" name="alternate_phone"
                                   value="{{ old('alternate_phone', $customer?->alternate_phone) }}"
                                   maxlength="20" inputmode="tel" placeholder="03xx xxxxxxx">
                            @error('alternate_phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="area" class="form-label">Area <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" class="form-control @error('area') is-invalid @enderror"
                                   id="area" name="area" value="{{ old('area', $customer?->area) }}"
                                   maxlength="120" list="customerAreas" placeholder="e.g. Kohi Goth">
                            <datalist id="customerAreas">
                                @foreach($areas as $area)
                                    <option value="{{ $area }}"></option>
                                @endforeach
                            </datalist>
                            @error('area')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label">Complete address <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea class="form-control @error('address') is-invalid @enderror"
                                      id="address" name="address" rows="3" maxlength="500"
                                      placeholder="House or shop number, street and landmark">{{ old('address', $customer?->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-journal-text"></i> Internal notes</h2>
                        <p class="panel-subtitle">Only administrators can see these notes.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <label for="notes" class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea class="form-control @error('notes') is-invalid @enderror"
                              id="notes" name="notes" rows="4" maxlength="1000"
                              placeholder="Payment history, delivery preferences, monthly approval context…">{{ old('notes', $customer?->notes) }}</textarea>
                    @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="panel" style="position: sticky; top: 86px;">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-gear"></i> Account settings</h2>
                    </div>
                </div>
                <div class="panel-body">
                    <div class="mb-3">
                        <label for="monthly_status" class="form-label">Monthly account</label>
                        <select class="form-select @error('monthly_status') is-invalid @enderror" id="monthly_status" name="monthly_status" required>
                            <option value="none" @selected(old('monthly_status', $customer?->monthly_status ?? 'none') === 'none')>No monthly account</option>
                            <option value="pending" @selected(old('monthly_status', $customer?->monthly_status) === 'pending')>Request pending</option>
                            <option value="approved" @selected(old('monthly_status', $customer?->monthly_status) === 'approved')>Approved monthly account</option>
                            <option value="rejected" @selected(old('monthly_status', $customer?->monthly_status) === 'rejected')>Rejected request</option>
                        </select>
                        @error('monthly_status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Approved customers can select “Monthly account” at checkout.</div>
                    </div>

                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                               @checked(old('is_active', $customer?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Customer account is active</label>
                    </div>

                    <div class="info-note warning">
                        <i class="bi bi-shield-lock"></i>
                        <div>
                            Never store CNIC copies, card numbers, CVV codes or bank passwords in these notes.
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-admin w-100">
                            <i class="bi bi-check2 me-1"></i> {{ $editing ? 'Save customer' : 'Add customer' }}
                        </button>
                        <a href="{{ $editing ? route('admin.customers.show', $customer) : route('admin.customers.index') }}"
                           class="btn btn-soft w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
