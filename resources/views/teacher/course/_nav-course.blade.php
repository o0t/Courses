{{-- Header and tabs shared by the teacher's course pages. Expects $Course. --}}
<div class="page-header d-print-none" data-bs-theme="dark">
    <div class="container-xl">
        <div class="row g-3 align-items-center">
            <div class="col">
                <div class="page-pretitle">
                    <a href="{{ route('teacher.courses.home') }}" style="color: rgba(255,255,255,.7)"><i class="bx bx-arrow-back"></i> {{ __('My Courses') }}</a>
                </div>
                <h2 class="page-title text-white">{{ $Course->title }}</h2>
            </div>
            <div class="col-auto">
                <a href="{{ route('course.view', $Course->url) }}" class="btn btn-ghost-light" target="_blank"><i class="bx bx-show me-1"></i>{{ __('View as student') }}</a>
            </div>
        </div>
        <ul class="nav nav-pills mt-3 gap-1">
            @foreach ([
                ['teacher.course.info', 'Overview', 'bx-bar-chart-alt-2'],
                ['teacher.course.contents.home', 'Course Content', 'bx-list-ul'],
                ['teacher.course.settings', 'Course settings', 'bx-cog'],
                ['teacher.course.display', 'Course display information', 'bx-detail'],
            ] as [$routeName, $label, $icon])
                <li class="nav-item">
                    <a href="{{ route($routeName, $Course->url) }}" @class(['nav-link', 'active' => request()->routeIs($routeName)]) @if (! request()->routeIs($routeName)) style="color: rgba(255,255,255,.75)" @endif>
                        <i class="bx {{ $icon }} me-1"></i>{{ __($label) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
