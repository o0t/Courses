@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <h2 class="page-title text-white">{{ __('Admin panel') }} · @yield('admin-title')</h2>
            <ul class="nav nav-pills mt-3 gap-1">
                @foreach ([
                    'admin.dashboard' => 'Dashboard',
                    'admin.users.index' => 'Users',
                    'admin.courses.index' => 'Courses',
                    'admin.tags.index' => 'Categories',
                    'admin.paths.index' => 'Learning paths',
                    'admin.testimonials.index' => 'Testimonials',
                    'admin.finance.revenue' => 'Revenue',
                    'admin.coupons.index' => 'Coupons',
                    'admin.reports.index' => 'Support tickets',
                    'admin.settings.edit' => 'Settings',
                    'admin.activity' => 'Activity log',
                ] as $routeName => $label)
                    <li class="nav-item">
                        <a href="{{ route($routeName) }}" @class(['nav-link', 'active' => request()->routeIs($section = preg_replace('/\.(index|edit)$/', '.*', $routeName))]) @if (! request()->routeIs($section)) style="color: rgba(255,255,255,.75)" @endif>{{ __($label) }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="page-body">
        <div class="container-xl">

            @yield('admin-content')
        </div>
    </div>
</div>
@endsection
