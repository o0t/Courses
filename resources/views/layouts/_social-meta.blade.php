{{-- The card shown when a page is shared on LinkedIn, WhatsApp or X. --}}
@php($socialDescription = __('Free courses in programming, security, data and more — taught by practitioners, built around real projects.'))
    <meta name="description" content="{{ $socialDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('Raqeeb Courses') }}">
    <meta property="og:title" content="{{ __('Raqeeb Courses') }} | @yield('title')">
    <meta property="og:description" content="{{ $socialDescription }}">
    <meta property="og:url" content="{{ url()->current() }}?lang={{ app()->getLocale() }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_SA' : 'en_US' }}">
    <meta property="og:image" content="{{ asset('images/social-card.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="627">
    <meta property="og:image:alt" content="{{ __('Raqeeb Courses') }}">
    <meta name="twitter:card" content="summary_large_image">
