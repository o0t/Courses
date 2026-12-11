{{-- Header and tabs shared by the teacher's course pages. Expects $Course. --}}
<div class="page-header d-print-none" data-bs-theme="dark">
    <div class="container-xl">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md">
                <div class="page-pretitle">
                    <a href="{{ route('teacher.courses.home') }}" style="color: rgba(255,255,255,.7)"><i class="bx bx-arrow-back"></i> {{ __('My Courses') }}</a>
                </div>
                <h2 class="page-title text-white">{{ $Course->title }}</h2>
            </div>
            <div class="col-12 col-md-auto d-flex flex-wrap align-items-center gap-2">
                @php
                    $statusLabels = [
                        'private' => ['Draft', 'bg-secondary'],
                        'customized' => ['Draft', 'bg-secondary'],
                        'waiting' => ['In review', 'bg-yellow text-dark'],
                        'general' => ['Live', 'bg-green'],
                        'closed' => ['Closed', 'bg-red'],
                    ];
                    [$statusLabel, $statusClass] = $statusLabels[$Course->status] ?? [$Course->status, 'bg-secondary'];
                @endphp
                <span class="badge {{ $statusClass }} fs-5">{{ __($statusLabel) }}</span>
                @if (in_array($Course->status, ['private', 'customized'], true))
                    <form action="{{ route('teacher.course.submit', $Course->url) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary"><i class="bx bx-send me-1"></i>{{ __('Send for review') }}</button>
                    </form>
                @endif
                <a href="{{ route('course.view', $Course->url) }}" class="btn btn-ghost-light" target="_blank"><i class="bx bx-show me-1"></i>{{ __('View as student') }}</a>
            </div>
        </div>
        @if ($Course->review_note && in_array($Course->status, ['private', 'customized'], true))
            <div class="alert alert-warning mt-3 mb-0" role="alert">
                <strong>{{ __('Changes requested by the reviewer') }}:</strong> {{ $Course->review_note }}
            </div>
        @elseif ($Course->status === 'waiting')
            <div class="alert alert-info mt-3 mb-0" role="alert">{{ __('The admins are reviewing this course. It will be public once approved.') }}</div>
        @endif
        <ul class="nav nav-pills mt-3 gap-1">
            @foreach ([
                ['teacher.course.info', 'Overview', 'bx-bar-chart-alt-2'],
                ['teacher.course.analytics', 'Lesson analytics', 'bx-line-chart-down'],
                ['teacher.course.contents.home', 'Course Content', 'bx-list-ul'],
                ['teacher.course.settings', 'Course settings', 'bx-cog'],
                ['teacher.course.display', 'Course display information', 'bx-detail'],
                ['teacher.course.translations', 'Translations', 'bx-globe'],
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
