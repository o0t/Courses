@extends('layouts.app')
@section('title', __('Reviews and questions'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Reviews and questions')" :pretitle="__('Teaching')" :subtitle="__('Review student projects and answer questions in your courses')" />
    <div class="page-body" id="reviews-body" data-live-region data-live-poll="30">
        <div class="container-xl">
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a href="{{ route('teacher.reviews') }}" @class(['nav-link', 'active' => $tab === 'projects'])>
                        <i class="bx bx-rocket me-1"></i>{{ __('Projects') }}
                        @if ($counts['projects'])<span class="badge bg-red text-white ms-2">{{ $counts['projects'] }}</span>@endif
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('teacher.reviews', ['tab' => 'questions']) }}" @class(['nav-link', 'active' => $tab === 'questions'])>
                        <i class="bx bx-help-circle me-1"></i>{{ __('Unanswered questions') }}
                        @if ($counts['questions'])<span class="badge bg-red text-white ms-2">{{ $counts['questions'] }}</span>@endif
                    </a>
                </li>
            </ul>

            @if ($tab === 'projects')
                <div class="btn-group flex-wrap mb-3" role="group">
                    @foreach (['pending' => 'Waiting for review', 'changes_requested' => 'Changes requested', 'approved' => 'Approved'] as $value => $label)
                        <a href="{{ route('teacher.reviews', ['status' => $value]) }}" @class(['btn', 'btn-primary' => $status === $value])>{{ __($label) }}</a>
                    @endforeach
                </div>

                @forelse ($submissions as $submission)
                    @php [$badgeClass, $badgeLabel] = $submission->statusBadge(); @endphp
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-start gap-3">
                                <x-avatar :user="$submission->user" />
                                <div class="flex-fill">
                                    <h3 class="mb-1">{{ $submission->title }}</h3>
                                    <div class="text-secondary small">{{ $submission->user?->first_name }} {{ $submission->user?->last_name }} · {{ $submission->course?->title }} · {{ $submission->created_at->diffForHumans() }}</div>
                                    @if ($submission->notes)
                                        <div class="mt-2" style="white-space: pre-line">{{ $submission->notes }}</div>
                                    @endif
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <a href="{{ $submission->repository_url }}" target="_blank" rel="noopener nofollow" class="btn btn-sm"><i class="bx bx-code-alt me-1"></i>{{ __('Code') }}</a>
                                        @if ($submission->demo_url)
                                            <a href="{{ $submission->demo_url }}" target="_blank" rel="noopener nofollow" class="btn btn-sm"><i class="bx bx-link-external me-1"></i>{{ __('Demo') }}</a>
                                        @endif
                                    </div>
                                </div>
                                <span class="badge {{ $badgeClass }} fs-5">{{ __($badgeLabel) }}</span>
                            </div>

                            @if ($submission->feedback && ! $submission->isPending())
                                <div class="mt-3 p-3 rounded bg-body-tertiary">
                                    <strong>{{ $submission->reviewer?->first_name }}:</strong>
                                    @if ($submission->grade !== null) <span class="badge bg-yellow-lt">{{ $submission->grade }}/100</span> @endif
                                    <div style="white-space: pre-line">{{ $submission->feedback }}</div>
                                </div>
                            @endif

                            @if ($submission->isPending())
                                <form method="POST" action="{{ route('teacher.reviews.project', $submission) }}" class="mt-3 border-top pt-3">
                                    @csrf
                                    @method('PUT')
                                    <div class="row g-2">
                                        <div class="col-md-3">
                                            <select name="decision" class="form-select" required aria-label="{{ __('Decision') }}">
                                                <option value="approved">{{ __('Approve') }}</option>
                                                <option value="changes_requested">{{ __('Request changes') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="number" name="grade" min="0" max="100" class="form-control" placeholder="{{ __('Grade /100') }}" aria-label="{{ __('Grade /100') }}">
                                        </div>
                                        <div class="col-md-5">
                                            <textarea name="feedback" rows="1" class="form-control" placeholder="{{ __('Feedback for the student') }}" required minlength="5" aria-label="{{ __('Feedback for the student') }}"></textarea>
                                        </div>
                                        <div class="col-md-2"><button class="btn btn-primary w-100">{{ __('Save review') }}</button></div>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="card"><div class="empty">
                        <div class="empty-icon"><i class="bx bx-check-double fs-1"></i></div>
                        <p class="empty-title">{{ __('Nothing here') }}</p>
                        <p class="empty-subtitle text-secondary">{{ __('New student projects will appear here.') }}</p>
                    </div></div>
                @endforelse
                {{ $submissions->links() }}
            @else
                @forelse ($questions as $question)
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex gap-3">
                                <x-avatar :user="$question->User" />
                                <div class="flex-fill">
                                    <div class="text-secondary small mb-1">
                                        <strong class="text-body">{{ $question->User?->first_name }} {{ $question->User?->last_name }}</strong>
                                        · {{ $question->content?->course?->title }} ›
                                        <a href="{{ route('course.content.get', ['title' => $question->content?->course?->title, 'token' => $question->content?->token]) }}#comment-{{ $question->id }}">{{ $question->content?->title }}</a>
                                        · {{ $question->created_at->diffForHumans() }}
                                    </div>
                                    <div class="markdown">{!! clean($question->comment) !!}</div>
                                    <form method="POST" action="{{ route('course.comment.reply', $question->token) }}" class="d-flex gap-2 mt-2">
                                        @csrf
                                        <input type="hidden" name="back" value="reviews">
                                        <textarea name="comment" rows="1" class="form-control" placeholder="{{ __('Write a reply…') }}" required aria-label="{{ __('Reply') }}"></textarea>
                                        <button class="btn btn-primary">{{ __('Reply') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="card"><div class="empty">
                        <div class="empty-icon"><i class="bx bx-happy-beaming fs-1"></i></div>
                        <p class="empty-title">{{ __('All questions are answered') }}</p>
                    </div></div>
                @endforelse
                {{ $questions->links() }}
            @endif
        </div>
    </div>
</div>
@endsection
