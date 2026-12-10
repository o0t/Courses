@extends('layouts.app')
@section('title', $Project->name)
@section('link.projects', 'active')
@section('content')
@php
    $images = collect([$Project->image1, $Project->image2, $Project->image3, $Project->image4])
        ->filter()
        ->map(fn ($name) => \App\Models\Projects::imageUrl($name))
        ->unique()
        ->values();
    if ($images->isEmpty()) {
        $images = collect([\App\Models\Projects::imageUrl($Project->image_out)]);
    }
    $links = collect([$Project->link1, $Project->link2])->filter(fn ($link) => is_string($link) && preg_match('#^https?://#i', $link));
@endphp
<div class="page-wrapper">
    <x-page-header :pretitle="__('Projects')" :title="$Project->name" :subtitle="$Project->technologies" />

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                <div class="col-lg-8">
                    <div class="card">
                        <div id="project-images" class="carousel slide card-img-top bg-body-tertiary" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                @foreach ($images as $index => $image)
                                    <div @class(['carousel-item', 'active' => $index === 0])>
                                        <img src="{{ $image }}" class="d-block w-100" style="height: 380px; object-fit: contain;" alt="">
                                    </div>
                                @endforeach
                            </div>
                            @if ($images->count() > 1)
                                <button class="carousel-control-prev" type="button" data-bs-target="#project-images" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                                <button class="carousel-control-next" type="button" data-bs-target="#project-images" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                            @endif
                        </div>
                        <div class="card-body markdown">{!! clean($Project->description) !!}</div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card mb-3">
                        <div class="card-body d-flex align-items-center gap-3">
                            <x-avatar :user="$Project->user" size="md" />
                            <div>
                                <div class="text-secondary small">{{ __('Built by') }}</div>
                                <div class="fw-medium">{{ $Project->user?->first_name }} {{ $Project->user?->last_name }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <dl class="row mb-0">
                                @if ($Course)
                                    <dt class="col-5 text-secondary fw-normal">{{ __('Course') }}</dt>
                                    <dd class="col-7"><a href="{{ route('course.view', $Course->url) }}">{{ $Course->title }}</a></dd>
                                @endif
                                <dt class="col-5 text-secondary fw-normal">{{ __('Published') }}</dt>
                                <dd class="col-7">{{ $Project->created_at?->format('M j, Y') }}</dd>
                                <dt class="col-5 text-secondary fw-normal">{{ __('Views') }}</dt>
                                <dd class="col-7">{{ number_format($Project->views) }}</dd>
                                <dt class="col-5 text-secondary fw-normal">{{ __('Likes') }}</dt>
                                <dd class="col-7 mb-0">{{ number_format($Project->likes) }}</dd>
                            </dl>
                        </div>
                        @if ($links->isNotEmpty())
                            <div class="card-footer d-grid gap-2">
                                @foreach ($links as $link)
                                    <a href="{{ $link }}" class="btn btn-outline-primary" target="_blank" rel="noopener nofollow"><i class="bx bx-link-external me-1"></i>{{ parse_url($link, PHP_URL_HOST) }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
