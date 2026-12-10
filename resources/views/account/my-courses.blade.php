@extends('layouts.app')
@section('title', __('My courses'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('My courses')" :subtitle="__('Continue where you left off')" />
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    @include('account._nav')
                    <div class="col-12 col-md-9">
                        <div class="card-body">
                            @forelse ($courses as $item)
                                @php($course = $item['course'])
                                <div class="d-flex align-items-center gap-3 py-3 @if (! $loop->last) border-bottom @endif">
                                    <img src="{{ asset($course->photo) }}" alt="" class="rounded bg-body-tertiary p-1" style="width: 72px; height: 72px; object-fit: contain;">
                                    <div class="flex-fill">
                                        <a href="{{ route('course.view', $course->url) }}" class="fw-medium text-reset">{{ $course->title }}</a>
                                        <div class="text-secondary small mb-2">{{ $course->User?->first_name }} {{ $course->User?->last_name }}</div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress progress-sm flex-fill" style="max-width: 280px">
                                                <div class="progress-bar" style="width: {{ $item['progress'] }}%" role="progressbar" aria-valuenow="{{ $item['progress'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <span class="text-secondary small">{{ $item['progress'] }}%</span>
                                        </div>
                                    </div>
                                    <a href="{{ route('course.content', $course->title) }}" class="btn btn-primary">
                                        {{ $item['progress'] > 0 ? __('Continue') : __('Start') }}
                                    </a>
                                </div>
                            @empty
                                <div class="empty">
                                    <div class="empty-icon"><i class="bx bx-book-open fs-1"></i></div>
                                    <p class="empty-title">{{ __('You have not joined any course yet') }}</p>
                                    <div class="empty-action"><a href="{{ route('index') }}" class="btn btn-primary">{{ __('Browse courses') }}</a></div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
