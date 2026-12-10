@php
    $fileUrl = route('course.content.file', ['title' => $course->title, 'token' => $content->token]);
    $videoType = match ($content->extension) {
        'mov' => 'video/quicktime',
        'mkv' => 'video/x-matroska',
        'webm' => 'video/webm',
        default => 'video/mp4',
    };
@endphp

<div class="container">
    @if ($content->type == 'video')
        <video controls preload="metadata" class="container" controlsList="nodownload">
            <source src="{{ $fileUrl }}" type="{{ $videoType }}">
            {{ __('Your browser does not support the video tag.') }}
        </video>
    @elseif ($content->type == 'txt')
        <br>
        <div class="container">
            {!! clean($content->content) !!}
        </div>
    @elseif ($content->type == 'file')
        @if ($content->extension === 'pdf')
            <iframe src="{{ $fileUrl }}" width="100%" height="600px" title="{{ $content->title }}"></iframe>
        @endif
        <a href="{{ $fileUrl }}" class="btn btn-outline-dark mt-2" target="_blank" rel="noopener">
            {{ __('Open file') }}
        </a>
    @endif
</div>
