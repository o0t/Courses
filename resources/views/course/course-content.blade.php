@extends('layouts.app')
@section('title', $content?->title ?? $course->title)
@section('content')
@php
    $lessonIcons = \App\Models\Content::TYPE_ICONS;
    $lessons = $contents->reject(fn ($item) => $item->isSection())->values();
    $position = $content ? $lessons->search(fn ($item) => $item->id === $content->id) : false;
    $doneCount = $lessons->whereIn('id', $completedIds)->count();
    $percent = $lessons->isEmpty() ? 0 : (int) round($doneCount / $lessons->count() * 100);
    $isDone = $content && $completedIds->contains($content->id);
@endphp
<div class="page-wrapper">
    <div class="page-header d-print-none" data-bs-theme="dark">
        <div class="container-xl">
            <div class="row align-items-center g-2">
                <div class="col-12 col-md">
                    <div class="page-pretitle">
                        <a href="{{ route('course.view', $course->url) }}" style="color: rgba(255,255,255,.7)"><i class="bx bx-arrow-back"></i> {{ $course->title }}</a>
                    </div>
                    <h2 class="page-title text-white">{{ $content?->title ?? __('Course Contents') }}</h2>
                </div>
                @if ($position !== false)
                    <div class="col-12 col-md-auto" style="color: rgba(255,255,255,.7)">
                        {{ __('Lesson :current of :total', ['current' => $position + 1, 'total' => $lessons->count()]) }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            @if ($lessons->isNotEmpty())
                <div class="card mb-3" id="lesson-progress" data-live-region>
                    <div class="card-body py-3">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                            <span class="fw-bold">
                                @if ($percent === 100)
                                    <i class="bx bxs-badge-check text-green me-1"></i>{{ __('You finished the course!') }}
                                @else
                                    <i class="bx bx-trending-up text-green me-1"></i>{{ __('You have reached :percent% of the course', ['percent' => $percent]) }}
                                @endif
                            </span>
                            <span class="text-secondary">
                                {{ __(':done of :total lessons', ['done' => $doneCount, 'total' => $lessons->count()]) }}
                                @if ($percent < 100)
                                    · {{ __(':percent% left', ['percent' => 100 - $percent]) }}
                                @endif
                            </span>
                        </div>
                        <div class="progress progress-lg" role="progressbar" aria-label="{{ __('Course progress') }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar bg-green" style="width: {{ $percent }}%; transition: width .6s ease">{{ $percent > 8 ? $percent.'%' : '' }}</div>
                        </div>
                    </div>
                </div>
            @endif
            <div class="row row-cards">
                <div class="col-lg-8">
                    @if ($content)
                        <div class="card mb-3">
                            @include('course._content')
                            <div class="card-footer d-flex flex-wrap align-items-center gap-2" id="lesson-actions" data-live-region>
                                @include('course._user-action')
                                @if ($isDone)
                                    <span class="badge bg-green-lt fs-5"><i class="bx bx-check-double"></i> {{ __('Completed') }}</span>
                                @elseif (! $content->isQuiz() && ! $content->isExercise())
                                    <span class="text-secondary small" id="auto-complete-hint">
                                        <i class="bx bx-time-five me-1"></i>{{ $content->type === 'video' ? __('Completes when you finish the video') : __('Completes when you reach the end of the lesson') }}
                                    </span>
                                @endif
                                <div class="ms-auto btn-list">
                                    <a href="{{ route('course.content.previous', ['title' => $course->title, 'token' => $content->token]) }}" @class(['btn', 'disabled' => $position === 0])>
                                        <i class="bx bx-chevron-left"></i> {{ __('Previous page') }}
                                    </a>
                                    <a href="{{ route('course.content.next', ['title' => $course->title, 'token' => $content->token]) }}" @class(['btn btn-primary', 'disabled' => $position === $lessons->count() - 1])>
                                        {{ __('Next Page') }} <i class="bx bx-chevron-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        @if ($content->description)
                            <div class="card mb-3">
                                <div class="card-header"><h3 class="card-title">{{ __('Description') }}</h3></div>
                                <div class="card-body markdown">{!! clean($content->description) !!}</div>
                            </div>
                        @endif

                        @if (! $isDone && ! $content->isQuiz() && ! $content->isExercise())
                            <div id="lesson-end" data-complete-url="{{ route('course.content.complete', ['title' => $course->title, 'token' => $content->token]) }}" data-type="{{ $content->type }}" aria-hidden="true"></div>
                            <script src="{{ asset('js/lesson-autocomplete.js') }}?v=1" defer></script>
                        @endif

                        @if ($content->type === 'video' && $position !== false && $position < $lessons->count() - 1)
                            <div id="next-lesson" hidden
                                 data-next-url="{{ route('course.content.next', ['title' => $course->title, 'token' => $content->token]) }}"
                                 data-next-title="{{ $lessons[$position + 1]->title }}"
                                 data-label-next="{{ __('Next lesson') }}"
                                 data-label-in="{{ __('Starts in :seconds seconds', ['seconds' => '__S__']) }}"
                                 data-label-go="{{ __('Go now') }}"
                                 data-label-cancel="{{ __('Stay here') }}"></div>
                            <script src="{{ asset('js/lesson-next-countdown.js') }}?v=1" defer></script>
                        @endif

                        @include('course._user-comments')
                    @else
                        <div class="card">
                            <div class="empty">
                                <div class="empty-icon"><i class="bx bx-book-open fs-1"></i></div>
                                <p class="empty-title">{{ __('This course has no lessons yet.') }}</p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-4">
                    <div class="card sticky-top" style="top: 1rem; z-index: 1;" id="lesson-sidebar" data-live-region>
                        <div class="card-header">
                            <h3 class="card-title">{{ __('Course Contents') }}</h3>
                            <div class="card-actions text-secondary small">{{ __(':done of :total lessons', ['done' => $doneCount, 'total' => $lessons->count()]) }}</div>
                        </div>
                        <div class="list-group list-group-flush overflow-auto" style="max-height: 70vh">
                            @foreach ($contents as $item)
                                @if ($item->isSection())
                                    <div class="list-group-header fw-bold">{{ $item->title }}</div>
                                @else
                                    <a href="{{ route('course.content.get', ['title' => $course->title, 'token' => $item->token]) }}"
                                       @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => $content?->id === $item->id])>
                                        <i class="bx {{ $lessonIcons[$item->type] ?? 'bx-book' }} fs-2 text-secondary"></i>
                                        <span class="flex-fill">{{ $item->title }}</span>
                                        @if ($completedIds->contains($item->id))
                                            <i class="bx bxs-check-circle text-green fs-2" title="{{ __('Completed') }}"></i>
                                        @else
                                            <i class="bx bx-circle text-secondary opacity-50 fs-2" aria-hidden="true"></i>
                                        @endif
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
