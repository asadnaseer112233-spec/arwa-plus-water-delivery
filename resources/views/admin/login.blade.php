{{-- Admin login page --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In · {{ setting('business_name', 'ARWA PLUS') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v=logo-20261118">
</head>
<body class="admin-auth-body">
    <main class="admin-auth-wrap">
        <section class="admin-auth-visual">
            <div class="admin-auth-brand">
                <img src="{{ asset('assets/images/logo-wide.png') }}" alt="{{ setting('business_name', 'ARWA PLUS') }} logo">
                <div>
                    <strong>{{ setting('business_name', 'ARWA PLUS') }}</strong>
                    <span>Water delivery management</span>
                </div>
            </div>

            <div>
                <div class="admin-auth-copy">
                    <h1>Run every drop of your business.</h1>
                    <p>
                        Manage incoming water orders, delivery riders, monthly accounts and invoices
                        from one secure dashboard built for {{ setting('business_name', 'ARWA PLUS') }}.
                    </p>
                </div>

                <div class="admin-auth-features">
                    <div class="admin-auth-feature">
                        <i class="bi bi-receipt"></i>
                        Confirm, assign and track customer orders
                    </div>
                    <div class="admin-auth-feature">
                        <i class="bi bi-file-earmark-text"></i>
                        Generate monthly invoices and record payments
                    </div>
                    <div class="admin-auth-feature">
                        <i class="bi bi-graph-up-arrow"></i>
                        Export sales, product and customer reports
                    </div>
                </div>
            </div>

            <div class="small text-white-50 position-relative" style="z-index:1;">
                <i class="bi bi-geo-alt me-1"></i>
                {{ setting('business_address', 'Kohi Goth, Malir, manzil pump, Karachi, Pakistan') }}
            </div>
        </section>

        <section class="admin-auth-form">
            <h2>Welcome back</h2>
            <p class="sub">Sign in with your administrator account to continue.</p>

            @if(session('status'))
                <div class="alert alert-info" role="alert">
                    <i class="bi bi-info-circle me-1"></i> {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email"
                           class="form-control @error('email') is-invalid @enderror"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           autocomplete="username"
                           inputmode="email"
                           placeholder="admin@arwaplus.pk"
                           required
                           autofocus>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="adminPassword" class="form-label">Password</label>
                    <div class="password-wrap">
                        <input type="password"
                               class="form-control @error('password') is-invalid @enderror"
                               id="adminPassword"
                               name="password"
                               autocomplete="current-password"
                               placeholder="Enter your password"
                               required>
                        <button type="button"
                                class="password-toggle"
                                data-password-toggle="#adminPassword"
                                aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                        <label class="form-check-label" for="remember">Keep me signed in</label>
                    </div>
                    <a href="{{ route('contact') }}" class="small">Need help?</a>
                </div>

                <button type="submit" class="btn btn-admin w-100">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign in to dashboard
                </button>
            </form>

            <div class="admin-auth-links">
                <a href="{{ route('home') }}"><i class="bi bi-arrow-left me-1"></i> Back to website</a>
                <span class="text-muted">Authorised staff only</span>
            </div>

            <div class="admin-auth-foot">
                <i class="bi bi-shield-lock me-1"></i>
                Forgot your password? Ask another administrator or follow the recovery steps in README.md.
            </div>
        </section>
    </main>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/admin.js') }}"></script>
</body>
</html>
