@php
    $comments = $content->Comments()->whereNull('parent_id')->with(['user', 'replies.user'])->latest()->get();
    $assistantIds = $course->assistants()->pluck('users.id');
    $roleBadge = function ($userId) use ($course, $assistantIds) {
        if ($userId === $course->user_id) {
            return ['bg-green-lt', __('Teacher')];
        }

        return $assistantIds->contains($userId) ? ['bg-purple-lt', __('Assistant')] : null;
    };
@endphp
<div class="card" id="comments" data-live-region data-live-poll="15">
    <div class="card-header">
        <h3 class="card-title"><i class="bx bx-message-dots me-2"></i>{{ __('Questions and discussion') }} <span class="badge bg-secondary-lt ms-1">{{ $comments->count() }}</span></h3>
    </div>

    @if ($content->allow_comments === 'yes')
        <div class="card-body">
            <form action="{{ route('course.comment.create', $content->token) }}" method="POST" class="d-flex gap-3" data-live-target="#comments" data-live-reset>
                @csrf
                <x-avatar :user="Auth::user()" />
                <div class="flex-fill">
                    <textarea name="comment" rows="3" maxlength="5000" required class="form-control @error('comment') is-invalid @enderror" placeholder="{{ __('Ask a question or share what you learned…') }}">{{ old('comment') }}</textarea>
                    @error('comment')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="text-end mt-2">
                        <button type="submit" class="btn btn-primary"><i class="bx bx-send me-2"></i>{{ __('Send') }}</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="list-group list-group-flush">
            @forelse ($comments as $comment)
                <div class="list-group-item" id="comment-{{ $comment->id }}">
                    <div class="d-flex gap-3">
                        <x-avatar :user="$comment->user" />
                        <div class="flex-fill">
                            <div class="d-flex align-items-center gap-2">
                                <strong>{{ $comment->user?->first_name }} {{ $comment->user?->last_name }}</strong>
                                @if ($badge = $roleBadge($comment->user_id))
                                    <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                                @endif
                                <span class="text-secondary small ms-auto">{{ $comment->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="markdown mt-1">{!! clean($comment->comment) !!}</div>
                            @php $likedComment = Auth::user()->hasLikes_comments($content->id, $comment->id); @endphp
                            <div class="d-flex gap-1 mt-1">
                                <form action="{{ route('course.comment.like', ['content_token' => $content->token, 'id' => $comment->id]) }}" method="POST" data-live-target="#comments">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-ghost-secondary {{ $likedComment ? 'text-red' : '' }}">
                                    <i class="bx {{ $likedComment ? 'bxs-heart' : 'bx-heart' }} me-1"></i>{{ __('Like') }}
                                    </button>
                                </form>
                                <button type="button" class="btn btn-sm btn-ghost-secondary" data-bs-toggle="collapse" data-bs-target="#reply-form-{{ $comment->id }}" aria-expanded="false">
                                    <i class="bx bx-reply me-1"></i>{{ __('Reply') }}
                                </button>
                            </div>

                            @if ($comment->replies->isNotEmpty())
                                <div class="mt-2 ps-3 border-start">
                                    @foreach ($comment->replies as $reply)
                                        <div class="d-flex gap-2 py-2" id="comment-{{ $reply->id }}">
                                            <x-avatar :user="$reply->user" size="sm" />
                                            <div class="flex-fill">
                                                <div class="d-flex align-items-center gap-2">
                                                    <strong class="small">{{ $reply->user?->first_name }} {{ $reply->user?->last_name }}</strong>
                                                    @if ($badge = $roleBadge($reply->user_id))
                                                        <span class="badge {{ $badge[0] }}">{{ $badge[1] }}</span>
                                                    @endif
                                                    <span class="text-secondary small ms-auto">{{ $reply->created_at?->diffForHumans() }}</span>
                                                </div>
                                                <div class="markdown">{!! clean($reply->comment) !!}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <form action="{{ route('course.comment.reply', $comment->token) }}" method="POST" class="collapse mt-2" id="reply-form-{{ $comment->id }}" data-live-target="#comments">
                                @csrf
                                <div class="d-flex gap-2">
                                    <textarea name="comment" rows="1" maxlength="5000" required class="form-control" placeholder="{{ __('Write a reply…') }}" aria-label="{{ __('Reply') }}"></textarea>
                                    <button type="submit" class="btn btn-primary">{{ __('Reply') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="list-group-item text-secondary text-center py-4">{{ __('No comments yet. Be the first to ask a question!') }}</div>
            @endforelse
        </div>
    @else
        <div class="card-body text-secondary text-center">{{ __('Comments are closed') }}</div>
    @endif
</div>
