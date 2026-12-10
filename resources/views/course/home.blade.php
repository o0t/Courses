@extends('layouts.app')
@section('title', $course->title)
@section('content')
@php($lessonIcons = ['video' => 'bx-play-circle', 'file' => 'bx-file', 'txt' => 'bx-text'])
<div class="page-wrapper">
    <div class="page-header d-print-none" data-bs-theme="dark">
        <div class="container-xl">
            <div class="d-flex gap-1 mb-2 flex-wrap">
                @foreach ($course->tags as $tag)
                    <a href="{{ route('category', $tag->name) }}" class="badge bg-blue text-white">{{ __($tag->name) }}</a>
                @endforeach
                <span class="badge bg-secondary-lt">{{ __(ucfirst($course->level)) }}</span>
            </div>
            <h2 class="page-title fs-1 text-white">{{ $course->title }}</h2>
            <div class="mt-2 d-flex flex-wrap gap-3 align-items-center" style="color: rgba(255,255,255,.7)">
                @if ($course->User)
                    <span class="d-flex align-items-center gap-2"><x-avatar :user="$course->User" size="xs" /> {{ $course->User->first_name }} {{ $course->User->last_name }}</span>
                @endif
                @if ($course->rating)
                    <span class="text-yellow"><i class="bx bxs-star"></i> {{ number_format($course->rating, 1) }}</span>
                @endif
                <span><i class="bx bx-group"></i> {{ trans_choice(':count student|:count students', $course->subscribers) }}</span>
                <span><i class="bx bx-book-open"></i> {{ trans_choice(':count lesson|:count lessons', $course->count_lessons) }}</span>
                <span><i class="bx bx-show"></i> {{ number_format($course->views) }}</span>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                <div class="col-lg-8 order-2 order-lg-1">
                    @if ($course->AboutCourse?->course_information)
                        <div class="card mb-3">
                            <div class="card-header"><h3 class="card-title">{{ __('Course information') }}</h3></div>
                            <div class="card-body markdown">{!! clean($course->AboutCourse->course_information) !!}</div>
                        </div>
                    @endif

                    @if ($course->AboutCourse?->learn_course)
                        <div class="card mb-3">
                            <div class="card-header"><h3 class="card-title">{{ __('You will learn in this course') }}</h3></div>
                            <div class="card-body markdown">{!! clean($course->AboutCourse->learn_course) !!}</div>
                        </div>
                    @endif

                    @if (! empty($course->AboutCourse?->practical_projects))
                        <div class="card mb-3">
                            <div class="card-header"><h3 class="card-title"><i class="bx bx-rocket me-1 text-orange"></i>{{ __('Practical projects') }}</h3></div>
                            <div class="list-group list-group-flush">
                                @foreach ($course->AboutCourse->practical_projects as $project)
                                    <div class="list-group-item d-flex gap-3">
                                        <span class="avatar avatar-sm bg-orange-lt fw-bold">{{ $loop->iteration }}</span>
                                        <div>
                                            <div class="fw-medium">{{ $project['title'] ?? '' }}</div>
                                            @if (! empty($project['description']))
                                                <div class="text-secondary">{{ $project['description'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if ($btn_subscriber)
                                <div class="card-footer"><a href="{{ route('account.projects', ['course' => $course->id]) }}" class="btn btn-outline-primary"><i class="bx bx-upload me-1"></i>{{ __('Submit your project') }}</a></div>
                            @endif
                        </div>
                    @endif

                    <div class="card mb-3">
                        <div class="card-header">
                            <h3 class="card-title">{{ __('Course content') }}</h3>
                            <div class="card-actions text-secondary small">{{ trans_choice(':count lesson|:count lessons', $outline->sum(fn ($part) => $part['lessons']->count())) }}</div>
                        </div>
                        @if ($outline->isEmpty())
                            <div class="card-body text-secondary">{{ __('No lessons yet') }}</div>
                        @else
                            <div class="accordion accordion-flush" id="course-outline">
                                @foreach ($outline as $index => $part)
                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button @class(['accordion-button', 'collapsed' => $index > 0]) type="button" data-bs-toggle="collapse" data-bs-target="#outline-{{ $index }}" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}">
                                                <span class="fw-medium">{{ $part['section'] ?? __('Lessons') }}</span>
                                                <span class="text-secondary small ms-auto me-3">{{ $part['lessons']->count() }}</span>
                                            </button>
                                        </h2>
                                        <div id="outline-{{ $index }}" @class(['accordion-collapse collapse', 'show' => $index === 0]) data-bs-parent="#course-outline">
                                            <div class="list-group list-group-flush">
                                                @foreach ($part['lessons'] as $lesson)
                                                    <div class="list-group-item d-flex align-items-center gap-2">
                                                        <i class="bx {{ $lessonIcons[$lesson->type] ?? 'bx-book' }} text-secondary fs-2"></i>
                                                        @if ($btn_subscriber)
                                                            <a href="{{ route('course.content.get', [$course->title, $lesson->token]) }}" class="text-reset">{{ $lesson->title }}</a>
                                                        @else
                                                            <span>{{ $lesson->title }}</span>
                                                            <i class="bx bx-lock-alt text-secondary ms-auto"></i>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="row row-cards">
                        @if ($course->AboutCourse?->recommended_course)
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-header"><h3 class="card-title">{{ __('Requirements') }}</h3></div>
                                    <div class="card-body markdown">{!! clean($course->AboutCourse->recommended_course) !!}</div>
                                </div>
                            </div>
                        @endif
                        @if ($course->AboutCourse?->benefits_course)
                            <div class="col-md-6">
                                <div class="card h-100">
                                    <div class="card-header"><h3 class="card-title">{{ __('Who benefits from this course') }}</h3></div>
                                    <div class="card-body markdown">{!! clean($course->AboutCourse->benefits_course) !!}</div>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($course->User)
                        <div class="card mt-3">
                            <div class="card-body d-flex gap-3">
                                <x-avatar :user="$course->User" size="lg" />
                                <div>
                                    <div class="text-secondary small">{{ __('Your teacher') }}</div>
                                    <h3 class="mb-1">{{ $course->User->first_name }} {{ $course->User->last_name }}</h3>
                                    <p class="text-secondary mb-0">{{ $course->User->about }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-4 order-1 order-lg-2">
                    <div class="card sticky-top" style="top: 1rem; z-index: 1;">
                        @if ($course->introductory_video)
                            <video controls preload="metadata" class="card-img-top bg-dark" controlsList="nodownload" poster="{{ asset($course->photo) }}">
                                <source src="{{ route('course.introductory_video', $course->url) }}" type="video/{{ $extension === 'mov' ? 'quicktime' : ($extension ?: 'mp4') }}">
                            </video>
                        @else
                            <div class="card-img-top bg-body-tertiary text-center p-4">
                                <img src="{{ asset($course->photo) }}" alt="" style="max-height: 180px; object-fit: contain;">
                            </div>
                        @endif
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="h2 mb-0">{{ $course->isPaid() ? \App\Models\Order::money($course->price) : __('Free') }}</span>
                                <span class="text-secondary small">{{ __('Full lifetime access') }}</span>
                            </div>

                            @if ($btn_subscriber)
                                <a href="{{ route('course.content', $course->title) }}" class="btn btn-primary w-100">
                                    <i class="bx bx-play-circle me-2"></i>{{ __('Watch the course') }}
                                </a>
                            @elseif ($course->isPaid())
                                <a href="{{ route('checkout.show', $course->title) }}" class="btn btn-primary w-100">
                                    <i class="bx bx-cart me-2"></i>{{ __('Buy the course') }}
                                </a>
                                <div class="text-secondary small text-center mt-2">{{ __('Demo payment: no real money is charged.') }}</div>
                            @else
                                <form action="{{ route('course.subscribe', $course->title) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bx bx-log-in-circle me-2"></i>{{ __('Join the course now') }}
                                    </button>
                                </form>
                                @guest
                                    <div class="text-secondary small text-center mt-2">{{ __('You will be asked to sign in first.') }}</div>
                                @endguest
                            @endif

                            <ul class="list-unstyled mt-4 mb-0 d-grid gap-2 text-secondary">
                                <li><i class="bx bx-video me-2"></i>{{ trans_choice(':count video|:count videos', $course->count_videos) }}</li>
                                <li><i class="bx bx-book-open me-2"></i>{{ trans_choice(':count lesson|:count lessons', $course->count_lessons) }}</li>
                                <li><i class="bx bx-signal-3 me-2"></i>{{ __('Level') }}: {{ __(ucfirst($course->level)) }}</li>
                                <li><i class="bx bx-message-dots me-2"></i>{{ __('Ask questions under every lesson') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
