@extends('layouts.app')
@section('title', __('Course management'))
@section('content')
@php
    $statusBadges = [
        'waiting' => ['bg-yellow-lt', 'Waiting for supervisor approval'],
        'private' => ['bg-azure-lt', 'Invisible to anyone'],
        'general' => ['bg-green-lt', 'Visible to everyone'],
        'customized' => ['bg-orange-lt', 'Visible to specific people'],
        'closed' => ['bg-red-lt', 'Closed by admin'],
    ];
@endphp
<div class="page-wrapper">
    <x-page-header :pretitle="__('Teacher dashboard')" :title="__('Welcome back, :name', ['name' => Auth::user()->first_name])">
        <x-slot:actions>
            <a href="{{ route('teacher.earnings') }}" class="btn btn-outline-light"><i class="bx bx-wallet me-1"></i>{{ __('My earnings') }}</a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-report">
                <i class="bx bx-plus me-1"></i>{{ __('Create a Course') }}
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards mb-4">
                @foreach ($stats as $stat)
                    <div class="col-6 col-lg-3">
                        <div class="card card-sm">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="avatar avatar-md bg-{{ $stat['color'] }}-lt"><i class="bx {{ $stat['icon'] }} fs-1"></i></span>
                                <div>
                                    <div class="h2 mb-0">{{ number_format($stat['value']) }}</div>
                                    <div class="text-secondary">{{ __($stat['label']) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row row-cards">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ __('My Courses') }}</h3></div>
                        @if ($Courses->isEmpty())
                            <div class="empty">
                                <div class="empty-icon"><i class="bx bx-book-add fs-1"></i></div>
                                <p class="empty-title">{{ __('You have no courses yet') }}</p>
                                <div class="empty-action">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-report">{{ __('Create your first course') }}</button>
                                </div>
                            </div>
                        @else
                            <div class="list-group list-group-flush">
                                @foreach ($Courses as $Course)
                                    @php([$badge, $hint] = $statusBadges[$Course->status] ?? ['bg-secondary-lt', ''])
                                    <div class="list-group-item">
                                        <div class="row align-items-center g-3">
                                            <div class="col-auto">
                                                <img src="{{ asset($Course->photo) }}" alt="" class="rounded bg-body-tertiary p-1" style="width: 56px; height: 56px; object-fit: contain;">
                                            </div>
                                            <div class="col">
                                                <a href="{{ route('teacher.course.info', $Course->url) }}" class="fw-medium text-reset">{{ $Course->title }}</a>
                                                <div class="text-secondary small d-flex flex-wrap gap-3 mt-1">
                                                    <span class="badge {{ $badge }}" title="{{ __($hint) }}" data-bs-toggle="tooltip">{{ __(['private' => 'Draft', 'customized' => 'Draft', 'waiting' => 'In review', 'general' => 'Live', 'closed' => 'Closed'][$Course->status] ?? $Course->status) }}</span>
                                                    <span><i class="bx bx-group"></i> {{ $Course->subscribers }}</span>
                                                    <span><i class="bx bx-book-open"></i> {{ $Course->count_lessons }}</span>
                                                    <span><i class="bx bx-show"></i> {{ number_format($Course->views) }}</span>
                                                </div>
                                            </div>
                                            <div class="col-auto">
                                                <div class="btn-list">
                                                    <a href="{{ route('teacher.course.contents.home', $Course->url) }}" class="btn btn-sm btn-primary"><i class="bx bx-list-ul me-1"></i>{{ __('Lessons') }}</a>
                                                    <a href="{{ route('teacher.course.settings', $Course->url) }}" class="btn btn-sm btn-icon" title="{{ __('Settings') }}" data-bs-toggle="tooltip"><i class="bx bx-cog"></i></a>
                                                    <a href="{{ route('course.view', $Course->url) }}" class="btn btn-sm btn-icon" title="{{ __('View as student') }}" data-bs-toggle="tooltip"><i class="bx bx-show"></i></a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card" id="teacher-questions" data-live-region data-live-poll="30">
                        <div class="card-header"><h3 class="card-title">{{ __('Latest student questions') }}</h3></div>
                        <div class="list-group list-group-flush">
                            @forelse ($latestComments as $comment)
                                <a href="{{ $comment->content?->course ? route('course.content.get', [$comment->content->course->title, $comment->content->token]).'#comments' : '#' }}" class="list-group-item list-group-item-action">
                                    <div class="d-flex gap-2">
                                        <x-avatar :user="$comment->user" size="xs" />
                                        <div class="flex-fill">
                                            <div class="small"><strong>{{ $comment->user?->first_name }}</strong> <span class="text-secondary">· {{ $comment->created_at?->diffForHumans() }}</span></div>
                                            <div class="text-secondary small line-clamp-2">{{ strip_tags($comment->comment) }}</div>
                                            <div class="text-secondary small">{{ $comment->content?->title }}</div>
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No comments yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
    {{-- Model --}}

    <div class="modal modal-blur fade" id="modal-report" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">{{ __('Create a Course') }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('teacher.course.create') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">{{ __('Course Title') }}</label>
                        <input type="text" class="form-control" value="{{ old('course-title') }}" name="course-title" placeholder="{{ __('Your course title') }}">
                        {{-- <div class="form-text">{{ __('The name will be visible only to you') }}</div> --}}
                        @error('course-title')
                            <div class="form-text text-danger">{{ $errors->first('course-title') }}</div>
                        @enderror
                    </div>
                    <label class="form-label">{{ __('Course level') }}</label>
                    <div class="form-selectgroup-boxes row mb-3">
                        <div class="col-lg-3">
                        <label class="form-selectgroup-item">
                            <input type="radio" name="level" value="beginner" class="form-selectgroup-input">
                            <span class="form-selectgroup-label d-flex align-items-center p-3">
                            <span class="me-3">
                                <span class="form-selectgroup-check"></span>
                            </span>
                            <span class="form-selectgroup-label-content">
                                <span class="form-selectgroup-title strong mb-1">{{ __('Beginner') }}</span>
                            </span>
                            </span>
                        </label>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-selectgroup-item">
                            <input type="radio" name="level" value="intermediate" class="form-selectgroup-input">
                            <span class="form-selectgroup-label d-flex align-items-center p-3">
                                <span class="me-3">
                                <span class="form-selectgroup-check"></span>
                                </span>
                                <span class="form-selectgroup-label-content">
                                <span class="form-selectgroup-title strong mb-1">{{ __('Intermediate') }}</span>
                                </span>
                            </span>
                            </label>
                        </div>
                        <div class="col-lg-3">
                        <label class="form-selectgroup-item">
                            <input type="radio" name="level" value="professional" class="form-selectgroup-input">
                            <span class="form-selectgroup-label d-flex align-items-center p-3">
                            <span class="me-3">
                                <span class="form-selectgroup-check"></span>
                            </span>
                            <span class="form-selectgroup-label-content">
                                <span class="form-selectgroup-title strong mb-1">{{ __('Professional') }}</span>
                            </span>
                            </span>
                        </label>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-selectgroup-item">
                            <input type="radio" name="level" value="all" class="form-selectgroup-input" checked>
                            <span class="form-selectgroup-label d-flex align-items-center p-3">
                                <span class="me-3">
                                <span class="form-selectgroup-check"></span>
                                </span>
                                <span class="form-selectgroup-label-content">
                                <span class="form-selectgroup-title strong mb-1">{{ __('All levels') }}</span>
                                </span>
                            </span>
                            </label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Course link') }}</label>
                                @if (app()->getLocale() == 'en')
                                    <div class="input-group input-group-flat">
                                    <span class="input-group-text">
                                        {{ url('course') }}/
                                    </span>
                                        <input type="text" class="form-control ps-0" name="course-url"  placeholder="{{ __('Your course link') }}" autocomplete="off">
                                    </div>
                                    @error('course-url')
                                        <div class="form-text text-danger">{{ $errors->first('course-url') }}</div>
                                    @enderror
                                @elseif (app()->getLocale() == 'ar')

                                    <div class="mb-3">
                                        <div class="input-group input-group-flat">
                                        <input type="text" class="form-control text-end pe-0" name="course-url" placeholder="{{ __('Your course link') }}" autocomplete="off">
                                        <span class="input-group-text">
                                            /{{ url('course') }}
                                        </span>
                                        </div>
                                    </div>

                                    @error('course-url')
                                        <div class="form-text text-danger">{{ $errors->first('course-url') }}</div>
                                    @enderror
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" data-bs-dismiss="modal">
                            <!-- Download SVG icon from http://tabler-icons.io/i/plus -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 5l0 14" /><path d="M5 12l14 0" /></svg>
                            {{ __('Create new course') }}
                          </button>
                        <a href="#" class="btn btn-link link-secondary ms-auto" data-bs-dismiss="modal">
                            {{ __('Cancel') }}
                        </a>
                    </div>
                </form>
            </div>


          </div>
        </div>
    </div>
    {{-- Model / End --}}
@endsection
