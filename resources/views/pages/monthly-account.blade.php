{{-- Monthly account request page for customers --}}
@extends('layouts.app')

@section('title', 'Monthly Account')
@section('meta_description', 'Apply for an ARWA PLUS monthly water account. Approved customers can order regularly and pay through a monthly invoice.')

@php
    $areas = collect(explode(',', (string) ($business['delivery_areas'] ?? '')))
        ->map(fn ($area) => trim($area))
        ->filter()
        ->values();
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <div class="breadcrumb-mini">
                <a href="{{ route('home') }}">Home</a> <span>/ Monthly Account</span>
            </div>
            <span class="eyebrow">Monthly billing</span>
            <h1>Order regularly. Pay once a month.</h1>
            <p>
                A monthly account is designed for households, offices, and shops that order water often.
                Apply below and our team will review your request.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="content-card">
                        <h2 class="h4 mb-2">Apply for a monthly account</h2>
                        <p class="mb-4">
                            Fill in your details. Applying does not create an account immediately — ARWA PLUS reviews
                            each request and will confirm approval.
                        </p>

                        <form method="POST" action="{{ route('monthly.store') }}" class="row g-3">
                            @csrf
                            <div class="col-md-6">
                                <label for="name" class="form-label">Full name</label>
                                <input type="text"
                                       class="form-control @error('name') is-invalid @enderror"
                                       id="name"
                                       name="name"
                                       value="{{ old('name') }}"
                                       minlength="3"
                                       maxlength="120"
                                       autocomplete="name"
                                       placeholder="e.g. Bilal Ahmed"
                                       required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label">Mobile number</label>
                                <input type="tel"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       id="phone"
                                       name="phone"
                                       value="{{ old('phone') }}"
                                       maxlength="20"
                                       autocomplete="tel"
                                       inputmode="tel"
                                       placeholder="03xx xxxxxxx"
                                       required>
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">This number will be used for your account and invoices.</div>
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label">Complete delivery address</label>
                                <textarea class="form-control @error('address') is-invalid @enderror"
                                          id="address"
                                          name="address"
                                          rows="3"
                                          minlength="10"
                                          maxlength="500"
                                          autocomplete="street-address"
                                          placeholder="House or shop number, street, landmark, and area"
                                          required>{{ old('address') }}</textarea>
                                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="area" class="form-label">Area</label>
                                <input type="text"
                                       class="form-control @error('area') is-invalid @enderror"
                                       id="area"
                                       name="area"
                                       value="{{ old('area') }}"
                                       list="monthlyAreas"
                                       maxlength="120"
                                       placeholder="Start typing your area"
                                       required>
                                <datalist id="monthlyAreas">
                                    @foreach($areas as $area)
                                        <option value="{{ $area }}"></option>
                                    @endforeach
                                </datalist>
                                @error('area')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="notes" class="form-label">Anything we should know? <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text"
                                       class="form-control @error('notes') is-invalid @enderror"
                                       id="notes"
                                       name="notes"
                                       value="{{ old('notes') }}"
                                       maxlength="500"
                                       placeholder="e.g. Office delivery, 4 cans per week">
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <div class="info-note">
                                    <i class="bi bi-info-circle"></i>
                                    <div>
                                        Monthly accounts are subject to approval. If your application is not approved,
                                        you can still order normally and pay cash on delivery.
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-ap btn-lg">
                                    <i class="bi bi-send me-1"></i> Submit Monthly Account Request
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="content-card">
                        <h2 class="h5 mb-3">How monthly billing works</h2>
                        <div class="process-list compact">
                            <div class="process-item">
                                <div class="process-number">1</div>
                                <div>
                                    <h4>Apply and get approved</h4>
                                    <p>We review your details and confirm your monthly account.</p>
                                </div>
                            </div>
                            <div class="process-item">
                                <div class="process-number">2</div>
                                <div>
                                    <h4>Order as usual</h4>
                                    <p>Choose “Monthly account” when placing an order.</p>
                                </div>
                            </div>
                            <div class="process-item">
                                <div class="process-number">3</div>
                                <div>
                                    <h4>Receive an invoice</h4>
                                    <p>Delivered monthly orders are collected into a monthly invoice with a due date.</p>
                                </div>
                            </div>
                            <div class="process-item">
                                <div class="process-number">4</div>
                                <div>
                                    <h4>Pay fully or partially</h4>
                                    <p>Every payment is recorded and your outstanding balance is updated.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="content-card mt-4">
                        <h2 class="h5 mb-2">Good to know</h2>
                        <ul class="check-list mb-0">
                            <li><i class="bi bi-check-circle-fill"></i> No card, CVV, or CNIC details are stored.</li>
                            <li><i class="bi bi-check-circle-fill"></i> Monthly orders must be delivered before they appear on an invoice.</li>
                            <li><i class="bi bi-check-circle-fill"></i> Invoices show orders, payments, and the remaining balance.</li>
                            <li><i class="bi bi-check-circle-fill"></i> You can still pay cash for individual orders if you prefer.</li>
                        </ul>
                    </div>

                    @php $monthlyWa = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I have a question about monthly accounts.'); @endphp
                    @if($monthlyWa)
                        <div class="text-center mt-4">
                            <a href="{{ $monthlyWa }}" target="_blank" rel="noopener" class="small fw-semibold">
                                <i class="bi bi-whatsapp"></i> Questions? Message us on WhatsApp
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
