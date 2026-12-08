{{-- Admin business settings page --}}
@extends('layouts.admin')

@section('title', 'Business Settings')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <span>Business settings</span>
            </div>
            <h1>Business settings</h1>
            <p>These details appear on the customer website, invoices and WhatsApp links. Changes go live immediately.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-admin">
                <i class="bi bi-box-arrow-up-right me-1"></i> View website
            </a>
            <a href="{{ route('admin.settings.account') }}" class="btn btn-soft">
                <i class="bi bi-person-gear me-1"></i> My account
            </a>
        </div>
    </div>

    <div class="panel mb-3">
        <div class="panel-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="panel-title mb-1"><i class="bi bi-shield-lock"></i> Security &amp; backup</h2>
                <p class="panel-subtitle mb-0">Review login activity and admin changes, or download a fresh copy of your database.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.security.index') }}" class="btn btn-outline-admin">
                    <i class="bi bi-clock-history me-1"></i> Security log
                </a>
                <a href="{{ route('admin.backup.download') }}" class="btn btn-admin">
                    <i class="bi bi-download me-1"></i> Download database backup
                </a>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-shop"></i> Business identity</h2>
                            <p class="panel-subtitle">Name and contact details shown to customers.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="business_name" class="form-label">Business name</label>
                                <input type="text" class="form-control @error('business_name') is-invalid @enderror"
                                       id="business_name" name="business_name"
                                       value="{{ old('business_name', $settings['business_name']) }}"
                                       maxlength="100" required>
                                @error('business_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="business_phone" class="form-label">Business phone</label>
                                <input type="tel" class="form-control @error('business_phone') is-invalid @enderror"
                                       id="business_phone" name="business_phone"
                                       value="{{ old('business_phone', $settings['business_phone']) }}"
                                       maxlength="30" inputmode="tel" placeholder="0300 1234567">
                                @error('business_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="whatsapp_number" class="form-label">WhatsApp number</label>
                                <input type="tel" class="form-control @error('whatsapp_number') is-invalid @enderror"
                                       id="whatsapp_number" name="whatsapp_number"
                                       value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}"
                                       maxlength="30" inputmode="tel" placeholder="923001234567">
                                @error('whatsapp_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Use international format without spaces, for example <code>923001234567</code>.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="business_email" class="form-label">Business email <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="email" class="form-control @error('business_email') is-invalid @enderror"
                                       id="business_email" name="business_email"
                                       value="{{ old('business_email', $settings['business_email']) }}"
                                       maxlength="150" placeholder="orders@arwaplus.pk">
                                @error('business_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="business_address" class="form-label">Business address</label>
                                <input type="text" class="form-control @error('business_address') is-invalid @enderror"
                                       id="business_address" name="business_address"
                                       value="{{ old('business_address', $settings['business_address']) }}"
                                       maxlength="255" required>
                                @error('business_address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="business_hours" class="form-label">Business hours <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text" class="form-control @error('business_hours') is-invalid @enderror"
                                       id="business_hours" name="business_hours"
                                       value="{{ old('business_hours', $settings['business_hours']) }}"
                                       maxlength="150" placeholder="Monday to Saturday, 8:00 AM – 10:00 PM">
                                @error('business_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Shown on the contact page and in the website footer.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-truck"></i> Delivery</h2>
                            <p class="panel-subtitle">Areas you serve and the charges shown during checkout.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="delivery_charge" class="form-label">Delivery charge (Rs.)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rs.</span>
                                    <input type="number" step="1" min="0" max="10000"
                                           class="form-control @error('delivery_charge') is-invalid @enderror"
                                           id="delivery_charge" name="delivery_charge"
                                           value="{{ old('delivery_charge', (float) $settings['delivery_charge']) }}"
                                           inputmode="decimal" required>
                                    @error('delivery_charge')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-text">Set to <code>0</code> for free delivery everywhere.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="free_delivery_note" class="form-label">Free delivery note <span class="text-muted fw-normal">(optional)</span></label>
                                <input type="text" class="form-control @error('free_delivery_note') is-invalid @enderror"
                                       id="free_delivery_note" name="free_delivery_note"
                                       value="{{ old('free_delivery_note', $settings['free_delivery_note']) }}"
                                       maxlength="150" placeholder="Free delivery on orders above Rs. 1,000">
                                @error('free_delivery_note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Displayed on the home and order pages. It does not change the charge automatically.</div>
                            </div>

                            <div class="col-12">
                                <label for="delivery_areas" class="form-label">Delivery areas</label>
                                <textarea class="form-control @error('delivery_areas') is-invalid @enderror"
                                          id="delivery_areas" name="delivery_areas" rows="2" maxlength="500"
                                          placeholder="Kohi Goth, Malir, Saudabad, Shah Faisal">{{ old('delivery_areas', $settings['delivery_areas']) }}</textarea>
                                @error('delivery_areas')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Separate each area with a comma. Customers pick from this list at checkout.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-droplet-half"></i> Product prices</h2>
                            <p class="panel-subtitle">Prices are managed per product so order history keeps its original rates.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="info-note">
                            <i class="bi bi-info-circle"></i>
                            <div>
                                To change the price or availability of the 5L and 19L cans, open
                                <a href="{{ route('admin.products.index') }}">Products &amp; Prices</a>.
                                Existing orders and invoices keep the price that was charged at the time.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="panel" style="position: sticky; top: 86px;">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-bell"></i> Notifications</h2>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="mb-3">
                            <label for="admin_notification_email" class="form-label">Notification contact email <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="email" class="form-control @error('admin_notification_email') is-invalid @enderror"
                                   id="admin_notification_email" name="admin_notification_email"
                                   value="{{ old('admin_notification_email', $settings['admin_notification_email']) }}"
                                   maxlength="150" placeholder="owner@arwaplus.pk">
                            @error('admin_notification_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Stored as the owner contact address. This version does not send automatic email alerts.</div>
                        </div>

                        @if($mailConfigured)
                            <div class="info-note">
                                <i class="bi bi-info-circle"></i>
                                <div>
                                    Mail transport is configured as <strong>{{ $mailer }}</strong>, but this version keeps
                                    notifications inside the admin panel and does not send automatic emails.
                                    The pending-order badge and notification page always work.
                                </div>
                            </div>
                        @else
                            <div class="info-note warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                <div>
                                    Mail transport is currently <strong>{{ $mailer }}</strong>, so any future email would
                                    only be written to the Laravel log. This version does not send automatic email alerts.
                                    Use the in-panel notifications and pending-order badge instead.
                                </div>
                            </div>
                        @endif

                        <div class="info-note" style="margin-top: 12px;">
                            <i class="bi bi-whatsapp"></i>
                            <div>
                                WhatsApp buttons open a real chat only when a WhatsApp number is saved above.
                                Until then the website shows a “not configured” fallback. This system never sends
                                WhatsApp messages automatically.
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-admin w-100">
                                <i class="bi bi-check2 me-1"></i> Save settings
                            </button>
                            <a href="{{ route('admin.settings.account') }}" class="btn btn-soft w-100">
                                <i class="bi bi-person-gear me-1"></i> Account settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
