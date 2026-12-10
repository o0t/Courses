@extends('layouts.app')
@section('title', __('My activity'))
@section('content')
@php
    $kinds = [
        'like' => ['Liked a lesson', 'bxs-heart', 'red'],
        'comment-like' => ['Liked a question', 'bxs-like', 'pink'],
        'question' => ['Asked a question', 'bx-help-circle', 'blue'],
        'reply' => ['Replied', 'bx-reply', 'purple'],
        'note' => ['Saved a note', 'bx-note', 'yellow'],
    ];
    $tabs = ['all' => 'All', 'likes' => 'Likes', 'questions' => 'Questions', 'replies' => 'Replies', 'notes' => 'Notes'];
@endphp
<div class="page-wrapper">
    <x-page-header :title="__('My activity')" :subtitle="__('Your likes, questions, replies and notes in one place')" />
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    @include('account._nav')
                    <div class="col-12 col-md-9">
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($tabs as $value => $label)
                                    <a href="{{ route('account.activity', $value === 'all' ? [] : ['tab' => $value]) }}" @class(['btn btn-sm', 'btn-primary' => $tab === $value, 'btn-outline-secondary' => $tab !== $value])>
                                        {{ __($label) }}
                                        <span class="badge ms-1 {{ $tab === $value ? 'bg-white text-primary' : 'bg-secondary-lt' }}">{{ $counts[$value] }}</span>
                                    </a>
                                @endforeach
                            </div>

                            <div class="list-group">
                                @forelse ($items as $item)
                                    @php([$label, $icon, $color] = $kinds[$item->type])
                                    <a href="{{ route('course.content.get', ['title' => $item->lesson->course->title, 'token' => $item->lesson->token]) }}" class="list-group-item list-group-item-action d-flex gap-3">
                                        <span class="avatar avatar-sm bg-{{ $color }}-lt flex-shrink-0"><i class="bx {{ $icon }}"></i></span>
                                        <div class="flex-fill" style="min-width: 0">
                                            <div class="d-flex flex-wrap justify-content-between gap-1">
                                                <span><span class="fw-bold">{{ __($label) }}</span> · {{ $item->lesson->title }}</span>
                                                <span class="text-secondary small text-nowrap">{{ $item->at?->diffForHumans() }}</span>
                                            </div>
                                            <div class="text-secondary small">{{ $item->lesson->course->title }}</div>
                                            @if (! empty($item->context))
                                                <div class="small text-secondary border-start ps-2 mt-1 text-truncate">{{ __('On') }}: {{ \Illuminate\Support\Str::limit(strip_tags($item->context), 100) }}</div>
                                            @endif
                                            @if ($item->text)
                                                <div class="mt-1 text-body">{{ \Illuminate\Support\Str::limit(strip_tags($item->text), 220) }}</div>
                                            @endif
                                        </div>
                                    </a>
                                @empty
                                    <div class="empty">
                                        <div class="empty-icon"><i class="bx bx-pulse fs-1"></i></div>
                                        <p class="empty-title">{{ __('Nothing here yet') }}</p>
                                        <p class="empty-subtitle text-secondary">{{ __('Like lessons, ask questions and save notes while you learn, and they will show up here.') }}</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
