<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <title>{{ __('Raqeeb Courses') }} | @yield('title')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    @php($rtl = app()->getLocale() === 'ar' ? '.rtl' : '')
    <link href="{{ asset("assets/css/tabler{$rtl}.min.css?1684106062") }}" rel="stylesheet"/>
    <link href="{{ asset("assets/css/demo{$rtl}.min.css?1684106062") }}" rel="stylesheet"/>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <style>
        @import url('https://rsms.me/inter/inter.css');
        :root { --tblr-font-sans-serif: 'Inter Var', -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; }
        body { font-feature-settings: "cv03", "cv04", "cv11"; }
    </style>
</head>
<body class="d-flex flex-column">
<script src="{{ asset('assets/js/demo-theme.min.js?1684106062') }}"></script>

@include('layouts._demo-banner')
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <a href="{{ route('index') }}" class="navbar-brand navbar-brand-autodark d-inline-flex align-items-center gap-2 text-decoration-none">
                <img src="{{ asset('images/logo.png') }}" height="36" alt="">
                <span class="fs-2 fw-bold">{{ __('Raqeeb') }}</span>
            </a>
        </div>

        @yield('content')

        <div class="text-center text-secondary mt-3">
            <a href="{{ route('lan', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="link-secondary">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a>
            · <a href="{{ route('index') }}" class="link-secondary">{{ __('Back to home') }}</a>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/tabler.min.js?1684106062') }}" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('sweetalert::alert')
@stack('scripts')
</body>
</html>
