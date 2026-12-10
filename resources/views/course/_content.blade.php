@php
    $fileUrl = route('course.content.file', ['title' => $course->title, 'token' => $content->token]);
    $videoType = match ($content->extension) {
        'mov' => 'video/quicktime',
        'mkv' => 'video/x-matroska',
        'webm' => 'video/webm',
        default => 'video/mp4',
    };
@endphp

@if ($content->type === 'video')
    <video controls preload="metadata" class="card-img-top bg-dark w-100" controlsList="nodownload" style="max-height: 480px">
        <source src="{{ $fileUrl }}" type="{{ $videoType }}">
        {{ __('Your browser does not support the video tag.') }}
    </video>
@elseif ($content->type === 'txt')
    <div class="card-body markdown">{!! clean($content->content) !!}</div>
@elseif ($content->type === 'file')
    @if ($content->extension === 'pdf')
        <iframe src="{{ $fileUrl }}" class="card-img-top border-0" style="height: 600px" title="{{ $content->title }}"></iframe>
    @endif
    <div class="card-body">
        <a href="{{ $fileUrl }}" class="btn btn-outline-primary" target="_blank" rel="noopener"><i class="bx bx-download me-2"></i>{{ __('Open file') }}</a>
    </div>
@endif
