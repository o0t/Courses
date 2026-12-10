@extends('layouts.app')
@section('title', __('My projects and reviews'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('My projects and reviews')" :subtitle="__('Send your project links and follow your teacher’s feedback')" />
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    @include('account._nav')
                    <div class="col-12 col-md-9">
                        <div class="card-body">
                            @if ($courses->isNotEmpty())
                                <form method="POST" action="{{ route('account.projects.store') }}" class="card card-sm bg-body-tertiary mb-4">
                                    @csrf
                                    <div class="card-body">
                                        <h3 class="mb-3"><i class="bx bx-upload me-1"></i>{{ __('Submit a project') }}</h3>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label required" for="submission-course">{{ __('Course') }}</label>
                                                <select id="submission-course" name="course_id" class="form-select @error('course_id') is-invalid @enderror" required>
                                                    @foreach ($courses as $course)
                                                        <option value="{{ $course->id }}" @selected((int) old('course_id', request('course')) === $course->id)>{{ $course->title }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label required" for="submission-title">{{ __('Project title') }}</label>
                                                <input type="text" id="submission-title" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" required minlength="3" maxlength="255" list="suggested-projects">
                                                <datalist id="suggested-projects">
                                                    @foreach ($courses as $course)
                                                        @foreach ($course->AboutCourse?->practical_projects ?? [] as $project)
                                                            <option value="{{ $project['title'] }}">
                                                        @endforeach
                                                    @endforeach
                                                </datalist>
                                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label required" for="submission-repo">{{ __('Code link') }}</label>
                                                <input type="url" id="submission-repo" name="repository_url" value="{{ old('repository_url') }}" class="form-control @error('repository_url') is-invalid @enderror" placeholder="https://github.com/…" required dir="ltr">
                                                @error('repository_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="submission-demo">{{ __('Live demo link') }} <span class="text-secondary">({{ __('optional') }})</span></label>
                                                <input type="url" id="submission-demo" name="demo_url" value="{{ old('demo_url') }}" class="form-control @error('demo_url') is-invalid @enderror" placeholder="https://…" dir="ltr">
                                                @error('demo_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label" for="submission-notes">{{ __('Notes for the reviewer') }}</label>
                                                <textarea id="submission-notes" name="notes" class="form-control" rows="2" maxlength="3000">{{ old('notes') }}</textarea>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary mt-3"><i class="bx bx-send me-1"></i>{{ __('Send for review') }}</button>
                                    </div>
                                </form>
                            @endif

                            <h3 class="mb-3">{{ __('Submitted projects') }}</h3>
                            @forelse ($submissions as $submission)
                                @php [$badgeClass, $badgeLabel] = $submission->statusBadge(); @endphp
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="d-flex flex-wrap align-items-start gap-2">
                                            <div class="flex-fill">
                                                <h4 class="mb-1">{{ $submission->title }}</h4>
                                                <div class="text-secondary small">{{ $submission->course?->title }} · {{ $submission->created_at->diffForHumans() }}</div>
                                            </div>
                                            @if ($submission->grade !== null)
                                                <span class="badge bg-yellow-lt fs-5"><i class="bx bxs-star"></i> {{ $submission->grade }}/100</span>
                                            @endif
                                            <span class="badge {{ $badgeClass }} fs-5">{{ __($badgeLabel) }}</span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            <a href="{{ $submission->repository_url }}" target="_blank" rel="noopener nofollow" class="btn btn-sm"><i class="bx bx-code-alt me-1"></i>{{ __('Code') }}</a>
                                            @if ($submission->demo_url)
                                                <a href="{{ $submission->demo_url }}" target="_blank" rel="noopener nofollow" class="btn btn-sm"><i class="bx bx-link-external me-1"></i>{{ __('Demo') }}</a>
                                            @endif
                                        </div>
                                        @if ($submission->feedback)
                                            <div class="mt-3 p-3 rounded bg-body-tertiary">
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    @if ($submission->reviewer)<x-avatar :user="$submission->reviewer" size="xs" />@endif
                                                    <strong>{{ $submission->reviewer?->first_name }} {{ $submission->reviewer?->last_name }}</strong>
                                                    <span class="text-secondary small">{{ $submission->reviewed_at?->diffForHumans() }}</span>
                                                </div>
                                                <div style="white-space: pre-line">{{ $submission->feedback }}</div>
                                            </div>
                                        @endif
                                        @if ($submission->status === \App\Models\ProjectSubmission::STATUS_CHANGES)
                                            <form method="POST" action="{{ route('account.projects.resubmit', $submission) }}" class="row g-2 mt-2">
                                                @csrf
                                                @method('PUT')
                                                <div class="col-md-5"><input type="url" name="repository_url" value="{{ $submission->repository_url }}" class="form-control form-control-sm" required dir="ltr" aria-label="{{ __('Code link') }}"></div>
                                                <div class="col-md-4"><input type="url" name="demo_url" value="{{ $submission->demo_url }}" class="form-control form-control-sm" dir="ltr" placeholder="{{ __('Live demo link') }}" aria-label="{{ __('Live demo link') }}"></div>
                                                <div class="col-md-3"><button class="btn btn-sm btn-primary w-100"><i class="bx bx-revision me-1"></i>{{ __('Send again') }}</button></div>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="empty">
                                    <div class="empty-icon"><i class="bx bx-rocket fs-1"></i></div>
                                    <p class="empty-title">{{ __('No projects yet') }}</p>
                                    <p class="empty-subtitle text-secondary">{{ __('Build a course project and send its link for review.') }}</p>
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
