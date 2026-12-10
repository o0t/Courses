@extends('layouts.app')
@section('title', __($path->title))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__($path->title)" :pretitle="__('Learning path')" :subtitle="__($path->summary)">
        <x-slot:actions>
            <span class="badge bg-{{ $path->color }} fs-5">{{ trans_choice(':count course|:count courses', $courses->count()) }}</span>
            @if ($courses->isNotEmpty())
                <span class="badge fs-5 text-white" style="background: rgba(255,255,255,.14)">{{ __(':done of :total joined', ['done' => $joinedCourseIds->count(), 'total' => $courses->count()]) }}</span>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row g-3 g-lg-4">
                <div class="col-lg-8">
                    <h3 class="mb-3">{{ __('Course sequence') }}</h3>
                    <ul class="steps steps-vertical steps-{{ $path->color }}">
                        @foreach ($courses as $course)
                            @php($joined = $joinedCourseIds->contains($course->id))
                            <li @class(['step-item', 'active' => $joined])>
                                <div class="card mb-3">
                                    <div class="card-body d-flex flex-wrap align-items-center gap-3">
                                        <span class="avatar avatar-lg bg-body-tertiary">
                                            <img src="{{ asset($course->photo) }}" alt="" style="object-fit: contain;" class="p-1">
                                        </span>
                                        <div class="flex-fill">
                                            <div class="text-secondary small">{{ __('Step :number', ['number' => $loop->iteration]) }}</div>
                                            <h3 class="mb-1"><a href="{{ route('course.view', $course->url) }}" class="text-reset">{{ $course->title }}</a></h3>
                                            <div class="d-flex flex-wrap gap-2 text-secondary small">
                                                <span class="badge bg-secondary-lt">{{ __(ucfirst($course->level)) }}</span>
                                                @if ($course->language)
                                                    <span class="badge bg-purple-lt">{{ $course->language }}</span>
                                                @endif
                                                <span><i class="bx bx-book-open"></i> {{ trans_choice(':count lesson|:count lessons', $course->count_lessons) }}</span>
                                                <span><i class="bx bx-group"></i> {{ number_format($course->subscribers) }}</span>
                                            </div>
                                        </div>
                                        @if ($joined)
                                            <a href="{{ route('course.content', $course->title) }}" class="btn btn-success"><i class="bx bx-play me-1"></i>{{ __('Continue') }}</a>
                                        @else
                                            <a href="{{ route('course.view', $course->url) }}" class="btn btn-outline-primary">{{ __('View course') }}</a>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-lg-4">
                    <div class="card sticky-lg-top" style="top: 1rem;">
                        <div class="card-body">
                            <span class="avatar avatar-lg bg-{{ $path->color }}-lt mb-3"><i class="bx {{ $path->icon }} fs-1"></i></span>
                            <h3>{{ __('About this path') }}</h3>
                            <p class="text-secondary">{{ __($path->description) }}</p>
                            <div class="datagrid">
                                <div class="datagrid-item">
                                    <div class="datagrid-title">{{ __('Level') }}</div>
                                    <div class="datagrid-content">{{ __($path->level === 'all' ? 'For everyone' : ucfirst($path->level)) }}</div>
                                </div>
                                <div class="datagrid-item">
                                    <div class="datagrid-title">{{ __('Lessons') }}</div>
                                    <div class="datagrid-content">{{ $courses->sum('count_lessons') }}</div>
                                </div>
                                <div class="datagrid-item">
                                    <div class="datagrid-title">{{ __('Teachers') }}</div>
                                    <div class="datagrid-content">{{ $courses->pluck('user_id')->unique()->count() }}</div>
                                </div>
                                <div class="datagrid-item">
                                    <div class="datagrid-title">{{ __('Price') }}</div>
                                    <div class="datagrid-content">{{ $courses->contains('subscribers_status', 'paid') ? __('Paid') : __('Free') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
