{{-- A ticket's conversation and reply box. Expects $report, $replyRoute and $attachmentRoute (or null). --}}
<div class="card" id="ticket-thread" data-live-region data-live-poll="20">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div>
            <h3 class="card-title mb-1">{{ $report->title }}</h3>
            <div class="text-secondary small">{{ __('Opened :time', ['time' => $report->created_at?->diffForHumans()]) }}</div>
        </div>
        @include('report._status')
    </div>

    <div class="card-body">
        <div class="d-flex flex-column gap-3">
            @foreach (collect([(object) ['user' => $report->user, 'body' => $report->description, 'created_at' => $report->created_at, 'first' => true]])->concat($report->messages) as $message)
                @php($fromSupport = $message->user && $message->user->isNot($report->user))
                <div @class(['d-flex gap-2', 'flex-row-reverse' => $fromSupport])>
                    <x-avatar :user="$message->user" size="sm" />
                    <div @class(['p-3 rounded-3 border', 'bg-primary-lt' => $fromSupport, 'bg-body-tertiary' => ! $fromSupport]) style="max-width: min(36rem, 85%)">
                        <div class="small fw-bold mb-1">
                            {{ $message->user?->first_name }} {{ $message->user?->last_name }}
                            @if ($fromSupport)
                                <span class="badge bg-blue-lt ms-1">{{ __('Support team') }}</span>
                            @endif
                            <span class="text-secondary fw-normal ms-1">· {{ $message->created_at?->diffForHumans() }}</span>
                        </div>
                        <div style="white-space: pre-line">{{ $message->body }}</div>
                        @if (($message->first ?? false) && $report->attachment && $attachmentRoute)
                            <a href="{{ $attachmentRoute }}" target="_blank" rel="noopener" class="small d-inline-block mt-2"><i class="bx bx-image me-1"></i>{{ __('View screenshot') }}</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card-footer">
        <form action="{{ $replyRoute }}" method="POST" data-live-target="#ticket-thread" data-live-reset>
            @csrf
            <label class="form-label" for="ticket-reply">{{ $report->isResolved() ? __('Write a reply to reopen this ticket') : __('Your reply') }}</label>
            <textarea id="ticket-reply" name="body" rows="3" maxlength="5000" required class="form-control mb-2 @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
            @error('body')
                <div class="invalid-feedback mb-2">{{ $message }}</div>
            @enderror
            <button type="submit" class="btn btn-primary"><i class="bx bx-send me-1"></i>{{ __('Send reply') }}</button>
        </form>
    </div>
</div>
