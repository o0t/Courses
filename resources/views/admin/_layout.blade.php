@extends('layouts.app')
@section('content')
<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <h2 class="page-title text-light">{{ __('Admin panel') }} · @yield('admin-title')</h2>
        </div>
    </div>
    <div class="page-body">
        <div class="container-xl">
            <ul class="nav nav-pills mb-4">
                @foreach ([
                    'admin.dashboard' => 'Dashboard',
                    'admin.users.index' => 'Users',
                    'admin.courses.index' => 'Courses',
                    'admin.tags.index' => 'Categories',
                    'admin.reports.index' => 'Reports',
                    'activity' => 'Activity log',
                ] as $routeName => $label)
                    <li class="nav-item">
                        <a href="{{ route($routeName) }}" @class(['nav-link', 'active' => request()->routeIs($routeName)])>{{ __($label) }}</a>
                    </li>
                @endforeach
            </ul>

            @yield('admin-content')
        </div>
    </div>
</div>
@endsection
