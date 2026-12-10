@extends('layouts.app')
@section('title', __('Learning paths'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Learning paths')" :pretitle="__('Step by step')" :subtitle="__('Follow a complete path of courses in the right order, from your first line of code to a job-ready portfolio.')" />

    <div class="page-body">
        <div class="container-xl">
            @if ($paths->isEmpty())
                <div class="empty">
                    <div class="empty-icon"><i class="bx bx-git-branch fs-1"></i></div>
                    <p class="empty-title">{{ __('No learning paths yet') }}</p>
                    <div class="empty-action"><a href="{{ route('courses.catalog') }}" class="btn btn-primary">{{ __('Browse courses') }}</a></div>
                </div>
            @else
                <div class="row row-cards">
                    @foreach ($paths as $path)
                        <div class="col-md-6 col-lg-4">
                            <a href="{{ route('paths.show', $path) }}" class="card card-link card-link-pop h-100 text-reset text-decoration-none">
                                <div class="card-status-top bg-{{ $path->color }}"></div>
                                <div class="card-body d-flex flex-column">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <span class="avatar avatar-md bg-{{ $path->color }}-lt"><i class="bx {{ $path->icon }} fs-2"></i></span>
                                        <div>
                                            <h3 class="card-title mb-1">{{ __($path->title) }}</h3>
                                            <span class="badge bg-secondary-lt">{{ __($path->level === 'all' ? 'For everyone' : ucfirst($path->level)) }}</span>
                                        </div>
                                    </div>
                                    <p class="text-secondary line-clamp-3">{{ __($path->summary) }}</p>
                                    <div class="mt-auto">
                                        <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                                            @foreach ($path->courses as $course)
                                                <img src="{{ asset($course->photo) }}" alt="{{ $course->title }}" title="{{ $course->title }}" class="rounded bg-body-tertiary p-1" style="width: 36px; height: 36px; object-fit: contain;">
                                                @unless ($loop->last)<i class="bx bx-chevron-right text-secondary rtl-flip"></i>@endunless
                                            @endforeach
                                        </div>
                                        <div class="d-flex justify-content-between text-secondary small">
                                            <span><i class="bx bx-book-open"></i> {{ trans_choice(':count course|:count courses', $path->courses->count()) }}</span>
                                            <span><i class="bx bx-play-circle"></i> {{ trans_choice(':count lesson|:count lessons', $path->courses->sum('count_lessons')) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
