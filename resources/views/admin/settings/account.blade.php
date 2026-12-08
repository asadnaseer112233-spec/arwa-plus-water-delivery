@extends('layouts.admin')

@section('title', 'My Account')

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.settings.index') }}">Settings</a> <i class="bi bi-chevron-right"></i>
                <span>My account</span>
            </div>
            <h1>My account</h1>
            <p>Update your administrator name, sign-in email and password.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-sliders me-1"></i> Business settings
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('admin.settings.account.update') }}">
                @csrf
                @method('PUT')

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-person-vcard"></i> Account details</h2>
                            <p class="panel-subtitle">The email address is used to sign in to this admin panel.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Full name</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                       id="name" name="name" value="{{ old('name', $admin->name) }}"
                                       minlength="3" maxlength="120" autocomplete="name" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                       id="email" name="email" value="{{ old('email', $admin->email) }}"
                                       maxlength="150" autocomplete="email" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="info-note" style="margin-top: 18px;">
                            <i class="bi bi-shield-check"></i>
                            <div>
                                Your password is stored as a one-way hash and is never shown or emailed.
                                Choose a strong password with at least 8 characters.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title"><i class="bi bi-key"></i> Change password</h2>
                            <p class="panel-subtitle">Leave these fields empty if you do not want to change your password.</p>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="current_password" class="form-label">Current password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                           id="current_password" name="current_password"
                                           autocomplete="current-password" placeholder="Required to change password">
                                    <button type="button" class="btn btn-soft" data-password-toggle="#current_password"
                                            aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @error('current_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="password" class="form-label">New password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                                           id="password" name="password" minlength="8"
                                           autocomplete="new-password" placeholder="At least 8 characters">
                                    <button type="button" class="btn btn-soft" data-password-toggle="#password"
                                            aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Confirm new password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_confirmation"
                                           name="password_confirmation" minlength="8"
                                           autocomplete="new-password" placeholder="Repeat the new password">
                                    <button type="button" class="btn btn-soft" data-password-toggle="#password_confirmation"
                                            aria-label="Show password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-admin">
                                <i class="bi bi-check2 me-1"></i> Save account
                            </button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-soft">Cancel</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <div class="panel" style="position: sticky; top: 86px;">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-info-circle"></i> Account overview</h2>
                    </div>
                </div>
                <div class="panel-body">
                    @php
                        $initials = \Illuminate\Support\Str::of($admin->name ?: 'Admin')
                            ->explode(' ')
                            ->filter()
                            ->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))
                            ->take(2)
                            ->implode('');
                    @endphp

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="avatar" style="width: 52px; height: 52px; font-size: 1.1rem;">{{ $initials ?: 'AD' }}</span>
                        <div>
                            <strong class="d-block">{{ $admin->name }}</strong>
                            <span class="text-muted small">{{ $admin->email }}</span>
                        </div>
                    </div>

                    <dl class="row small mb-0">
                        <dt class="col-5 text-muted fw-normal">Role</dt>
                        <dd class="col-7 mb-2">{{ ucfirst($admin->role ?? 'admin') }}</dd>

                        <dt class="col-5 text-muted fw-normal">Status</dt>
                        <dd class="col-7 mb-2">
                            @if($admin->is_active)
                                <span class="badge-status delivered">Active</span>
                            @else
                                <span class="badge-status cancelled">Inactive</span>
                            @endif
                        </dd>

                        <dt class="col-5 text-muted fw-normal">Last sign-in</dt>
                        <dd class="col-7 mb-2">
                            {{ $admin->last_login_at ? $admin->last_login_at->format('d M Y, h:i A') : 'Not recorded' }}
                        </dd>

                        <dt class="col-5 text-muted fw-normal">Account created</dt>
                        <dd class="col-7 mb-0">{{ $admin->created_at?->format('d M Y') ?? '—' }}</dd>
                    </dl>

                    <div class="info-note warning" style="margin-top: 18px;">
                        <i class="bi bi-exclamation-triangle"></i>
                        <div>
                            Use a private password and sign out on shared computers. Never share admin credentials
                            over WhatsApp or email.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
