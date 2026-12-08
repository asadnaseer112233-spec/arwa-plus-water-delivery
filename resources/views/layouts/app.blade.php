{{-- Main layout for customer website pages --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'ARWA PLUS delivers clean drinking water in 5-litre and 19-litre cans to homes and businesses in Kohi Goth, Malir, Karachi.')">
    <title>@yield('title', 'Drinking Water Delivery') · {{ $business['name'] ?? 'ARWA PLUS' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v=hero-20261118">
    @stack('styles')
</head>
<body>
    @include('partials.public-header')

    <main>
        @if(session()->hasAny(['status', 'success', 'error', 'warning']) || $errors->any())
            <div class="container pt-3">
                @include('partials.flash')
            </div>
        @endif

        @yield('content')
    </main>

    @include('partials.public-footer')

    @php $supportLink = whatsapp_link($business['whatsapp'] ?? '', 'Assalam-o-Alaikum ARWA PLUS, I need help with my water order.'); @endphp
    @if($supportLink)
        <a href="{{ $supportLink }}" target="_blank" rel="noopener" class="floating-whatsapp no-print" aria-label="WhatsApp support">
            <i class="bi bi-whatsapp"></i>
            <span>Need help?</span>
        </a>
    @endif

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
