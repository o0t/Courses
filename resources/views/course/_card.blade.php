{{-- Course card. Expects $course with tags and User loaded. --}}
<div class="card card-link-pop h-100">
    <a href="{{ route('course.view', $course->url) }}" class="d-block bg-body-tertiary text-center p-3">
        <img src="{{ asset($course->photo) }}" alt="{{ $course->title }}" style="height: 140px; width: 100%; object-fit: contain;" loading="lazy">
    </a>
    <div class="card-body d-flex flex-column">
        <div class="d-flex gap-1 mb-2 flex-wrap">
            @foreach ($course->tags as $tag)
                <span class="badge bg-blue-lt">{{ __($tag->name) }}</span>
            @endforeach
            <span class="badge bg-secondary-lt">{{ __(ucfirst($course->level)) }}</span>
            @if ($course->language)
                <span class="badge bg-purple-lt"><i class="bx bx-code-alt"></i> {{ $course->language }}</span>
            @endif
        </div>
        <h3 class="card-title mb-2">
            <a href="{{ route('course.view', $course->url) }}" class="text-reset">{{ $course->title }}</a>
        </h3>
        @if ($course->User)
            <div class="d-flex align-items-center gap-2 text-secondary small mb-3">
                <x-avatar :user="$course->User" size="xs" />
                {{ $course->User->first_name }} {{ $course->User->last_name }}
            </div>
        @endif
        <div class="mt-auto d-flex justify-content-between text-secondary small">
            <span title="{{ __('Lessons') }}"><i class="bx bx-book-open"></i> {{ $course->count_lessons }}</span>
            <span title="{{ __('Students') }}"><i class="bx bx-group"></i> {{ number_format($course->subscribers) }}</span>
            @if ($course->rating)
                <span class="text-yellow" title="{{ __('Rating') }}"><i class="bx bxs-star"></i> {{ number_format($course->rating, 1) }}</span>
            @endif
            <span class="badge {{ $course->subscribers_status === 'paid' ? 'bg-orange-lt' : 'bg-green-lt' }}">{{ __($course->subscribers_status === 'paid' ? 'Paid' : 'Free') }}</span>
        </div>
    </div>
</div>
