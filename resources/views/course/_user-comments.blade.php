@php($comments = $content->Comments()->with('user')->latest()->get())
@php($assistantIds = $course->assistants()->pluck('users.id'))
<div class="card" id="comments">
    <div class="card-header">
        <h3 class="card-title"><i class="bx bx-message-dots me-2"></i>{{ __('Comments') }} <span class="badge bg-secondary-lt ms-1">{{ $comments->count() }}</span></h3>
    </div>

    @if ($content->allow_comments === 'yes')
        <div class="card-body">
            <form action="{{ route('course.comment.create', $content->token) }}" method="POST" class="d-flex gap-3">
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
                <div class="list-group-item">
                    <div class="d-flex gap-3">
                        <x-avatar :user="$comment->user" />
                        <div class="flex-fill">
                            <div class="d-flex align-items-center gap-2">
                                <strong>{{ $comment->user?->first_name }} {{ $comment->user?->last_name }}</strong>
                                @if ($comment->user_id === $course->user_id)
                                    <span class="badge bg-green-lt">{{ __('Teacher') }}</span>
                                @elseif ($assistantIds->contains($comment->user_id))
                                    <span class="badge bg-purple-lt">{{ __('Assistant') }}</span>
                                @endif
                                <span class="text-secondary small ms-auto">{{ $comment->created_at?->diffForHumans() }}</span>
                            </div>
                            <div class="markdown mt-1">{!! clean($comment->comment) !!}</div>
                            @php($likedComment = Auth::user()->hasLikes_comments($content->id, $comment->id))
                            <a href="{{ route('course.comment.like', ['content_token' => $content->token, 'id' => $comment->id]) }}" class="btn btn-sm btn-ghost-secondary mt-1 {{ $likedComment ? 'text-red' : '' }}">
                                <i class="bx {{ $likedComment ? 'bxs-heart' : 'bx-heart' }} me-1"></i>{{ __('Like') }}
                            </a>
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
