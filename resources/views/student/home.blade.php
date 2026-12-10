@extends('layouts.app')
@section('title', __('My learning'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Welcome back, :name', ['name' => Auth::user()->first_name])" :pretitle="__('My learning')" :subtitle="__('Keep going — small steps every day add up.')">
        <x-slot:actions>
            <a href="{{ route('account.courses') }}" class="btn btn-ghost-light"><i class="bx bx-book-bookmark me-1"></i>{{ __('My courses') }}</a>
            <a href="{{ route('courses.catalog') }}" class="btn btn-primary"><i class="bx bx-search me-1"></i>{{ __('Browse courses') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                {{-- Continue learning --}}
                <div class="col-lg-8">
                    @if ($continueCourse)
                        <div class="card h-100">
                            <div class="card-status-start bg-primary"></div>
                            <div class="card-body d-flex flex-wrap align-items-center gap-4">
                                <img src="{{ asset($continueCourse->photo) }}" alt="" class="rounded bg-body-tertiary p-2" style="width: 120px; height: 120px; object-fit: contain;">
                                <div class="flex-fill">
                                    <div class="text-secondary small text-uppercase fw-bold">{{ __('Continue where you left off') }}</div>
                                    <h2 class="mb-1">{{ $continueCourse->title }}</h2>
                                    @if ($continueLesson)
                                        <div class="text-secondary mb-2"><i class="bx {{ \App\Models\Content::TYPE_ICONS[$continueLesson->type] ?? 'bx-book' }}"></i> {{ $continueLesson->title }}</div>
                                    @endif
                                    @php($courseProgress = $progressByCourse[$continueCourse->id] ?? ['percent' => 0, 'done' => 0, 'total' => 0])
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress progress-sm flex-fill" role="progressbar" aria-valuenow="{{ $courseProgress['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar bg-green" style="width: {{ $courseProgress['percent'] }}%"></div>
                                        </div>
                                        <span class="text-secondary small text-nowrap">{{ __(':done of :total lessons', ['done' => $courseProgress['done'], 'total' => $courseProgress['total']]) }}</span>
                                    </div>
                                </div>
                                <a href="{{ $continueLesson ? route('course.content.get', ['title' => $continueCourse->title, 'token' => $continueLesson->token]) : route('course.content', $continueCourse->title) }}" class="btn btn-primary btn-lg">
                                    <i class="bx bx-play me-1"></i>{{ __('Continue') }}
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="card h-100">
                            <div class="empty">
                                <div class="empty-icon"><i class="bx bx-rocket fs-1"></i></div>
                                <p class="empty-title">{{ __('You have not joined any course yet') }}</p>
                                <p class="empty-subtitle text-secondary">{{ __('Pick a learning path or a course and start your first lesson today.') }}</p>
                                <div class="empty-action btn-list justify-content-center">
                                    <a href="{{ route('paths.index') }}" class="btn btn-primary">{{ __('Learning paths') }}</a>
                                    <a href="{{ route('courses.catalog') }}" class="btn">{{ __('Browse courses') }}</a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Streak --}}
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="avatar avatar-lg {{ $stats['streak'] > 0 ? 'bg-orange text-white' : 'bg-secondary-lt' }}"><i class="bx bxs-flame fs-1"></i></span>
                                <div>
                                    <div class="h1 mb-0">{{ trans_choice(':count day|:count days', $stats['streak']) }}</div>
                                    <div class="text-secondary">{{ __('Daily streak') }}</div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between text-center">
                                @foreach ($week as $date => $studied)
                                    <div>
                                        <div class="small text-secondary mb-1">{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('D') }}</div>
                                        <span @class(['avatar avatar-sm rounded-circle', 'bg-orange text-white' => $studied, 'bg-body-tertiary text-secondary' => ! $studied]) title="{{ $date }}">
                                            <i class="bx {{ $studied ? 'bx-check' : 'bx-minus' }}"></i>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="text-secondary small mt-3">
                                {{ $week->last() ? __('You studied today. See you tomorrow!') : __('Open a lesson today to keep your streak.') }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Stats --}}
                @foreach ([
                    ['bx-pie-chart-alt-2', 'green', $stats['overall'].'%', __('Overall progress')],
                    ['bx-check-circle', 'blue', $stats['done'].' / '.$stats['total'], __('Lessons completed')],
                    ['bx-trophy', 'yellow', $stats['finishedCourses'], __('Courses finished')],
                    ['bx-calendar-check', 'purple', $stats['thisWeek'], __('Lessons this week')],
                ] as [$icon, $color, $value, $label])
                    <div class="col-sm-6 col-lg-3">
                        <div class="card card-sm">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="avatar bg-{{ $color }}-lt"><i class="bx {{ $icon }} fs-2"></i></span>
                                <div>
                                    <div class="h2 mb-0">{{ $value }}</div>
                                    <div class="text-secondary small">{{ $label }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Courses progress --}}
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">{{ __('My courses') }}</h3>
                            <div class="card-actions"><a href="{{ route('account.courses') }}">{{ __('View all') }}</a></div>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse ($courses->sortByDesc(fn ($course) => $progressByCourse[$course->id]['percent'] ?? 0)->take(6) as $course)
                                @php($courseProgress = $progressByCourse[$course->id])
                                <a href="{{ route('course.content', $course->title) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                    <img src="{{ asset($course->photo) }}" alt="" class="rounded bg-body-tertiary p-1" style="width: 44px; height: 44px; object-fit: contain;">
                                    <div class="flex-fill">
                                        <div class="fw-medium">{{ $course->title }}</div>
                                        <div class="progress progress-sm mt-1">
                                            <div class="progress-bar {{ $courseProgress['percent'] === 100 ? 'bg-green' : '' }}" style="width: {{ $courseProgress['percent'] }}%"></div>
                                        </div>
                                    </div>
                                    <span class="text-secondary small" style="width: 3rem;">{{ $courseProgress['percent'] }}%</span>
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('You have not joined any course yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Recent activity --}}
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ __('Recently completed') }}</h3></div>
                        <div class="list-group list-group-flush">
                            @forelse ($recentCompletions as $completion)
                                <div class="list-group-item">
                                    <div class="d-flex gap-2">
                                        <i class="bx bxs-check-circle text-green fs-2"></i>
                                        <div>
                                            <div>{{ $completion->content?->title }}</div>
                                            <div class="text-secondary small">{{ $completion->course?->title }} · {{ $completion->created_at->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('Finish a lesson to see it here.') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                @if ($suggested->isNotEmpty())
                    <div class="col-12">
                        <h3 class="mt-2 mb-3">{{ __('Recommended for you') }}</h3>
                        <div class="row row-cards">
                            @foreach ($suggested as $course)
                                <div class="col-sm-6 col-lg-3">@include('course._card')</div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
