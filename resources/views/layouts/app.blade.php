<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Raqeeb Courses') }} | @yield('title')</title>
    @include('layouts._social-meta')
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    @php($rtl = app()->getLocale() === 'ar' ? '.rtl' : '')
    <link href="{{ asset("assets/css/tabler{$rtl}.min.css?1684106062") }}" rel="stylesheet"/>
    <link href="{{ asset("assets/css/tabler-vendors{$rtl}.min.css?1684106062") }}" rel="stylesheet"/>
    <link href="{{ asset("assets/css/demo{$rtl}.min.css?1684106062") }}" rel="stylesheet"/>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

    <style>
        @import url('https://rsms.me/inter/inter.css');
        :root { --tblr-font-sans-serif: 'Inter Var', -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; }
        body { font-feature-settings: "cv03", "cv04", "cv11"; }
        .card-link-pop { transition: transform .15s ease, box-shadow .15s ease; }
        .card-link-pop:hover { transform: translateY(-3px); box-shadow: var(--tblr-box-shadow-dropdown); }
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .navbar-nav .nav-link .bx { font-size: 1.25rem; }
        .navbar-nav .nav-link-title { white-space: nowrap; }
        [dir=rtl] .rtl-flip { transform: scaleX(-1); }
        @media (max-width: 575.98px) {
            .container-xl { --tblr-gutter-x: 2rem; }
            .page-header .alert { font-size: .8125rem; padding: .6rem .8rem; }
            .btn { --tblr-btn-padding-y: .375rem; --tblr-btn-padding-x: .75rem; font-size: .8125rem; }
            .btn-group > .btn { --tblr-btn-padding-x: .6rem; }
            .page-header .page-title { font-size: 1.15rem; }
            .page-header .btn-list { width: 100%; }
            .card-body { padding: .875rem; }
            .display-6 { font-size: 1.6rem; }
            .h1, h1 { font-size: 1.4rem; }
            .avatar-lg { --tblr-avatar-size: 2.5rem; }
        }
        .markdown img { max-width: 100%; height: auto; }
        @media (max-width: 767.98px) {
            .account-nav { border-end: 0; border-bottom: 1px solid var(--tblr-border-color); }
            .account-nav .card-body { padding: .5rem; }
            .account-nav .list-group { flex-direction: row; overflow-x: auto; scrollbar-width: none; gap: .25rem; }
            .account-nav .list-group-item { white-space: nowrap; border-radius: var(--tblr-border-radius); padding: .4rem .7rem; }
        }
        .site-navbar { background: #182433; border-bottom: 1px solid rgba(255,255,255,.08); }
        .site-navbar .navbar-nav .nav-link { padding-inline: .6rem; }
        .site-navbar .navbar-brand { margin-inline-end: 1.25rem; }
        .site-navbar .navbar-collapse .navbar-nav { gap: .15rem; }
        @media (max-width: 1199.98px) { .site-navbar .navbar-collapse { padding-block: .5rem; } }
        .page-wrapper > .page-header, .page-header { background: #182433; margin: 0 !important; padding: 1.5rem 0; }
        .page-header .nav-pills { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .page-header .nav-pills .nav-link { white-space: nowrap; }
        .page-header .nav-pills .nav-link.active { background: rgba(255,255,255,.14); color: #fff; }
        .page-header .nav-pills .nav-link:not(.active):hover { color: #fff !important; background: rgba(255,255,255,.06); }
        .page-header .alert { background: #fff; }
        .site-navbar .form-control, .page-header .form-control, .page-header .form-control:focus { color: #fff; }
        .site-navbar .form-control::placeholder, .page-header .form-control::placeholder { color: rgba(255,255,255,.55); }
        .site-search-menu { max-height: 420px; overflow-y: auto; }
        .page-body { margin-top: 1.25rem; margin-bottom: 2.5rem; }
        .page-body .card + .card, .page-body .card + .row, .page-body .row + .card { margin-top: 1rem; }
        .btn-list, .card-footer, .card-actions { gap: .5rem; }
        .card-footer { display: flex; flex-wrap: wrap; align-items: center; }
        .card-footer > form, .card-footer > .btn { margin: 0; }
        .table td .btn + .btn, .table td form + form, .table td .btn + form, .table td form + .btn { margin-inline-start: .25rem; }
        .table td form { display: inline-block; }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @stack('head')
</head>
<body>
<script src="{{ asset('assets/js/demo-theme.min.js?1684106062') }}"></script>

<div class="page">
    <header class="navbar navbar-expand-xl site-navbar d-print-none" data-bs-theme="dark">
        <div class="container-xl">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-menu" aria-controls="navbar-menu" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                <span class="navbar-toggler-icon"></span>
            </button>

            <a href="{{ route('index') }}" class="navbar-brand navbar-brand-autodark pe-0 pe-md-3 text-decoration-none">
                <img src="{{ asset('images/logo.png') }}" width="110" height="32" alt="" class="navbar-brand-image">
                <span class="ms-2">{{ __('Raqeeb') }}</span>
            </a>

            <div class="navbar-nav flex-row order-md-last align-items-center gap-1">
                <div class="d-none d-xxl-flex me-2">
                    @include('layouts.__search')
                </div>
                <a href="{{ route('search') }}" class="nav-link px-2 d-xxl-none" aria-label="{{ __('Search') }}"><i class="bx bx-search fs-2"></i></a>

                <a href="?theme=dark" class="nav-link px-2 hide-theme-dark" title="{{ __('Enable dark mode') }}" data-bs-toggle="tooltip" data-bs-placement="bottom"><i class="bx bx-moon fs-2"></i></a>
                <a href="?theme=light" class="nav-link px-2 hide-theme-light" title="{{ __('Enable light mode') }}" data-bs-toggle="tooltip" data-bs-placement="bottom"><i class="bx bx-sun fs-2"></i></a>
                <a href="{{ route('lan', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="nav-link px-2" title="{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}" data-bs-toggle="tooltip" data-bs-placement="bottom">
                    <span class="fw-bold">{{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}</span>
                </a>

                @auth
                    @php($user = Auth::user())
                    <div class="nav-item dropdown ms-2">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown" aria-label="{{ __('Open user menu') }}">
                            <x-avatar :user="$user" />
                            <div class="d-none d-xl-block ps-2">
                                <div>{{ $user->first_name }} {{ $user->last_name }}</div>
                                <div class="mt-1 small text-secondary">{{ __(ucfirst($user->getRoleNames()->first() ?? 'member')) }}</div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                            @role('admin')
                                <a href="{{ route('admin.dashboard') }}" class="dropdown-item"><i class="bx bx-shield-quarter me-2"></i>{{ __('Admin panel') }}</a>
                            @endrole
                            @hasanyrole('teacher|admin')
                                <a href="{{ route('teacher.courses.home') }}" class="dropdown-item"><i class="bx bx-chalkboard me-2"></i>{{ __('Course management') }}</a>
                                <a href="{{ route('teacher.earnings') }}" class="dropdown-item"><i class="bx bx-wallet me-2"></i>{{ __('My earnings') }}</a>
                            @endhasanyrole
                            @role('student')
                            <a href="{{ route('home') }}" class="dropdown-item"><i class="bx bxs-flame me-2"></i>{{ __('My learning') }}</a>
                            @endrole
                            <a href="{{ route('account.courses') }}" class="dropdown-item"><i class="bx bx-book-reader me-2"></i>{{ __('My courses') }}</a>
                            <a href="{{ route('account.settings') }}" class="dropdown-item"><i class="bx bx-cog me-2"></i>{{ __('Profile settings') }}</a>
                            <a href="{{ route('report') }}" class="dropdown-item"><i class="bx bx-support me-2"></i>{{ __('Help and support') }}</a>
                            <div class="dropdown-divider"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bx bx-log-out me-2"></i>{{ __('Logout') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="btn-list flex-nowrap ms-2">
                        @if (config('app.demo_accounts'))
                            <a href="{{ route('login') }}" class="btn btn-primary"><i class="bx bx-play-circle me-1"></i>{{ __('Try the demo') }}</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ghost-light">{{ __('Sign in') }}</a>
                        @endif
                    </div>
                @endauth
            </div>

            <div class="collapse navbar-collapse" id="navbar-menu">
                <ul class="navbar-nav">
                    <li class="nav-item @if (request()->routeIs('index')) active @endif">
                        <a class="nav-link" href="{{ route('index') }}">
                            <span class="nav-link-icon"><i class="bx bx-home-alt"></i></span>
                            <span class="nav-link-title">{{ __('Home') }}</span>
                        </a>
                    </li>
                    <li class="nav-item @if (request()->routeIs('paths.*')) active @endif">
                        <a class="nav-link" href="{{ route('paths.index') }}">
                            <span class="nav-link-icon"><i class="bx bx-git-branch"></i></span>
                            <span class="nav-link-title">{{ __('Paths') }}</span>
                        </a>
                    </li>
                    <li class="nav-item dropdown @if (request()->routeIs('category*', 'courses.catalog')) active @endif">
                        <a class="nav-link dropdown-toggle" href="#navbar-categories" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                            <span class="nav-link-icon"><i class="bx bx-category"></i></span>
                            <span class="nav-link-title">{{ __('Courses') }}</span>
                        </a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item fw-medium" href="{{ route('courses.catalog') }}"><i class="bx bx-grid-alt me-2"></i>{{ __('All courses') }}</a>
                            <div class="dropdown-divider"></div>
                            @foreach ($categories as $category)
                                <a class="dropdown-item" href="{{ route('category', $category->name) }}">{{ __($category->name) }}</a>
                            @endforeach
                        </div>
                    </li>
                    <li class="nav-item @yield('link.projects')">
                        <a class="nav-link" href="{{ route('projects.home') }}">
                            <span class="nav-link-icon"><i class="bx bx-rocket"></i></span>
                            <span class="nav-link-title">{{ __('Projects') }}</span>
                        </a>
                    </li>
                    <li class="nav-item @yield('link.articles')">
                        <a class="nav-link" href="{{ route('articles.home') }}">
                            <span class="nav-link-icon"><i class="bx bx-news"></i></span>
                            <span class="nav-link-title">{{ __('Articles') }}</span>
                        </a>
                    </li>
                    @hasanyrole('teacher|assistant|admin')
                        <li class="nav-item @if (request()->routeIs('teacher.reviews')) active @endif">
                            <a class="nav-link" href="{{ route('teacher.reviews') }}">
                                <span class="nav-link-icon"><i class="bx bx-task"></i></span>
                                <span class="nav-link-title">{{ __('Reviews') }}</span>
                            </a>
                        </li>
                    @endhasanyrole
                    @hasanyrole('teacher|admin')
                        <li class="nav-item @if (request()->is('teacher*') && ! request()->routeIs('teacher.reviews')) active @endif">
                            <a class="nav-link" href="{{ route('teacher.courses.home') }}">
                                <span class="nav-link-icon"><i class="bx bx-chalkboard"></i></span>
                                <span class="nav-link-title">{{ __('Course management') }}</span>
                            </a>
                        </li>
                    @endhasanyrole
                </ul>
            </div>
        </div>
    </header>
    @include('layouts._demo-banner')
    @if ($siteNotice = \App\Models\Setting::text('announcement'))
        <div class="bg-azure-lt text-center small py-2 px-3 d-print-none" role="status"><i class="bx bx-info-circle me-1"></i>{{ $siteNotice }}</div>
    @endif

    @yield('content')

    <footer class="footer footer-transparent d-print-none">
        <div class="container-xl">
            <div class="row text-center align-items-center flex-row-reverse">
                <div class="col-lg-auto ms-lg-auto">
                    <ul class="list-inline list-inline-dots mb-0">
                        <li class="list-inline-item"><a href="{{ route('projects.home') }}" class="link-secondary">{{ __('Projects') }}</a></li>
                        <li class="list-inline-item"><a href="{{ route('articles.home') }}" class="link-secondary">{{ __('Articles') }}</a></li>
                        @auth
                            <li class="list-inline-item"><a href="{{ route('report') }}" class="link-secondary">{{ __('Help and support') }}</a></li>
                        @endauth
                    </ul>
                </div>
                <div class="col-12 col-lg-auto mt-3 mt-lg-0">
                    <ul class="list-inline list-inline-dots mb-0">
                        <li class="list-inline-item">&copy; {{ date('Y') }} <a href="{{ route('index') }}" class="link-secondary">{{ __('Raqeeb Courses') }}</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>
</div>

<script src="{{ asset('assets/libs/apexcharts/dist/apexcharts.min.js?1684106062') }}" defer></script>
<script src="{{ asset('assets/js/tabler.min.js?1684106062') }}" defer></script>
@include('layouts._toasts')
<script src="{{ asset('js/live.js') }}?v=2" defer></script>
<script src="{{ asset('js/site-search.js') }}?v=1" defer></script>
@include('layouts._demo-welcome')
<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta17/dist/libs/tinymce/tinymce.min.js" defer></script>
@yield('js')
@stack('scripts')
</body>
</html>
